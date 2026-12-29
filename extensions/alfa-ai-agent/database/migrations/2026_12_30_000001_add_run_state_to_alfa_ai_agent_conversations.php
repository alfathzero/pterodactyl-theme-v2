<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_ai_agent_conversations')) {
            return;
        }

        Schema::table('alfa_ai_agent_conversations', function (Blueprint $table) {
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'run_status')) {
                $table->string('run_status', 20)->default('idle')->index();
            }
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'run_token')) {
                $table->string('run_token', 64)->nullable();
            }
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'run_started_at')) {
                $table->timestamp('run_started_at')->nullable();
            }
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'run_heartbeat_at')) {
                $table->timestamp('run_heartbeat_at')->nullable();
            }
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'cancel_requested')) {
                $table->boolean('cancel_requested')->default(false);
            }
            if (! Schema::hasColumn('alfa_ai_agent_conversations', 'run_error')) {
                $table->text('run_error')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('alfa_ai_agent_conversations')) {
            return;
        }

        Schema::table('alfa_ai_agent_conversations', function (Blueprint $table) {
            foreach (['run_error', 'cancel_requested', 'run_heartbeat_at', 'run_started_at', 'run_token', 'run_status'] as $column) {
                if (Schema::hasColumn('alfa_ai_agent_conversations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
