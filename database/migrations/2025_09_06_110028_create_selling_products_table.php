<?php

use App\Models\Menus;
use App\Models\User;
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
        Schema::create('selling_products', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code');
            $table->string('image_path');
            $table->string('name');
            $table->string('description');
            $table->decimal('price' ,10,2);
            $table->string('sizes');
            $table->foreignIdFor(Menus::class)->constrained()->cascadeOnDelete();
            $table->boolean('isActive')->default(true);
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('selling_products');
    }
};
