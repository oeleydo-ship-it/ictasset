<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('software_licenses') && Schema::hasColumn('software_licenses', 'status')) {
            Schema::table('software_licenses', function (Blueprint $table) {
                $table->string('status', 30)->default('active')->change();
            });
        }

        if (Schema::hasTable('software_license_keys') && Schema::hasColumn('software_license_keys', 'status')) {
            Schema::table('software_license_keys', function (Blueprint $table) {
                $table->string('status', 30)->default('active')->change();
            });
        }

        if (Schema::hasTable('subscriptions') && Schema::hasColumn('subscriptions', 'status')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->string('status', 30)->default('trialing')->change();
            });
        }

        $this->replaceUniqueIndex('assets', 'assets_asset_code_unique', ['workspace_id', 'asset_code']);
        $this->replaceUniqueIndex('employees', 'employees_employee_code_unique', ['workspace_id', 'employee_code']);
        $this->replaceUniqueIndex('locations', 'locations_code_unique', ['workspace_id', 'code']);
        $this->replaceUniqueIndex('teams', 'teams_code_unique', ['workspace_id', 'code']);
        $this->replaceUniqueIndex('components', 'components_sku_unique', ['workspace_id', 'sku']);
        $this->replaceUniqueIndex('categories', 'categories_type_code_unique', ['workspace_id', 'type', 'code']);
        $this->replaceUniqueIndex('brands', 'brands_code_unique', ['workspace_id', 'code']);

        if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'workspace_id') && ! $this->hasIndex('audit_logs', 'audit_logs_workspace_id_index')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index('workspace_id', 'audit_logs_workspace_id_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('audit_logs') && $this->hasIndex('audit_logs', 'audit_logs_workspace_id_index')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropIndex('audit_logs_workspace_id_index');
            });
        }

        $this->restoreUniqueIndex('brands', ['workspace_id', 'code'], null);
        $this->restoreUniqueIndex('categories', ['workspace_id', 'type', 'code'], ['type', 'code']);
        $this->restoreUniqueIndex('components', ['workspace_id', 'sku'], ['sku']);
        $this->restoreUniqueIndex('teams', ['workspace_id', 'code'], ['code']);
        $this->restoreUniqueIndex('locations', ['workspace_id', 'code'], ['code']);
        $this->restoreUniqueIndex('employees', ['workspace_id', 'employee_code'], ['employee_code']);
        $this->restoreUniqueIndex('assets', ['workspace_id', 'asset_code'], ['asset_code']);
    }

    /**
     * @param  list<string>  $newColumns
     */
    private function replaceUniqueIndex(string $tableName, string $oldIndexName, array $newColumns): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName, $oldIndexName, $newColumns) {
            if ($this->hasIndex($tableName, $oldIndexName)) {
                $table->dropUnique($oldIndexName);
            }

            $newIndexName = $tableName.'_'.implode('_', $newColumns).'_unique';
            if (! $this->hasIndex($tableName, $newIndexName)) {
                $table->unique($newColumns, $newIndexName);
            }
        });
    }

    /**
     * @param  list<string>  $compositeColumns
     * @param  list<string>|null  $singleColumns
     */
    private function restoreUniqueIndex(string $tableName, array $compositeColumns, ?array $singleColumns): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $compositeName = $tableName.'_'.implode('_', $compositeColumns).'_unique';
        Schema::table($tableName, function (Blueprint $table) use ($tableName, $compositeName, $singleColumns) {
            if ($this->hasIndex($tableName, $compositeName)) {
                $table->dropUnique($compositeName);
            }

            if ($singleColumns !== null) {
                $singleName = $tableName.'_'.implode('_', $singleColumns).'_unique';
                if (! $this->hasIndex($tableName, $singleName)) {
                    $table->unique($singleColumns, $singleName);
                }
            }
        });
    }

    private function hasIndex(string $tableName, string $indexName): bool
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }
};
