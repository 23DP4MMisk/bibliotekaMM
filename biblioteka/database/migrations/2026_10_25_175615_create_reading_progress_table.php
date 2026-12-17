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
        Schema::create('LasisanasProgress', function (Blueprint $table) {
            $table->id('LasisanasProgress_ID');
            $table->integer('Lietotajs');
            $table->integer('Gramatas');

            $table->integer('pasreizeja_lappuse')->default(1);
            $table->integer('kopejais_lappusu_skaits')->default(1);
            $table->integer('pavadits_laiks_sekundes')->default(0);
            $table->boolean('pabeigts')->default(false);

            $table->timestamps();


            $table->foreign('Lietotajs')->references('kodsID')->on('Lietotajs')->onDelete('cascade');
            $table->foreign('Gramatas')->references('ISBN')->on('Gramata')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('LasisanasProgress');
    }
};