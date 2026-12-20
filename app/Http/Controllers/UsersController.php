<?php

namespace App\Http\Controllers;

use App\Services\Users;
use Illuminate\Http\Request;

class UsersController
{
    public function store(Request $request, Users $users)
    {
        abort_unless(auth()->user()->is_admin, 403, 'Только для администратора');

        $validated = $request->validate([
            'login'    => ['required', 'string', 'max:30', 'unique:users,login'],
            'password' => ['required', 'string', 'min:6', 'max:20'],
            'nickname' => ['nullable', 'string', 'max:30'],
        ], [
            'login.unique' => 'Этот логин уже занят',
        ], [
            'login'    => 'Логин',
            'password' => 'Пароль',
            'nickname' => 'Ник',
        ]);

        $nickname = trim((string) ($validated['nickname'] ?? '')) ?: null;
        if ($nickname && $users->nicknameTaken($nickname)) {
            return response()->json([
                'message' => 'Этот ник уже занят',
                'errors'  => ['nickname' => ['Этот ник уже занят']],
            ], 422);
        }

        $id = $users->create(trim($validated['login']), $validated['password'], $nickname);

        return response()->json(['data' => ['id' => $id]], 201);
    }
}
