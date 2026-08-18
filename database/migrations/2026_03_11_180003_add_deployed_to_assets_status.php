<?php

use Illuminate\Database\Migrations\Migration;
use App\Support\CompatibleSchema;

return new class extends Migration {
    public function up(): void
    {
        CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN status ENUM('draft','in_stock','available','assigned','deployed','reserved','maintenance','in_repair','retired','disposed','lost','stolen') DEFAULT 'available'");
    }

    public function down(): void
    {
        CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN status ENUM('draft','in_stock','available','assigned','reserved','maintenance','in_repair','retired','disposed','lost','stolen') DEFAULT 'available'");
    }
};
