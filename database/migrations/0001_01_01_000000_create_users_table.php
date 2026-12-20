<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('nickname', 30)->nullable(true);
            $table->string('login', 30)->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->foreignUlid('avatar_image_id')->nullable()->constrained('images')->nullOnDelete();
            $table->string('logo_text', 24)->nullable();

            $table->timestamp('created_at');
            $table->timestamp('updated_at');
            $table->ulid('created_by');
            $table->ulid('updated_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('images');
    }
};
