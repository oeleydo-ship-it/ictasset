<?php

use Illuminate\Database\Migrations\Migration;
use App\Support\CompatibleSchema;

return new class extends Migration {
    public function up(): void
    {
        CompatibleSchema::mysqlStatement("ALTER TABLE consumable_transactions MODIFY COLUMN type ENUM('in', 'out', 'adjustment')");
    }

    public function down(): void
    {
        CompatibleSchema::mysqlStatement("ALTER TABLE consumable_transactions MODIFY COLUMN type ENUM('in', 'out')");
    }
};
