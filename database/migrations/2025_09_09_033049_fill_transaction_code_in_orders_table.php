<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\Order;

return new class extends Migration
{
    public function up(): void
    {
        // Fill existing orders with unique transaction codes
        Order::whereNull('transaction_code')->get()->each(function ($order) {
            $order->transaction_code = 'ORD-' . Str::upper(Str::random(8));
            $order->save();
        });

        // Make the column UNIQUE
        Schema::table('orders', function (Blueprint $table) {
            $table->string('transaction_code')->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['transaction_code']);
        });
    }
};
