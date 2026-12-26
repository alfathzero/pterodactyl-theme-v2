<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alfa_ai_agent_configs')) {
            Schema::table('alfa_ai_agent_configs', function (Blueprint $table) {
                $table->string('model', 191)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('alfa_ai_agent_configs')) {
            Schema::table('alfa_ai_agent_configs', function (Blueprint $table) {
                $table->string('model', 120)->nullable()->change();
            });
        }
    }
};
