<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['supervisor', 'researcher'])
                ->default('researcher')
                ->after('email');
            $table->string('phone', 30)->nullable()->after('role');
            $table->foreignId('supervisor_id')
                ->nullable()
                ->after('phone')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['supervisor_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['supervisor_id']);
            $table->dropIndex(['supervisor_id', 'role']);
            $table->dropColumn(['supervisor_id', 'role', 'phone']);
        });
    }
};
