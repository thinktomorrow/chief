<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chief_message_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('chief_messages')->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('revision');
            $table->dateTime('seen_at')->nullable();
            $table->dateTime('dismissed_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('chief_users')->cascadeOnDelete();
            $table->unique(['message_id', 'user_id', 'revision']);
            $table->index(['user_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chief_message_interactions');
    }
};
