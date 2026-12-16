<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_piasters');
            $table->unsignedBigInteger('paid_piasters')->default(0);
            $table->date('due_on')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_debts');
    }
};
