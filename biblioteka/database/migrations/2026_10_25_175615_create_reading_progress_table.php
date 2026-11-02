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
        Schema::create('reading_progress', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('book_isbn');
            
            $table->integer('current_page')->default(1);
            $table->integer('total_pages')->default(1);
            $table->integer('time_spent_seconds')->default(0);
            $table->boolean('is_completed')->default(false);
            
            $table->timestamps();

            
            $table->foreign('user_id')->references('kodsID')->on('Lietotajs')->onDelete('cascade');
            $table->foreign('book_isbn')->references('ISBN')->on('Gramata')->onDelete('cascade');
        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reading_progress');
    }
};
