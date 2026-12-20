<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController
{
    public function login(LoginRequest $request)
    {
        $validated = $request->validated();
        $user = User::where('login', $validated['login'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Неверный логин или пароль'], 401);
        }

        $plainToken = Str::random(60);

        DB::table('api_tokens')->insert([
            'token'        => hash('sha256', $plainToken),
            'user_id'      => $user->id,
            'created_at'   => Carbon::now(),
            'last_used_at' => Carbon::now(),
        ]);

        return response()->json([
            'token' => $plainToken
        ]);
    }

    public function logout(Request $request)
    {
        $plainToken = $request->bearerToken();

        if ($plainToken) {
            DB::table('api_tokens')
                ->where('user_id', Auth::id())
                ->where('token', hash('sha256', $plainToken))
                ->delete();
        }

        return response()->json(null);
    }
}