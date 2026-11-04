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
        Schema::create('loans', function (Blueprint $table) {
            $table->id('loan_id');
            $table->foreignId('borrower_id')->constrained('members', 'member_id')->cascadeOnDelete();
            $table->foreignId('loan_type_id')->constrained('loan_types', 'loan_type_id')->restrictOnDelete();
            $table->decimal('loan_amount', 10, 2);
            $table->decimal('interest_rate', 5, 2); 
            $table->integer('loan_term'); 
            $table->date('date_applied');
            $table->date('date_approved')->nullable();
            $table->date('date_disbursed')->nullable();
            $table->decimal('outstanding_balance', 10, 2);
            $table->string('status')->default('pending'); // pending, approved, rejected, paid
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
