<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('audience', 20)->default('all');      // all | student | teacher
            $table->json('trigger_phrases')->nullable();
            $table->string('status', 20)->default('draft');      // draft | published
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['area_id', 'status']);
        });

        Schema::create('guide_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('guides')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('title')->nullable();
            $table->text('content');
            $table->timestamps();

            $table->index(['guide_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_steps');
        Schema::dropIfExists('guides');
    }
};
