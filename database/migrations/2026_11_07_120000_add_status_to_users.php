<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 100)->nullable();
        });
        DB::statement('CREATE UNIQUE INDEX users_nickname_lower_unique ON users (LOWER(nickname)) WHERE nickname IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_nickname_lower_unique');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
