<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('upcoming_maintenance', function (Blueprint $table) {

            // 🔄 1) Rename scheduled_date → due_date (لو موجود)
            if (Schema::hasColumn('upcoming_maintenance', 'scheduled_date')) {
                $table->renameColumn('scheduled_date', 'due_date');
            }

            // 🔧 2) Add due_mileage (لو مش موجود)
            if (!Schema::hasColumn('upcoming_maintenance', 'due_mileage')) {
                $table->integer('due_mileage')->nullable()->after('due_date');
            }

            // 🔧 3) Add notes column (لو مش موجود)
            if (!Schema::hasColumn('upcoming_maintenance', 'notes')) {
                $table->text('notes')->nullable()->after('due_mileage');
            }

            // 🔧 4) Add priority column
            if (!Schema::hasColumn('upcoming_maintenance', 'priority')) {
                $table->enum('priority', ['low', 'medium', 'high'])
                    ->default('medium')
                    ->after('status');
            }

            // 🔧 5) Add last_maintenance_id column
            if (!Schema::hasColumn('upcoming_maintenance', 'last_maintenance_id')) {
                $table->unsignedBigInteger('last_maintenance_id')
                    ->nullable()
                    ->after('priority');
            }
        });

        // 🔄 6) Modify ENUM status to include overdue
        DB::statement("
            ALTER TABLE upcoming_maintenance
            MODIFY status ENUM('pending','done','canceled','overdue')
            DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        Schema::table('upcoming_maintenance', function (Blueprint $table) {

            // 🔙 Reverse rename
            if (Schema::hasColumn('upcoming_maintenance', 'due_date')) {
                $table->renameColumn('due_date', 'scheduled_date');
            }

            // 🔙 Drop added columns if they exist
            if (Schema::hasColumn('upcoming_maintenance', 'due_mileage')) {
                $table->dropColumn('due_mileage');
            }

            if (Schema::hasColumn('upcoming_maintenance', 'priority')) {
                $table->dropColumn('priority');
            }

            if (Schema::hasColumn('upcoming_maintenance', 'last_maintenance_id')) {
                $table->dropColumn('last_maintenance_id');
            }

            if (Schema::hasColumn('upcoming_maintenance', 'notes')) {
                $table->dropColumn('notes');
            }
        });

        // 🔙 Restore original enum (لو حبيت)
        DB::statement("
            ALTER TABLE upcoming_maintenance
            MODIFY status ENUM('pending','done','canceled')
            DEFAULT 'pending'
        ");
    }
};
