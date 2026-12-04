<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->change();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->string('device_id')
                ->nullable()
                ->after('user_id');
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'place_id']);
            $table->unique(['user_id', 'place_id'], 'favorites_user_place_unique');
            $table->unique(['device_id', 'place_id'], 'favorites_device_place_unique');
        });
    }

    public function down(): void
    {
        Schema::table('favorites', function (Blueprint $table) {
            $table->dropUnique('favorites_user_place_unique');
            $table->dropUnique('favorites_device_place_unique');
            $table->dropForeign(['user_id']);
            $table->dropColumn('device_id');
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable(false)
                ->change();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->unique(['user_id', 'place_id']);
        });
    }
};
