<?php

use Botble\PluginManagement\Services\PluginService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrates the old car-rentals plugin to car-manager.
 *
 * Handles the upgrade path for existing customer sites:
 * 1. Deactivates car-rentals plugin (if active)
 * 2. Migrates all data references (morph types, settings, permissions)
 * 3. Activates car-manager plugin via PluginService
 */
return new class () extends Migration {
    public function up(): void
    {
        if ($this->hasOldPlugin()) {
            DB::transaction(function () {
                $this->migrateData();
            });

            $this->switchPlugin();

            return;
        }

        // Fresh install — just activate car-manager if not already active
        $this->activateCarManager();
    }

    /**
     * Check if the old car-rentals plugin data exists.
     */
    protected function hasOldPlugin(): bool
    {
        $activated = DB::table('settings')->where('key', 'activated_plugins')->first();

        if ($activated) {
            $plugins = json_decode($activated->value, true);

            if (is_array($plugins) && in_array('car-rentals', $plugins)) {
                return true;
            }
        }

        // Also check for old settings keys as fallback
        return DB::table('settings')
            ->where('key', 'LIKE', 'car\_rentals\_%')
            ->exists();
    }

    /**
     * Migrate all data from car-rentals to car-manager format.
     */
    protected function migrateData(): void
    {
        // 1. Morph type columns (polymorphic relationships)
        // DB stores: Botble\CarRentals\Models\Customer (single backslashes)
        // MySQL LIKE needs \\\\ (4 in PHP) to match a literal backslash
        $morphTables = [
            ['table' => 'cr_cars', 'column' => 'author_type'],
            ['table' => 'cr_invoices', 'column' => 'reference_type'],
            ['table' => 'slugs', 'column' => 'reference_type'],
            ['table' => 'meta_boxes', 'column' => 'reference_type'],
        ];

        foreach ($morphTables as $morph) {
            if (Schema::hasTable($morph['table']) && Schema::hasColumn($morph['table'], $morph['column'])) {
                DB::table($morph['table'])
                    ->where($morph['column'], 'LIKE', 'Botble\\\\CarRentals\\\\%')
                    ->update([
                        $morph['column'] => DB::raw(
                            "REPLACE(`{$morph['column']}`, 'Botble\\\\CarRentals\\\\', 'Botble\\\\CarManager\\\\')"
                        ),
                    ]);
            }
        }

        if (Schema::hasTable('fob_comments')) {
            foreach (['author_type', 'reference_type'] as $col) {
                if (Schema::hasColumn('fob_comments', $col)) {
                    DB::table('fob_comments')
                        ->where($col, 'LIKE', 'Botble\\\\CarRentals\\\\%')
                        ->update([
                            $col => DB::raw(
                                "REPLACE(`{$col}`, 'Botble\\\\CarRentals\\\\', 'Botble\\\\CarManager\\\\')"
                            ),
                        ]);
                }
            }
        }

        // 2. Settings keys
        DB::table('settings')
            ->where('key', 'LIKE', 'car\_rentals\_%')
            ->get()
            ->each(function ($setting) {
                DB::table('settings')
                    ->where('id', $setting->id)
                    ->update(['key' => str_replace('car_rentals_', 'car_manager_', $setting->key)]);
            });

        // 3. Permission flags
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->where('flag', 'LIKE', 'car-rentals.%')
                ->update([
                    'flag' => DB::raw("REPLACE(`flag`, 'car-rentals.', 'car-manager.')"),
                ]);
        }

        // 4. Role permission flags (JSON in roles.permissions)
        if (Schema::hasTable('roles')) {
            $this->migrateJsonPermissions('roles');
        }

        // 5. User-level permissions (JSON in users.permissions)
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'permissions')) {
            $this->migrateJsonPermissions('users');
        }

        // 6. Widget data referencing car-rentals models
        if (Schema::hasTable('widgets') && Schema::hasColumn('widgets', 'data')) {
            DB::table('widgets')
                ->where('data', 'LIKE', '%car-rentals%')
                ->get()
                ->each(function ($widget) {
                    DB::table('widgets')
                        ->where('id', $widget->id)
                        ->update([
                            'data' => str_replace('car-rentals', 'car-manager', $widget->data),
                        ]);
                });
        }
    }

    /**
     * Migrate JSON-encoded permission flags in a table.
     */
    protected function migrateJsonPermissions(string $table): void
    {
        DB::table($table)
            ->where('permissions', 'LIKE', '%car-rentals.%')
            ->get()
            ->each(function ($row) use ($table) {
                $permissions = json_decode($row->permissions, true);

                if (! is_array($permissions)) {
                    return;
                }

                $updated = [];

                foreach ($permissions as $key => $value) {
                    $updated[str_replace('car-rentals.', 'car-manager.', $key)] = $value;
                }

                DB::table($table)
                    ->where('id', $row->id)
                    ->update(['permissions' => json_encode($updated)]);
            });
    }

    /**
     * Deactivate car-rentals and activate car-manager via PluginService.
     */
    protected function switchPlugin(): void
    {
        $pluginService = app(PluginService::class);

        // Deactivate old plugin if its folder still exists
        if (is_dir(plugin_path('car-rentals'))) {
            $pluginService->deactivate('car-rentals');
        } else {
            // Folder already removed by updater — just remove from activated_plugins
            $activated = DB::table('settings')->where('key', 'activated_plugins')->first();

            if ($activated) {
                $plugins = json_decode($activated->value, true);
                $plugins = array_filter($plugins, fn ($p) => $p !== 'car-rentals');
                $plugins = array_values($plugins);

                DB::table('settings')
                    ->where('key', 'activated_plugins')
                    ->update(['value' => json_encode($plugins)]);
            }
        }

        // Activate car-manager plugin
        if (is_dir(plugin_path('car-manager'))) {
            $result = $pluginService->activate('car-manager');

            if (! empty($result['error'])) {
                throw new \RuntimeException(
                    'Failed to activate car-manager plugin: ' . ($result['message'] ?? 'Unknown error')
                );
            }
        }

        Cache::flush();
    }

    /**
     * Activate car-manager plugin on fresh installs.
     */
    protected function activateCarManager(): void
    {
        if (! is_dir(plugin_path('car-manager'))) {
            return;
        }

        $activated = DB::table('settings')->where('key', 'activated_plugins')->first();
        $plugins = $activated ? json_decode($activated->value, true) : [];

        if (is_array($plugins) && in_array('car-manager', $plugins)) {
            return;
        }

        $pluginService = app(PluginService::class);
        $result = $pluginService->activate('car-manager');

        if (! empty($result['error'])) {
            throw new \RuntimeException(
                'Failed to activate car-manager plugin: ' . ($result['message'] ?? 'Unknown error')
            );
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Not reversible via migration — would require restoring car-rentals plugin files
    }
};
