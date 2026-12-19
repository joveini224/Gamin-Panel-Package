<?php

namespace Gamino\Panel\Console\Commands;

use Gamino\Panel\Support\Panel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeModuleCommand extends Command
{
    protected $signature = 'panel:make-module
        {name : Module name (e.g. Shop, Blog, Orders)}
        {--icon=bi-box : Bootstrap icon class for sidebar navigation}
        {--force : Overwrite existing panel scaffolding files}';

    protected $description = 'Create a new panel-ready module in Modules/{Name} with pre-wired navigation, routes, translations, and folder structure.';

    public function handle(): int
    {
        $module = Str::studly((string) $this->argument('name'));
        $moduleLower = Str::lower($module);
        $icon = (string) $this->option('icon');
        $force = (bool) $this->option('force');
        $modulePath = base_path("Modules/{$module}");

        if (! File::isDirectory($modulePath)) {
            $this->info("Creating module [{$module}] via nwidart/laravel-modules...");
            Artisan::call('module:make', [
                'name' => [$module],
                '--no-interaction' => true,
            ]);
        }

        $replacements = [
            '{{MODULE}}' => $module,
            '{{MODULE_LOWER}}' => $moduleLower,
            '{{ICON}}' => $icon,
        ];

        // Ensure panel convention directories
        foreach (['app/DataTables', 'app/Support', 'app/Http/Requests', 'lang/fa', 'lang/en'] as $dir) {
            File::ensureDirectoryExists("{$modulePath}/{$dir}");
        }

        // Write panel-ready ServiceProvider
        $this->writeFromStub(
            'module/provider.stub',
            "{$modulePath}/app/Providers/{$module}ServiceProvider.php",
            $replacements,
            $force,
        );

        // Write panel-ready web routes
        $this->writeFromStub(
            'module/routes-web.stub',
            "{$modulePath}/routes/web.php",
            $replacements,
            $force,
        );

        // Write starter lang files
        $faLang = "{$modulePath}/lang/fa/common.php";
        if (! File::exists($faLang) || $force) {
            File::put($faLang, "<?php\n\nreturn [\n    'menu_title' => '{$module}',\n];\n");
            $this->line("  <info>CREATED</info> {$faLang}");
        }

        $enLang = "{$modulePath}/lang/en/common.php";
        if (! File::exists($enLang) || $force) {
            File::put($enLang, "<?php\n\nreturn [\n    'menu_title' => '{$module}',\n];\n");
            $this->line("  <info>CREATED</info> {$enLang}");
        }

        $this->newLine();
        $this->info("Panel module [{$module}] is ready!");
        $this->line('Generate your first CRUD inside it with:');
        $this->line("  php artisan panel:make-crud {$module} Item --tabs");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function writeFromStub(string $stubRelativePath, string $targetPath, array $replacements, bool $force): void
    {
        if (File::exists($targetPath) && ! $force) {
            $this->warn("Skipped existing file: {$targetPath}");

            return;
        }

        $publishedStub = base_path("stubs/gamino-panel/{$stubRelativePath}");
        $stubPath = File::exists($publishedStub)
            ? $publishedStub
            : Panel::packagePath("stubs/{$stubRelativePath}");

        File::ensureDirectoryExists(dirname($targetPath));
        File::put($targetPath, strtr(File::get($stubPath), $replacements));
        $this->line("  <info>CREATED</info> {$targetPath}");
    }
}
