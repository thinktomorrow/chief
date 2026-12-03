<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chief_messages', function (Blueprint $table) {
            $table->id();
            $table->string('source')->default('local');
            $table->string('external_id')->nullable();
            $table->string('type');
            $table->string('status')->default('inactive');
            $table->json('permissions')->nullable();
            $table->string('severity')->default('info');
            $table->string('title');
            $table->json('data')->nullable();
            $table->boolean('dismissible')->default(true);
            $table->unsignedInteger('revision')->default(1);
            $table->json('presentations');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index(['status', 'starts_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chief_messages');
    }
};
