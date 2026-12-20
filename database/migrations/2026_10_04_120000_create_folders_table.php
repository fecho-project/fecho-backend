<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name', 50);
            $table->foreignUlid('cover_image_id')->nullable()->constrained('images')->nullOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->useCurrent()->index();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();

            $table->index('created_by');
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->foreignUlid('folder_id')
                ->nullable()
                ->constrained('folders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('playlists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
        });

        Schema::dropIfExists('folders');
    }
};
