<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedBigInteger('amount_piasters');
            $table->string('method', 20)->nullable();
            $table->string('donor_name')->nullable();
            $table->string('donor_phone', 30)->nullable();
            $table->string('recipient')->nullable();
            $table->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->foreignId('pharmacy_id')->nullable()->constrained('pharmacies')->nullOnDelete();
            $table->foreignId('pharmacy_debt_id')->nullable()->constrained('pharmacy_debts')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('occurred_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // الفهرسين المطلوبين للإحصائيات من غير كاش.
            $table->index(['institution_id', 'created_at']);
            $table->index(['institution_id', 'type']);
            $table->index(['institution_id', 'occurred_at']);
            $table->index(['institution_id', 'case_id']);
            $table->index(['institution_id', 'pharmacy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
