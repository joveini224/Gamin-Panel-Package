<?php

namespace Gamino\Panel\Console\Commands;

use Gamino\Panel\Modules\Users\Database\Seeders\UsersDatabaseSeeder;
use Gamino\Panel\Support\Panel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class MakeAdminCommand extends Command
{
    protected $signature = 'panel:make-admin
        {--name= : Admin full name}
        {--email= : Admin email address}
        {--password= : Admin password (min 8 chars)}';

    protected $description = 'Create a new super-admin user for Gamino Panel.';

    public function handle(): int
    {
        $userModel = Panel::userModel();

        if (! class_exists($userModel)) {
            $this->error("User model [{$userModel}] does not exist.");

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Admin Name', 'Super Admin'));
        $email = (string) ($this->option('email') ?: $this->ask('Admin Email', 'admin@example.com'));
        $password = (string) ($this->option('password') ?: $this->secret('Admin Password (min 8 chars)'));

        if (mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        if (! Role::query()->where('name', 'super-admin')->exists()) {
            $this->call('db:seed', ['--class' => UsersDatabaseSeeder::class]);
        }

        $user = $userModel::query()->where('email', $email)->first();

        if ($user !== null) {
            $this->warn("User [{$email}] already exists — updating password and assigning super-admin role...");
            $user->forceFill([
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = $userModel::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (method_exists($user, 'assignRole')) {
            $user->assignRole('super-admin');
            $this->info("Super-admin [{$email}] is ready! Login at: ".url(Panel::prefixedPath('login')));
        } else {
            $this->warn("User [{$email}] saved, but [{$userModel}] does not use InteractsWithPanel trait yet.");
            $this->line('Add `use Gamino\\Panel\\Support\\Concerns\\InteractsWithPanel;` to your User model and re-run this command.');
        }

        return self::SUCCESS;
    }
}
