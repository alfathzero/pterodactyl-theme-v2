<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alfa_announcements')) {
            Schema::create('alfa_announcements', function (Blueprint $table) {
                $table->id();
                $table->text('message');
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('alfa_visits')) {
            Schema::create('alfa_visits', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_hash', 64)->index();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->timestamp('visited_at')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alfa_visits');
        Schema::dropIfExists('alfa_announcements');
    }
};
