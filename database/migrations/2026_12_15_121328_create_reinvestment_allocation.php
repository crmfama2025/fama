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
        Schema::create('investment_reinvestment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->constrained('investor_payouts');
            $table->foreignId('parent_investment_id')->constrained('investments');
            $table->foreignId('child_investment_id')->constrained('investments');
            $table->decimal('allocated_amount', 15, 2);
            $table->timestamps();
            $table->unique(['payout_id', 'child_investment_id'], 'reinvestment_payout_child_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investment_reinvestment_allocations');
    }
};
