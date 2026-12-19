<?php

namespace Gamino\Panel\Console\Commands;

use Gamino\Panel\Modules\Users\Database\Seeders\UsersDatabaseSeeder;
use Gamino\Panel\PanelServiceProvider;
use Gamino\Panel\Support\Concerns\InteractsWithPanel;
use Gamino\Panel\Support\Panel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class InstallPanelCommand extends Command
{
    protected $signature = 'panel:install
        {--force : Overwrite published config and assets}
        {--skip-migrate : Skip running database migrations}
        {--skip-seed : Skip seeding default roles and permissions}
        {--no-admin : Skip creating an initial super-admin user}';

    protected $description = 'Install Gamino Panel (publish configs & assets, run migrations, seed permissions, and create initial admin).';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->info('Installing Gamino Panel...');
        $this->newLine();

        // 1. Publish Spatie Permission migrations/config if not yet present
        if (! File::exists(config_path('permission.php'))) {
            $this->line('Publishing spatie/laravel-permission config and migrations...');
            $this->call('vendor:publish', [
                '--provider' => 'Spatie\\Permission\\PermissionServiceProvider',
            ]);
        }

        // 2. Publish nwidart/laravel-modules config if not yet present
        if (! File::exists(config_path('modules.php'))) {
            $this->line('Publishing nwidart/laravel-modules config...');
            $this->call('vendor:publish', [
                '--provider' => 'Nwidart\\Modules\\LaravelModulesServiceProvider',
                '--tag' => 'config',
            ]);
        }

        // 3. Publish Gamino Panel config & assets
        $this->line('Publishing Gamino Panel config and assets...');
        $this->call('vendor:publish', [
            '--provider' => PanelServiceProvider::class,
            '--tag' => 'panel-config',
            '--force' => $force,
        ]);

        $this->call('vendor:publish', [
            '--provider' => PanelServiceProvider::class,
            '--tag' => 'panel-assets',
            '--force' => true,
        ]);

        // 4. Storage link for media
        if (! File::exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        // 5. Run migrations
        if (! $this->option('skip-migrate')) {
            $this->line('Running database migrations...');
            $this->call('migrate');
        }

        // 6. Seed default roles & permissions
        if (! $this->option('skip-seed') && Panel::moduleEnabled('users')) {
            $this->line('Seeding default roles and permissions...');
            $this->call('db:seed', [
                '--class' => UsersDatabaseSeeder::class,
            ]);
        }

        // 7. Create initial super-admin user if none exists
        if (! $this->option('no-admin') && Panel::moduleEnabled('users')) {
            $this->ensureInitialAdmin();
        }

        // 8. Check User model trait
        $this->checkUserModelTrait();

        $this->newLine();
        $this->info('Gamino Panel installed successfully!');
        $this->line('Panel URL: '.url(Panel::prefixedPath('login')));

        return self::SUCCESS;
    }

    private function ensureInitialAdmin(): void
    {
        $userModel = Panel::userModel();

        if (! class_exists($userModel)) {
            $this->warn("User model [{$userModel}] does not exist. Skipping initial admin creation.");

            return;
        }

        try {
            if ($userModel::query()->exists()) {
                $this->line('Existing users found — skipping initial admin creation. (Use `php artisan panel:make-admin` anytime to create a super-admin.)');

                return;
            }
        } catch (\Throwable $e) {
            $this->warn('Could not query users table: '.$e->getMessage());

            return;
        }

        if (! $this->input->isInteractive()) {
            $this->warn('Non-interactive shell detected — run `php artisan panel:make-admin` to create your super-admin user.');

            return;
        }

        if (! $this->confirm('No users found. Would you like to create a super-admin account now?', true)) {
            return;
        }

        $name = (string) $this->ask('Admin Name', 'Super Admin');
        $email = (string) $this->ask('Admin Email', 'admin@example.com');
        $password = (string) $this->secret('Admin Password (min 8 chars)') ?: 'password123';

        $user = $userModel::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        if (method_exists($user, 'assignRole')) {
            $user->assignRole('super-admin');
            $this->info("Super-admin [{$email}] created.");
        } else {
            $this->warn("User [{$email}] created, but could not assign 'super-admin' role because InteractsWithPanel trait is not on [{$userModel}] yet.");
            $this->line('After adding InteractsWithPanel to your User model, run:');
            $this->line('  php artisan db:seed --class="Gamino\\Panel\\Modules\\Users\\Database\\Seeders\\UsersDatabaseSeeder"');
        }
    }

    private function checkUserModelTrait(): void
    {
        $userModel = Panel::userModel();

        if (! class_exists($userModel)) {
            return;
        }

        $traits = class_uses_recursive($userModel);
        if (in_array(InteractsWithPanel::class, $traits, true)) {
            return;
        }

        $this->newLine();
        $this->warn("Action required: Add the InteractsWithPanel trait to [{$userModel}]:");
        $this->line('  use Gamino\\Panel\\Support\\Concerns\\InteractsWithPanel;');
        $this->line('  class User extends Authenticatable { use InteractsWithPanel; }');
    }
}
