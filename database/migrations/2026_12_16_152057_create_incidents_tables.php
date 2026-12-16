<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();

            // INC-AAAA-NNNNNN, se genera con el id al crear
            $table->string('code', 20)->nullable()->unique();

            $table->foreignId('incident_type_id')
                ->constrained('incident_types')
                ->restrictOnDelete();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->restrictOnDelete();

            $table->foreignId('guide_id')
                ->nullable()
                ->constrained('guides')
                ->nullOnDelete();

            // Quién la registró: cuenta (member) o, si no hay login, el dispositivo
            $table->foreignId('member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();

            $table->foreignId('directory_person_id')
                ->nullable()
                ->constrained('directory_people')
                ->nullOnDelete();

            $table->string('device_id', 100)->nullable()->index();

            $table->string('subject');
            $table->text('message')->nullable();

            // open, in_progress, resolved, closed, unconfirmed
            $table->string('status', 20)->default('open')->index();

            // ai | staff (métrica de quién la resolvió)
            $table->string('resolved_by', 10)->nullable()->index();

            // null = aún sin respuesta del usuario
            $table->boolean('user_confirmed')->nullable();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Ruta en disco privado (nunca se expone en la API)
            $table->string('dni_photo_path')->nullable();

            $table->timestamp('ai_answered_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('auto_close_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();
        });

        // Bitácora de auditoría: solo se agregan filas, nunca se editan
        Schema::create('incident_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('incident_id')
                ->constrained('incidents')
                ->cascadeOnDelete();

            // created, ai_answered, user_confirmed, user_rejected, escalated,
            // assigned, staff_reply, status_changed, auto_closed, closed, photo_uploaded
            $table->string('type', 30)->index();

            // member | user | ai | system
            $table->string('actor_type', 10);
            $table->unsignedBigInteger('actor_id')->nullable();

            $table->text('body')->nullable();
            $table->json('meta')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['incident_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_events');
        Schema::dropIfExists('incidents');
    }
};
