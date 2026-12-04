<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['place_id']);
        });

        Schema::table('search_histories', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->change();

            $table->foreignId('place_id')
                ->nullable()
                ->change();

            $table->string('device_id')
                ->nullable()
                ->after('user_id');

            $table->foreign('user_id')
                ->references('id')->on('users')
                ->nullOnDelete();

            $table->foreign('place_id')
                ->references('id')->on('places')
                ->nullOnDelete();
        });

        Schema::table('search_histories', function (Blueprint $table) {
            $table->index('device_id');
        });
    }

    public function down(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            $table->dropIndex(['device_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['place_id']);
            $table->dropColumn('device_id');
        });

        Schema::table('search_histories', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreignId('place_id')->nullable(false)->change();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('place_id')->references('id')->on('places')->cascadeOnDelete();
        });
    }
};
