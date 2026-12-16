<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target_amount_piasters')->nullable();
            $table->string('status', 20)->default('open');
            $table->boolean('is_recurring')->default(false);
            $table->string('recurrence', 20)->nullable();
            $table->date('next_due_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['institution_id', 'status']);
            $table->index(['institution_id', 'is_recurring', 'next_due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cases');
    }
};
