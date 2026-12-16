<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->foreignId('guide_id')->nullable()->constrained('guides')->nullOnDelete();
            $table->string('name');
            $table->string('code', 100)->unique();
            $table->text('description')->nullable();
            $table->string('handling_mode', 20)->default('staff_only');   // ai_first | staff_only
            $table->string('audience', 20)->default('all');               // all | student | teacher
            $table->boolean('requires_identity')->default(true);
            $table->boolean('requires_photo')->default(false);
            $table->json('trigger_phrases')->nullable();
            $table->text('confirmation_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['area_id', 'name']);
            $table->index(['area_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_types');
    }
};
