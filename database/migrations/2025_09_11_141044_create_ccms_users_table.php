<?php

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
        Schema::create('ccms_users', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();
            $table->string('image_path')->nullable();
            $table->string('name');
            $table->string('qr_code_path')->nullable();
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
        Schema::dropIfExists('ccms_users');
    }
};
