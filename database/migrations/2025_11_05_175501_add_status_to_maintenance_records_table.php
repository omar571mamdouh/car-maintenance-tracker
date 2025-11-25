<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('maintenance_records', function (Blueprint $table) {
        $table->string('status')->default('تمت'); // الحالات الممكنة: تمت / قيد التنفيذ / قادمة / ملغاة
    });
}

public function down(): void
{
    Schema::table('maintenance_records', function (Blueprint $table) {
        $table->dropColumn('status');
    });
}

};
