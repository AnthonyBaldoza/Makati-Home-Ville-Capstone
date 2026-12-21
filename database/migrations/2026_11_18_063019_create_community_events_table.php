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
    Schema::create('community_events', function (Blueprint $table) {
        $table->id(); 
        $table->string('title');
        $table->string('type'); // meeting, cleanup, seminar, barangay
        $table->text('description')->nullable();
        $table->string('location')->nullable();
        $table->timestamp('start_at');
        $table->timestamp('end_at')->nullable();
        $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); #Gumagawa ng column para sa ID ng user na gumawa ng event.
        $table->timestamps();

        $table->index('start_at');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('community_events');
    }
};
