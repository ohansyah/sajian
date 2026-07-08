<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('onsite');
            $table->unsignedInteger('initial_price')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('final_price')->default(0);
            $table->string('payment_status')->default('pending');
            $table->string('order_status')->default('waiting');
            $table->string('payment_method')->nullable();
            $table->timestamps();

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
