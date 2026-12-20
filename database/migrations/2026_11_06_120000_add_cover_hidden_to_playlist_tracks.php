<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->boolean('cover_hidden')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->dropColumn('cover_hidden');
        });
    }
};
