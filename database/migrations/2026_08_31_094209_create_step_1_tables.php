<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('path', 250);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');

            $table->string('format', 10)->nullable();
            $table->unsignedSmallInteger('bitrate')->nullable();
            $table->unsignedInteger('sample_rate')->nullable();
            $table->unsignedTinyInteger('channels')->nullable();
        });

        Schema::create('playlists', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name', 50);
            $table->boolean('is_default');
            $table->foreignUlid('cover_image_id')->nullable()->constrained('images')->nullOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->useCurrent()->index();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();

            $table->index(['created_by', 'is_default']);
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name', 100);
            $table->string('author', 100);
            $table->unsignedInteger('duration');

            $table->string('source_type', 20)->nullable(true);
            $table->string('source_id', 100)->nullable(true);
            $table->unique(['source_type', 'source_id']);
            $table->string('source_url', 500)->nullable();

            $table->foreignUlid('cover_image_id')->nullable()->constrained('images')->nullOnDelete();

            $table->string('status', 10)->default('ready');
            $table->foreignUlid('audio_file_id')->nullable()->constrained('files')->cascadeOnDelete();

            $table->timestamp('created_at');
            $table->timestamp('updated_at')->useCurrent()->index();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();
        });

        Schema::create('playlist_tracks', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('playlist_id')->constrained('playlists')->cascadeOnDelete();
            $table->foreignUlid('track_id')->constrained('tracks')->cascadeOnDelete();
            $table->unique(['playlist_id', 'track_id']);

            $table->string('name', 100);
            $table->string('author', 100);

            $table->foreignUlid('cover_image_id')->nullable()->constrained('images')->nullOnDelete();

            $table->bigInteger('position')->default(0);
            $table->index(['playlist_id', 'position']);

            $table->timestamp('created_at');
            $table->timestamp('updated_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playlist_tracks');
        Schema::dropIfExists('tracks');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('files');
    }
};
