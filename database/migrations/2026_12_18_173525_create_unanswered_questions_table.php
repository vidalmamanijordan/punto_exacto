<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unanswered_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->unsignedBigInteger('campus_id')->nullable();
            $table->string('device_id', 100)->nullable();
            $table->string('message', 500);
            $table->string('normalized', 500)->index();   // para agrupar preguntas iguales
            $table->string('status', 20)->default('pending')->index(); // pending | handled | ignored
            $table->foreignId('guide_id')->nullable()->constrained('guides')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unanswered_questions');
    }
};
