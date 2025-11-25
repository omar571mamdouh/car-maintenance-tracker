<?php 
// database/migrations/xxxx_create_payments_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('maintenance_id')->nullable();
            $table->json('maintenance_ids')->nullable();
            $table->integer('amount_cents');
            $table->string('currency')->default('EGP');
            $table->string('paymob_order_id')->nullable();
            $table->string('paymob_payment_token')->nullable();
            $table->string('iframe_id')->nullable();
            $table->string('status')->default('pending'); // pending, paid, failed
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}
