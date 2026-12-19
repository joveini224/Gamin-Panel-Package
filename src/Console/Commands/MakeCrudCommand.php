<?php

namespace Gamino\Panel\Console\Commands;

use Gamino\Panel\Support\Panel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MakeCrudCommand extends Command
{
    protected $signature = 'panel:make-crud
        {module : Module name (e.g. Shop)}
        {entity : Singular entity name (e.g. Product)}
        {--table= : Existing database table to introspect columns from}
        {--icon=bi-grid : Bootstrap icon class for sidebar navigation}
        {--tabs : Also generate a TabNav support class for show/edit pages}
        {--force : Overwrite existing generated files}';

    protected $description = 'Scaffold a full modular CRUD (Model, FormRequests, DataTable, Controller, Views, Translations, Routes) from scratch or an existing database table.';

    /** @var array<int, string> */
    private const array IGNORED_COLUMNS = ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token'];

    public function handle(): int
    {
        $module = Str::studly((string) $this->argument('module'));
        $moduleLower = Str::lower($module);
        $entity = Str::studly((string) $this->argument('entity'));
        $entityPlural = Str::pluralStudly($entity);
        $entityVar = Str::camel($entity);
        $routePrefix = Str::kebab($entityPlural);
        $tableOption = $this->option('table');
        $tableName = is_string($tableOption) && $tableOption !== ''
            ? $tableOption
            : Str::snake($entityPlural);
        $icon = (string) $this->option('icon');
        $force = (bool) $this->option('force');

        $modulePath = base_path("Modules/{$module}");
        if (! File::isDirectory($modulePath)) {
            $this->info("Creating panel module [{$module}]...");
            Artisan::call('panel:make-module', [
                'name' => $module,
                '--icon' => $icon,
                '--no-interaction' => true,
            ]);
        }

        $fromExistingTable = is_string($tableOption) && $tableOption !== '';
        $fields = $fromExistingTable
            ? $this->introspectTableColumns($tableName)
            : $this->defaultFields();

        if ($fromExistingTable && $fields === []) {
            $this->error("Table [{$tableName}] does not exist or has no editable columns.");

            return self::FAILURE;
        }

        $viewFolder = Str::kebab($entityPlural);
        $langPrefix = "{$moduleLower}::{$viewFolder}";
        $viewPrefix = "{$moduleLower}::{$viewFolder}";

        $replacements = [
            '{{MODULE}}' => $module,
            '{{MODULE_LOWER}}' => $moduleLower,
            '{{ENTITY}}' => $entity,
            '{{ENTITY_PLURAL}}' => $entityPlural,
            '{{ENTITY_VAR}}' => $entityVar,
            '{{TABLE}}' => $tableName,
            '{{ROUTE_PREFIX}}' => $routePrefix,
            '{{VIEW_PREFIX}}' => $viewPrefix,
            '{{LANG_PREFIX}}' => $langPrefix,
            '{{ICON}}' => $icon,
            '{{FILLABLE}}' => $this->buildFillable($fields),
            '{{CASTS}}' => $this->buildCasts($fields),
            '{{RULES}}' => $this->buildRules($fields),
            '{{ATTRIBUTES}}' => $this->buildAttributes($fields, $langPrefix),
            '{{TABLE_COLUMNS}}' => $this->buildTableColumns($fields, $langPrefix),
            '{{FORM_FIELDS_CREATE}}' => $this->buildFormFields($fields, $langPrefix, $entityVar, false),
            '{{FORM_FIELDS_EDIT}}' => $this->buildFormFields($fields, $langPrefix, $entityVar, true),
            '{{DETAIL_FIELDS}}' => $this->buildDetailFields($fields, $langPrefix, $entityVar),
        ];

        $this->writeFromStub('model.stub', "{$modulePath}/app/Models/{$entity}.php", $replacements, $force);

        if (! $fromExistingTable) {
            $migrationName = date('Y_m_d_His')."_create_{$tableName}_table.php";
            $this->writeFromStub('migration.stub', "{$modulePath}/database/migrations/{$migrationName}", $replacements, $force);
        }

        $this->writeFromStub('request.stub', "{$modulePath}/app/Http/Requests/Store{$entity}Request.php", [
            ...$replacements,
            '{{REQUEST_CLASS}}' => "Store{$entity}Request",
        ], $force);

        $this->writeFromStub('request.stub', "{$modulePath}/app/Http/Requests/Update{$entity}Request.php", [
            ...$replacements,
            '{{REQUEST_CLASS}}' => "Update{$entity}Request",
        ], $force);

        $this->writeFromStub('table.stub', "{$modulePath}/app/DataTables/{$entityPlural}Table.php", $replacements, $force);
        $this->writeFromStub('controller.stub', "{$modulePath}/app/Http/Controllers/{$entityPlural}Controller.php", $replacements, $force);

        $this->writeFromStub('view-index.stub', "{$modulePath}/resources/views/{$viewFolder}/index.blade.php", $replacements, $force);
        $this->writeFromStub('view-create.stub', "{$modulePath}/resources/views/{$viewFolder}/create.blade.php", $replacements, $force);
        $this->writeFromStub('view-edit.stub', "{$modulePath}/resources/views/{$viewFolder}/edit.blade.php", $replacements, $force);
        $this->writeFromStub('view-show.stub', "{$modulePath}/resources/views/{$viewFolder}/show.blade.php", $replacements, $force);

        if ((bool) $this->option('tabs')) {
            $this->writeFromStub('tabs.stub', "{$modulePath}/app/Support/{$entity}Tabs.php", $replacements, $force);
        }

        $this->writeLangFiles($modulePath, $viewFolder, $entity, $entityPlural, $fields, $force);
        $this->appendRoutes($modulePath, $module, $entityPlural, $routePrefix);

        $this->newLine();
        $this->info("CRUD for [{$module}/{$entity}] generated successfully!");
        $this->line('Register menu item in your module ServiceProvider:');
        $this->line("  MenuItem::make('{$routePrefix}', '{$langPrefix}.heading')->icon('{$icon}')->route('{$routePrefix}.index')->active('{$routePrefix}.*')->permission('{$routePrefix}.view')");

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{name: string, kind: string, nullable: bool, max: ?int}>
     */
    private function defaultFields(): array
    {
        return [
            ['name' => 'title', 'kind' => 'string', 'nullable' => false, 'max' => 255],
            ['name' => 'description', 'kind' => 'text', 'nullable' => true, 'max' => null],
            ['name' => 'is_active', 'kind' => 'boolean', 'nullable' => false, 'max' => null],
        ];
    }

    /**
     * @return array<int, array{name: string, kind: string, nullable: bool, max: ?int}>
     */
    private function introspectTableColumns(string $tableName): array
    {
        if (! Schema::hasTable($tableName)) {
            return [];
        }

        $columns = Schema::getColumns($tableName);
        $parsed = [];

        foreach ($columns as $col) {
            $name = (string) ($col['name'] ?? '');
            if ($name === '' || in_array($name, self::IGNORED_COLUMNS, true)) {
                continue;
            }

            $typeName = strtolower((string) ($col['type_name'] ?? 'varchar'));
            $fullType = strtolower((string) ($col['type'] ?? ''));
            $nullable = (bool) ($col['nullable'] ?? false);

            $max = null;
            if (preg_match('/\((\d+)\)/', $fullType, $matches) === 1) {
                $max = (int) $matches[1];
            }

            $kind = match (true) {
                str_ends_with($name, '_media_id') => 'media',
                $typeName === 'tinyint' && $max === 1, $typeName === 'boolean', $typeName === 'bool' => 'boolean',
                in_array($typeName, ['int', 'integer', 'bigint', 'smallint', 'mediumint'], true) => 'integer',
                in_array($typeName, ['decimal', 'float', 'double', 'numeric'], true) => 'numeric',
                in_array($typeName, ['text', 'mediumtext', 'longtext'], true) => 'text',
                in_array($typeName, ['date', 'datetime', 'timestamp'], true) => 'date',
                default => 'string',
            };

            $parsed[] = [
                'name' => $name,
                'kind' => $kind,
                'nullable' => $nullable,
                'max' => $kind === 'string' ? ($max ?? 255) : null,
            ];
        }

        return $parsed;
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildFillable(array $fields): string
    {
        return implode("\n", array_map(
            static fn (array $f): string => "        '{$f['name']}',",
            $fields,
        ));
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildCasts(array $fields): string
    {
        $lines = [];
        foreach ($fields as $f) {
            if ($f['kind'] === 'boolean') {
                $lines[] = "            '{$f['name']}' => 'boolean',";
            } elseif ($f['kind'] === 'date') {
                $lines[] = "            '{$f['name']}' => 'datetime',";
            } elseif ($f['kind'] === 'integer' || $f['kind'] === 'media') {
                $lines[] = "            '{$f['name']}' => 'integer',";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildRules(array $fields): string
    {
        $lines = [];
        foreach ($fields as $f) {
            $rules = [$f['nullable'] || $f['kind'] === 'boolean' ? "'nullable'" : "'required'"];

            if ($f['kind'] === 'boolean') {
                $rules[] = "'boolean'";
            } elseif ($f['kind'] === 'integer' || $f['kind'] === 'media') {
                $rules[] = "'integer'";
            } elseif ($f['kind'] === 'numeric') {
                $rules[] = "'numeric'";
            } elseif ($f['kind'] === 'date') {
                $rules[] = "'date'";
            } else {
                $rules[] = "'string'";
                if ($f['max'] !== null) {
                    $rules[] = "'max:{$f['max']}'";
                }
            }

            $ruleList = implode(', ', $rules);
            $lines[] = "            '{$f['name']}' => [{$ruleList}],";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildAttributes(array $fields, string $langPrefix): string
    {
        return implode("\n", array_map(
            static fn (array $f): string => "            '{$f['name']}' => __('{$langPrefix}.fields.{$f['name']}'),",
            $fields,
        ));
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildTableColumns(array $fields, string $langPrefix): string
    {
        $lines = [];
        foreach (array_slice($fields, 0, 5) as $f) {
            if ($f['kind'] === 'text' || $f['kind'] === 'media') {
                continue;
            }

            if ($f['kind'] === 'boolean') {
                $lines[] = "            Column::boolean('{$f['name']}', __('{$langPrefix}.fields.{$f['name']}'))->sortable(),";
            } elseif ($f['kind'] === 'date') {
                $lines[] = "            Column::date('{$f['name']}', __('{$langPrefix}.fields.{$f['name']}'))->sortable(),";
            } else {
                $lines[] = "            Column::make('{$f['name']}', __('{$langPrefix}.fields.{$f['name']}'))->sortable()->searchable(),";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildFormFields(array $fields, string $langPrefix, string $entityVar, bool $isEdit): string
    {
        $blocks = [];

        foreach ($fields as $f) {
            $name = $f['name'];
            $valueProp = $isEdit ? "\n            :value=\"\${$entityVar}->{$name}\"" : '';

            if ($f['kind'] === 'boolean') {
                $checkedExpr = $isEdit ? "(bool) old('{$name}', \${$entityVar}->{$name})" : "(bool) old('{$name}', true)";
                $blocks[] = <<<BLADE
        <div class="col-12">
          <x-core::form.checkbox
            name="{$name}"
            :label="__('{$langPrefix}.fields.{$name}')"
            :checked="{$checkedExpr}"
            :switch="true"
            wrapper-class="mb-0"
          />
        </div>
BLADE;
            } elseif ($f['kind'] === 'text') {
                $blocks[] = <<<BLADE
        <div class="col-12">
          <x-core::form.textarea
            name="{$name}"
            :label="__('{$langPrefix}.fields.{$name}')"{$valueProp}
            rows="4"
            wrapper-class="mb-0"
          />
        </div>
BLADE;
            } elseif ($f['kind'] === 'media') {
                $blocks[] = <<<BLADE
        <div class="col-12">
          <x-media::picker
            name="{$name}"
            :label="__('{$langPrefix}.fields.{$name}')"{$valueProp}
            type="image"
            visibility="public"
            wrapper-class="mb-0"
          />
        </div>
BLADE;
            } else {
                $inputType = match ($f['kind']) {
                    'integer', 'numeric' => 'number',
                    'date' => 'date',
                    default => str_contains($name, 'email') ? 'email' : 'text',
                };
                $blocks[] = <<<BLADE
        <div class="col-12 col-md-6">
          <x-core::form.input
            name="{$name}"
            type="{$inputType}"
            :label="__('{$langPrefix}.fields.{$name}')"{$valueProp}
            wrapper-class="mb-0"
          />
        </div>
BLADE;
            }
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function buildDetailFields(array $fields, string $langPrefix, string $entityVar): string
    {
        $blocks = [];

        foreach ($fields as $f) {
            $name = $f['name'];
            $type = match ($f['kind']) {
                'boolean' => 'boolean',
                'text' => 'description',
                'date' => 'date',
                default => 'text',
            };
            $col = $f['kind'] === 'text' ? "\n      col=\"col-12\"" : '';

            $blocks[] = <<<BLADE
    <x-core::detail.field
      :label="__('{$langPrefix}.fields.{$name}')"
      type="{$type}"
      :value="\${$entityVar}->{$name}"{$col}
    />
BLADE;
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function writeFromStub(string $stubFile, string $targetPath, array $replacements, bool $force): void
    {
        if (File::exists($targetPath) && ! $force) {
            $this->warn("Skipped existing file: {$targetPath}");

            return;
        }

        $publishedStub = base_path("stubs/gamino-panel/crud/{$stubFile}");
        $stubPath = File::exists($publishedStub)
            ? $publishedStub
            : Panel::packagePath("stubs/crud/{$stubFile}");
        $content = strtr(File::get($stubPath), $replacements);

        File::ensureDirectoryExists(dirname($targetPath));
        File::put($targetPath, $content);
        $this->line("  <info>CREATED</info> {$targetPath}");
    }

    /**
     * @param  array<int, array{name: string, kind: string, nullable: bool, max: ?int}>  $fields
     */
    private function writeLangFiles(string $modulePath, string $fileName, string $entity, string $entityPlural, array $fields, bool $force): void
    {
        $faFields = [];
        $enFields = [];
        foreach ($fields as $f) {
            $label = Str::headline($f['name']);
            $faFields[] = "        '{$f['name']}' => '{$label}',";
            $enFields[] = "        '{$f['name']}' => '{$label}',";
        }
        $faFields[] = "        'created_at' => 'تاریخ ایجاد',";
        $enFields[] = "        'created_at' => 'Created At',";

        $faPath = "{$modulePath}/lang/fa/{$fileName}.php";
        $enPath = "{$modulePath}/lang/en/{$fileName}.php";

        if (! File::exists($faPath) || $force) {
            File::ensureDirectoryExists(dirname($faPath));
            File::put($faPath, "<?php\n\nreturn [\n    'page_title' => '{$entityPlural}',\n    'heading' => '{$entityPlural}',\n    'subtitle' => 'مدیریت لیست {$entityPlural}',\n    'create_title' => 'افزودن {$entity}',\n    'create_subtitle' => 'اطلاعات {$entity} جدید را وارد کنید.',\n    'edit_title' => 'ویرایش {$entity}',\n    'edit_subtitle' => 'بروزرسانی اطلاعات {$entity}',\n    'show_title' => 'جزئیات {$entity}',\n    'show_subtitle' => 'مشاهده جزئیات {$entity}',\n    'back_to_list' => 'بازگشت به لیست',\n    'fields' => [\n".implode("\n", $faFields)."\n    ],\n    'actions' => [\n        'create' => 'افزودن {$entity}',\n        'save' => 'ثبت',\n        'update' => 'ذخیره تغییرات',\n    ],\n    'messages' => [\n        'created' => 'با موفقیت ایجاد شد.',\n        'updated' => 'با موفقیت بروزرسانی شد.',\n        'deleted' => 'با موفقیت حذف شد.',\n        'bulk_deleted' => ':count مورد با موفقیت حذف شد.',\n    ],\n];\n");
        }

        if (! File::exists($enPath) || $force) {
            File::ensureDirectoryExists(dirname($enPath));
            File::put($enPath, "<?php\n\nreturn [\n    'page_title' => '{$entityPlural}',\n    'heading' => '{$entityPlural}',\n    'subtitle' => 'Manage {$entityPlural} records.',\n    'create_title' => 'Create {$entity}',\n    'create_subtitle' => 'Enter details for the new {$entity}.',\n    'edit_title' => 'Edit {$entity}',\n    'edit_subtitle' => 'Update {$entity} details.',\n    'show_title' => '{$entity} Details',\n    'show_subtitle' => 'Overview of {$entity} record.',\n    'back_to_list' => 'Back to List',\n    'fields' => [\n".implode("\n", $enFields)."\n    ],\n    'actions' => [\n        'create' => 'Add {$entity}',\n        'save' => 'Save',\n        'update' => 'Save Changes',\n    ],\n    'messages' => [\n        'created' => 'Created successfully.',\n        'updated' => 'Updated successfully.',\n        'deleted' => 'Deleted successfully.',\n        'bulk_deleted' => ':count items deleted successfully.',\n    ],\n];\n");
        }
    }

    private function appendRoutes(string $modulePath, string $module, string $entityPlural, string $routePrefix): void
    {
        $routesFile = "{$modulePath}/routes/web.php";
        $marker = "->names('{$routePrefix}')";

        if (File::exists($routesFile) && str_contains(File::get($routesFile), $marker)) {
            return;
        }

        $controllerFqn = "\\Modules\\{$module}\\Http\\Controllers\\{$entityPlural}Controller";
        $snippet = "\nRoute::middleware([...\\Gamino\\Panel\\Support\\Panel::middleware(), 'auth'])->prefix(\\Gamino\\Panel\\Support\\Panel::prefix())->group(function (): void {\n"
            ."    Route::delete('/{$routePrefix}/bulk-destroy', [{$controllerFqn}::class, 'bulkDestroy'])->name('{$routePrefix}.bulk-destroy');\n"
            ."    Route::resource('{$routePrefix}', {$controllerFqn}::class)->names('{$routePrefix}');\n"
            ."});\n";

        File::append($routesFile, $snippet);
    }
}
