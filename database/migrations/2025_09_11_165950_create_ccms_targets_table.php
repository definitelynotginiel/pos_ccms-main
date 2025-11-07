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
        Schema::create('ccms_targets', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code');
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->decimal('target');
            $table->decimal('actual_income')->nullable();
            $table->string('month');
            $table->boolean('isAchieved')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ccms_targets');
    }
};
