<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_leaderboard_stats')) {
            Schema::create('alfa_leaderboard_stats', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->unique();
                $table->string('server_uuid', 64);
                $table->string('name');
                $table->unsignedInteger('owner_id')->nullable();
                $table->string('owner_username')->nullable();
                $table->decimal('cpu_percent', 8, 2)->default(0);
                $table->unsignedInteger('memory_mb')->default(0);
                $table->unsignedInteger('disk_mb')->default(0);
                $table->boolean('online')->default(false);
                $table->timestamp('collected_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_leaderboard_stats');
    }
};
