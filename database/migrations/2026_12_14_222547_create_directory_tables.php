<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directory_imports', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                          // student | teacher
            $table->string('file_name');
            $table->string('status', 20)->default('processing'); // processing | completed | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->json('errors')->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('directory_people', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                 // student | teacher
            $table->string('code', 30);                 // código de estudiante o docente
            $table->string('full_name');
            $table->string('username', 100)->nullable();
            $table->string('institutional_email')->nullable();

            // Datos personales: se guardan cifrados (ver el modelo)
            $table->text('document_number')->nullable();
            $table->text('phone')->nullable();
            $table->text('birth_date')->nullable();
            $table->text('religion')->nullable();

            $table->string('sex', 1)->nullable();       // M | F
            $table->string('country', 100)->nullable();

            // Datos académicos
            $table->string('contract_mode', 100)->nullable();
            $table->string('study_mode', 100)->nullable();
            $table->string('campus', 150)->nullable();
            $table->string('faculty', 255)->nullable();
            $table->string('program', 255)->nullable();
            $table->string('cycle', 20)->nullable();
            $table->string('group_name', 20)->nullable();
            $table->timestamp('enrolled_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->foreignId('last_import_id')->nullable()->constrained('directory_imports')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'code']);
            $table->index('institutional_email');
            $table->index('campus');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_people');
        Schema::dropIfExists('directory_imports');
    }
};
