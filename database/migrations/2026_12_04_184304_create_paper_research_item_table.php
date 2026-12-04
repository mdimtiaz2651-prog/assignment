<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paper_research_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['paper_id', 'research_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_research_item');
    }
};
