<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Users
{
    public function create(string $login, string $password, ?string $nickname = null, bool $isAdmin = false): string
    {
        $userId = (string) Str::ulid();
        $now = now();

        DB::transaction(function () use ($userId, $login, $password, $nickname, $isAdmin, $now) {
            DB::table('users')->insert([
                'id'         => $userId,
                'nickname'   => $nickname,
                'login'      => $login,
                'password'   => Hash::make($password),
                'is_admin'   => $isAdmin,
                'created_at' => $now,
                'updated_at' => $now,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            DB::table('playlists')->insert([
                'id'         => (string) Str::ulid(),
                'name'       => 'Сохранёнки',
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
                'created_by' => $userId,
            ]);
        });

        return $userId;
    }

    public function loginTaken(string $login): bool
    {
        return DB::table('users')->where('login', $login)->exists();
    }

    public function nicknameTaken(string $nickname, ?string $exceptUserId = null): bool
    {
        return DB::table('users')
            ->whereRaw('LOWER(nickname) = ?', [mb_strtolower(trim($nickname))])
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->exists();
    }
}
