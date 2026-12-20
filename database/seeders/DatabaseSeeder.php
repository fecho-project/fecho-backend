<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Storage;
use Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('local')->deleteDirectory('audio');
        Storage::disk('local')->makeDirectory('audio');
        Storage::disk('local')->deleteDirectory('images');
        Storage::disk('local')->makeDirectory('images');

        $userId = (string) Str::ulid();

        DB::table('users')->insert([
            'id'           => $userId,
            'nickname'     => 'Admin',
            'login'        => 'admin',
            'password'     => Hash::make('password'),
            'is_admin'     => true,
            'created_at'   => Carbon::now(),
            'updated_at'   => Carbon::now(),
            'created_by'   => $userId,
            'updated_by'   => $userId,
        ]);

        DB::table('playlists')->insert([
            'id'         => (string) Str::ulid(),
            'name'       => 'Сохранёнки',
            'is_default' => true,
            'created_at' => Carbon::now(),
            'created_by' => $userId
        ]);

        DB::table('api_tokens')->insert([
            'token' => hash('sha256', 'local-dev'),
            'user_id' => $userId,
            'created_at' => Carbon::now(),
            'last_used_at' => Carbon::now()
        ]);
    }
}
