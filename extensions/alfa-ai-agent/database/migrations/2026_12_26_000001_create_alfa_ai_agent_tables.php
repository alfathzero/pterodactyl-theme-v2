<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_ai_agent_configs')) {
            Schema::create('alfa_ai_agent_configs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->unique();
                $table->unsignedInteger('owner_id')->index();
                $table->string('endpoint', 2048);
                $table->text('api_key')->nullable();
                $table->string('model', 120)->nullable();
                $table->text('custom_instruction')->nullable();
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_tested_at')->nullable();
                $table->string('last_test_status', 32)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('alfa_ai_agent_conversations')) {
            Schema::create('alfa_ai_agent_conversations', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id');
                $table->unsignedInteger('user_id');
                $table->string('title', 160)->default('Percakapan baru');
                $table->timestamps();
                $table->index(['server_id', 'user_id'], 'alfa_ai_agent_conv_owner_index');
            });
        }

        if (! Schema::hasTable('alfa_ai_agent_messages')) {
            Schema::create('alfa_ai_agent_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversation_id')->index();
                $table->string('role', 20);
                $table->longText('content')->nullable();
                $table->longText('tool_calls')->nullable();
                $table->string('tool_call_id', 160)->nullable();
                $table->string('name', 120)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('alfa_ai_agent_audit_logs')) {
            Schema::create('alfa_ai_agent_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('server_id')->index();
                $table->unsignedInteger('user_id')->index();
                $table->string('tool', 60);
                $table->string('action', 60);
                $table->text('target')->nullable();
                $table->longText('meta')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_ai_agent_audit_logs');
        Schema::dropIfExists('alfa_ai_agent_messages');
        Schema::dropIfExists('alfa_ai_agent_conversations');
        Schema::dropIfExists('alfa_ai_agent_configs');
    }
};
