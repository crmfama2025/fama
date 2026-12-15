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
        Schema::create('investor_bank_masters', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('banking_region')->default(1)->comment('1-local, 2-international');
            $table->string('investor_bank_name', 255);
            $table->string('investor_bank_name_arabic', 255);
            $table->integer('status')->default(1);
            $table->integer('added_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investor_bank_masters');
    }
};
