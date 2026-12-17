<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Quién conversa: cuenta con login o, si no hay, el dispositivo
            $table->foreignId('member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();

            $table->string('device_id', 100)->nullable()->index();

            // idle, awaiting_code, awaiting_photo, awaiting_confirmation
            $table->string('state', 30)->default('idle');

            $table->foreignId('incident_type_id')
                ->nullable()
                ->constrained('incident_types')
                ->nullOnDelete();

            $table->foreignId('incident_id')
                ->nullable()
                ->constrained('incidents')
                ->nullOnDelete();

            $table->foreignId('directory_person_id')
                ->nullable()
                ->constrained('directory_people')
                ->nullOnDelete();

            // Datos temporales del flujo (mensaje original, intentos de código, etc.)
            $table->json('context')->nullable();

            // Una conversación inactiva caduca y se reinicia sola
            $table->timestamp('expires_at')->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
