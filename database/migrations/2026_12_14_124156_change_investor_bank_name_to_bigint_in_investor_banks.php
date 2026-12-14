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
        Schema::table('investor_banks', function (Blueprint $table) {
            $table->unsignedBigInteger('investor_bank_name')->change();
        });

        // optional: lets the database enforce valid ids
        Schema::table('investor_banks', function (Blueprint $table) {
            $table->foreign('investor_bank_name')
                ->references('id')->on('investor_bank_masters');
        });
    }

    public function down(): void
    {
        Schema::table('investor_banks', function (Blueprint $table) {
            $table->dropForeign(['investor_bank_name']);
        });

        Schema::table('investor_banks', function (Blueprint $table) {
            $table->string('investor_bank_name', 255)->change();
        });
    }
};
