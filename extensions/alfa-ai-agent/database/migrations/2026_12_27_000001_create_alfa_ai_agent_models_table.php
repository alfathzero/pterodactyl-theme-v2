<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_ai_agent_models')) {
            Schema::create('alfa_ai_agent_models', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id');
                $table->unsignedInteger('owner_id')->index();
                $table->string('model_id', 191);
                $table->string('display_name', 191)->nullable();
                $table->string('owned_by', 191)->nullable();
                $table->boolean('is_free')->default(false);
                $table->string('status', 16)->default('untested');
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_tested_at')->nullable();
                $table->string('last_test_status', 16)->nullable();
                $table->timestamps();
                $table->unique(['server_id', 'model_id'], 'alfa_ai_agent_models_unique');
                $table->index(['server_id', 'enabled'], 'alfa_ai_agent_models_enabled_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_ai_agent_models');
    }
};
