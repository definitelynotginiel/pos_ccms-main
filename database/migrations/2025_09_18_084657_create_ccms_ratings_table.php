<?php

use App\Models\CcmsUser;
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
        Schema::create('ccms_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(CcmsUser::class)->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->integer('rating');
            $table->string('comment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ccms_ratings');
    }
};
