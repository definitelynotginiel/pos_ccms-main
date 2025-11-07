<?php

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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->timestamp('time_in')->nullable();
            $table->timestamp('time_out')->nullable();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'partial', 'absent'])->default('present');
            $table->timestamps();
            
            // Ensure one attendance record per email per day
            $table->unique(['email', 'attendance_date']);
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
