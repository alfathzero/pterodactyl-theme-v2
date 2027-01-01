<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_push_subscriptions')) {
            Schema::create('alfa_push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('endpoint_hash', 64)->unique();
                $table->text('endpoint');
                $table->text('p256dh');
                $table->text('auth');
                $table->string('content_encoding', 32)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_push_subscriptions');
    }
};
