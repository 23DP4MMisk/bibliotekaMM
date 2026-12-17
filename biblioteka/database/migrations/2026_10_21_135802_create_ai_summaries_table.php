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
        Schema::create('AiKopsavilkumi', function (Blueprint $table) {
            $table->id('AiKopsavilkums_ID');

            $table->integer('Gramatas_ID');
            $table->foreign('Gramatas_ID')->references('ISBN')->on('Gramata')->onDelete('cascade');


            $table->text('teksts')->nullable();
            $table->integer('atsauksmju_skaits')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('AiKopsavilkumi');
    }
};
