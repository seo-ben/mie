<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enterprise_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agency_id')->nullable();
            $table->string('category', 60);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2);
            $table->date('expense_date');
            $table->string('payment_method', 40)->default('cash');
            $table->string('beneficiary', 255)->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->boolean('deducted_from_vault')->default(false);
            $table->unsignedBigInteger('treasury_movement_id')->nullable();
            $table->enum('status', ['paid', 'pending', 'cancelled'])->default('paid');
            $table->text('cancellation_reason')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign('agency_id')->references('id')->on('agencies')->onDelete('set null');
            $table->foreign('treasury_movement_id')->references('id')->on('treasury_movements')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['expense_date', 'status']);
            $table->index(['category', 'agency_id']);
        });

        Schema::create('enterprise_debts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agency_id')->nullable();
            $table->string('creditor_name', 255);
            $table->string('creditor_phone', 40)->nullable();
            $table->string('creditor_type', 60)->default('fournisseur');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->decimal('principal_amount', 18, 2);
            $table->decimal('interest_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('remaining_amount', 18, 2);
            $table->date('incurred_date');
            $table->date('due_date')->nullable();
            $table->enum('status', ['unpaid', 'partial', 'paid', 'cancelled'])->default('unpaid');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('agency_id')->references('id')->on('agencies')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

            $table->index(['status', 'due_date']);
            $table->index('creditor_type');
        });

        Schema::create('enterprise_debt_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('debt_id');
            $table->string('reference', 50)->unique();
            $table->decimal('amount', 18, 2);
            $table->date('payment_date');
            $table->string('payment_method', 40)->default('cash');
            $table->boolean('deducted_from_vault')->default(false);
            $table->unsignedBigInteger('treasury_movement_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('processed_by');
            $table->timestamps();

            $table->foreign('debt_id')->references('id')->on('enterprise_debts')->onDelete('cascade');
            $table->foreign('treasury_movement_id')->references('id')->on('treasury_movements')->onDelete('set null');
            $table->foreign('processed_by')->references('id')->on('users')->onDelete('restrict');

            $table->index(['debt_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enterprise_debt_payments');
        Schema::dropIfExists('enterprise_debts');
        Schema::dropIfExists('enterprise_expenses');
    }
};
