<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_chat_messages')) {
            Schema::create('alfa_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->index();
                $table->text('body');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('alfa_chat_reactions')) {
            Schema::create('alfa_chat_reactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('message_id')->index();
                $table->unsignedInteger('user_id');
                $table->string('emoji', 16);
                $table->timestamps();
                $table->unique(['message_id', 'user_id', 'emoji'], 'alfa_chat_reaction_unique');
            });
        }

        if (! Schema::hasTable('alfa_chat_mutes')) {
            Schema::create('alfa_chat_mutes', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->unique();
                $table->timestamp('muted_until')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('alfa_chat_presence')) {
            Schema::create('alfa_chat_presence', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->primary();
                $table->timestamp('last_seen')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_chat_presence');
        Schema::dropIfExists('alfa_chat_mutes');
        Schema::dropIfExists('alfa_chat_reactions');
        Schema::dropIfExists('alfa_chat_messages');
    }
};
