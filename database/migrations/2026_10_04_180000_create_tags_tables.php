<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name', 50);
            $table->string('color', 7);
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->useCurrent()->index();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();

            $table->unique(['created_by', 'name']);
        });

        Schema::create('tag_track', function (Blueprint $table) {
            $table->foreignUlid('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->foreignUlid('track_id')->constrained('tracks')->cascadeOnDelete();

            $table->primary(['tag_id', 'track_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_track');
        Schema::dropIfExists('tags');
    }
};
