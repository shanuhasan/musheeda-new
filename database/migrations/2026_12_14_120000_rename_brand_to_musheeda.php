<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: rename the brand "Musheeda Solutions" to "MUSHEEDA" in stored content
 * (site settings, SEO metadata, pages, posts, products, services, menus, ...).
 *
 * Code and templates were renamed in the repository; this brings the database of any
 * environment (e.g. production) in line when `php artisan migrate` runs there.
 */
return new class extends Migration
{
    private const OLD = 'Musheeda Solutions';
    private const NEW = 'MUSHEEDA';

    /** Content tables to update. Missing tables are skipped. */
    private const TABLES = [
        'settings', 'seo_metadata', 'pages', 'posts', 'products', 'services',
        'landing_pages', 'navigation_menu_items', 'advertisements', 'categories', 'tags',
    ];

    /** Identifier-like columns that must never be rewritten. */
    private const SKIP_COLUMNS = [
        'slug', 'key', 'group', 'type', 'status', 'model_type', 'url', 'target', 'robots',
        'schema_type', 'canonical_url', 'demo_url', 'documentation_url', 'download_file_path',
        'images', 'image', 'og_image', 'twitter_image', 'featured_image', 'icon', 'placement', 'pricing_type',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach (Schema::getColumns($table) as $column) {
                $name = $column['name'];
                if (in_array($name, self::SKIP_COLUMNS, true) || !preg_match('/char|text|json/i', $column['type_name'])) {
                    continue;
                }

                DB::table($table)
                    ->where($name, 'like', '%' . self::OLD . '%')
                    ->update([$name => DB::raw('REPLACE(' . DB::getQueryGrammar()->wrap($name) . ", '" . self::OLD . "', '" . self::NEW . "')")]);
            }
        }

        // Settings are cached forever by SettingService; make sure the new values show immediately.
        Cache::forget('settings');
        if (class_exists(\App\Services\SettingService::class)) {
            app(\App\Services\SettingService::class)->clearCache();
        }
    }

    public function down(): void
    {
        // Brand rename is intentional and not reverted automatically.
    }
};
