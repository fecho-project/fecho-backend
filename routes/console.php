<?php

use App\Services\Library;
use App\Services\Users;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tracks:prune', function (Library $library) {
    $this->info('Удалено треков без плейлистов: ' . $library->pruneOrphans());
})->purpose('Удалить треки, которых нет ни в одном плейлисте, вместе с файлами');

Schedule::command('tracks:prune')->daily();

Artisan::command('user:create {login} {--nickname=} {--password=} {--admin}', function (Users $users, string $login) {
    if ($users->loginTaken($login)) {
        $this->error("Логин «{$login}» уже занят");
        return 1;
    }

    $nickname = $this->option('nickname') ?: null;
    if ($nickname && $users->nicknameTaken($nickname)) {
        $this->error("Ник «{$nickname}» уже занят");
        return 1;
    }

    $password = $this->option('password') ?: $this->secret('Пароль');
    if (! $password || mb_strlen($password) < 6) {
        $this->error('Пароль — минимум 6 символов');
        return 1;
    }

    $users->create($login, $password, $nickname, (bool) $this->option('admin'));

    $this->info("Пользователь «{$login}» создан");
})->purpose('Создать пользователя вместе с его «Сохранёнками»');

Artisan::command('deletions:prune', function () {
    $days = \App\Http\Controllers\My\SyncController::DELETIONS_KEEP_DAYS;
    $count = DB::table('deletions')
        ->where('deleted_at', '<', now()->subDays($days))
        ->delete();

    $this->info("Удалено записей журнала: {$count}");
})->purpose('Очистить старый журнал удалений');

Schedule::command('deletions:prune')->daily();

Artisan::command('images:prune', function (\App\Services\Images $images) {
    $this->info('Удалено картинок: ' . $images->pruneUnused());
})->purpose('Удалить картинки, на которые никто не ссылается');

Schedule::command('images:prune')->daily();

Artisan::command('covers:improve {--dry}', function (\App\Services\Images $images, \App\Services\CoverSearch $search, \App\Services\Library $library) {
    $tracks = \App\Models\Track::query()
        ->whereNotNull('source_type')
        ->where(fn ($q) => $q
            ->whereNull('cover_image_id')
            ->orWhereIn('cover_image_id', \App\Models\Image::query()
                ->whereRaw('least(width, height) < ?', [\App\Services\CoverSearch::GOOD_SIDE])
                ->select('id')))
        ->get();

    $this->info("Мелких или пустых обложек: {$tracks->count()}");
    if ($this->option('dry')) {
        return;
    }

    $better = 0;
    $owners = [];
    foreach ($tracks as $i => $track) {
        if ($i > 0) {
            usleep(4_000_000);
        }
        $data = $search->find($track->author ?? '', $track->name ?? '');
        if (! $data) {
            continue;
        }
        $old = $track->cover_image_id;
        $track->update(['cover_image_id' => $images->fromBinary($data)->id]);
        $images->pruneUnused([$old]);
        $owners = array_merge($owners, $library->ownersOf($track));
        $better++;
    }

    if ($owners) {
        $library->changed(array_values(array_unique($owners)));
    }
    $this->info("Нашли лучше: $better");
})->purpose('Обложки получше для треков из источников');
