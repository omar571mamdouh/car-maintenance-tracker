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
            // 1. تغيير scheduled_date لـ due_date (أوضح)
            if (Schema::hasColumn('upcoming_maintenance', 'scheduled_date')) {
                $table->renameColumn('scheduled_date', 'due_date');
            }
            
            // 2. إضافة due_mileage - العداد المتوقع
            if (!Schema::hasColumn('upcoming_maintenance', 'due_mileage')) {
                $table->integer('due_mileage')->nullable()->after('due_date')
                      ->comment('Expected mileage for maintenance');
            }
            
            // 3. تحديث status - إضافة overdue
            DB::statement("ALTER TABLE upcoming_maintenance MODIFY COLUMN status ENUM('pending', 'done', 'canceled', 'overdue') DEFAULT 'pending'");
            
            // 4. إضافة priority - الأولوية
            if (!Schema::hasColumn('upcoming_maintenance', 'priority')) {
                $table->enum('priority', ['low', 'medium', 'high'])
                      ->default('medium')
                      ->after('status')
                      ->comment('Low: >30 days, Medium: 7-30 days, High: <7 days');
            }
            
            // 5. ربط مع آخر صيانة (اختياري - للتتبع)
            if (!Schema::hasColumn('upcoming_maintenance', 'last_maintenance_id')) {
                $table->unsignedBigInteger('last_maintenance_id')->nullable()->after('type_id');
                $table->foreign('last_maintenance_id')
                      ->references('id')
                      ->on('maintenance_records')
                      ->onDelete('set null');
            }
            
            // 6. إضافة notes إذا مش موجود
            if (!Schema::hasColumn('upcoming_maintenance', 'notes')) {
                $table->text('notes')->nullable()->after('reminder_sent');
            }
            
            // 7. Indexes للأداء
            $table->index(['status', 'due_date'], 'idx_status_due_date');
            $table->index(['car_id', 'status'], 'idx_car_status');
            $table->index('priority', 'idx_priority');
        });
    }

    public function down(): void
    {
        Schema::table('upcoming_maintenance', function (Blueprint $table) {
            // حذف foreign key
            $table->dropForeign(['last_maintenance_id']);
            
            // حذف indexes
            $table->dropIndex('idx_status_due_date');
            $table->dropIndex('idx_car_status');
            $table->dropIndex('idx_priority');
            
            // حذف الأعمدة
            $table->dropColumn([
                'due_mileage',
                'priority',
                'last_maintenance_id',
                'notes'
            ]);
            
            // إرجاع الاسم
            if (Schema::hasColumn('upcoming_maintenance', 'due_date')) {
                $table->renameColumn('due_date', 'scheduled_date');
            }
            
            // إرجاع status للحالة القديمة
            DB::statement("ALTER TABLE upcoming_maintenance MODIFY COLUMN status ENUM('pending', 'done', 'canceled') DEFAULT 'pending'");
        });
    }
};