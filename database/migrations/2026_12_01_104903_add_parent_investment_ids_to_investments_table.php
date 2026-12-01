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
        Schema::table('investments', function (Blueprint $table) {
            $table->json('parent_investment_ids')
                ->nullable()
                ->after('parent_investment_id');
        });

        DB::statement(
            'UPDATE investments
             SET parent_investment_ids = JSON_ARRAY(parent_investment_id)
             WHERE parent_investment_id IS NOT NULL'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('parent_investment_ids');
        });
    }
};
