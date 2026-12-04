<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('researcher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['reading', 'experiment', 'writing']);
            $table->enum('status', ['planned', 'in_progress', 'blocked', 'done'])->default('planned');
            $table->enum('priority', ['low', 'medium', 'high'])->default('low');
            $table->date('due_date')->nullable();
            $table->text('blocked_reason')->nullable();
            $table->timestamps();

            $table->index(['researcher_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_items');
    }
};
