<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Services\Library::class);
    }

    public function boot(): void
    {
        Vite::createAssetPathsUsing(fn (string $path) => '/' . $path);

        Auth::viaRequest('api-token', function (Request $request) {
            $plainToken = $request->bearerToken();
            if (!$plainToken) {
                return null;
            }

            $hashedToken = hash('sha256', $plainToken);

            $record = DB::table('api_tokens')->where('token', $hashedToken)->first();
            if (!$record) {
                return null;
            }

            DB::table('api_tokens')
                ->where('user_id', $record->user_id)
                ->where('token', $hashedToken)
                ->update(['last_used_at' => Carbon::now()]);

            return User::find($record->user_id);
        });
    }
}