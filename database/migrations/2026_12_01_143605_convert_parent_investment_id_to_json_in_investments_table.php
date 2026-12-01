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
            $table->json('parent_investment_id_tmp')->nullable();
        });

        DB::statement(
            'UPDATE investments
             SET parent_investment_id_tmp = JSON_ARRAY(parent_investment_id)
             WHERE parent_investment_id IS NOT NULL'
        );

        try {
            Schema::table('investments', function (Blueprint $table) {
                $table->dropForeign(['parent_investment_id']);
            });
        } catch (\Throwable $e) {
        }

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('parent_investment_id');
        });

        Schema::table('investments', function (Blueprint $table) {
            $table->json('parent_investment_id')->nullable()->after('reinvestment_or_not');
        });

        DB::statement('UPDATE investments SET parent_investment_id = parent_investment_id_tmp');

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('parent_investment_id_tmp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_investment_id_tmp')->nullable();
        });

        DB::statement(
            'UPDATE investments
             SET parent_investment_id_tmp = JSON_EXTRACT(parent_investment_id, "$[0]")
             WHERE parent_investment_id IS NOT NULL'
        );

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('parent_investment_id');
        });

        Schema::table('investments', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_investment_id')->nullable()->after('reinvestment_or_not');
        });

        DB::statement('UPDATE investments SET parent_investment_id = parent_investment_id_tmp');

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('parent_investment_id_tmp');
        });
    }
};
