<?php 
// database/migrations/xxxx_add_payment_fields_to_maintenance_records.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentFieldsToMaintenanceRecords extends Migration
{
    public function up()
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->string('payment_status')->default('unpaid'); // unpaid, partial, paid
            $table->unsignedBigInteger('payment_id')->nullable();
        });
    }

    public function down()
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'payment_id']);
        });
    }
}
