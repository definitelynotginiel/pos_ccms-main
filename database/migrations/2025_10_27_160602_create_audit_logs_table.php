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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->index();
            $table->string('transaction_type')->index();
            $table->text('description');
            $table->json('details'); // Immutable snapshot of data
            $table->json('old_values')->nullable(); // For updates: previous values
            $table->json('new_values')->nullable(); // For updates: new values
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('auditable_type')->index(); // Polymorphic: Model class name
            $table->unsignedBigInteger('auditable_id')->index(); // Polymorphic: Model ID
            $table->string('action')->default('created'); // created, updated, deleted
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            
            // Composite index for polymorphic relationship
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};