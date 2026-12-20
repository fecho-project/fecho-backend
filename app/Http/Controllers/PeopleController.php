<?php

namespace App\Http\Controllers;

use App\Http\Controllers\My\SyncController;
use App\Http\Resources\My\Playlists\PlaylistResource;
use App\Models\Playlist;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;

class PeopleController
{
    public function index()
    {
        $me = auth()->id();
        $links = Subscription::with(['subscriber', 'target'])
            ->where('subscriber_id', $me)
            ->orWhere('target_id', $me)
            ->orderByDesc('created_at')
            ->get();

        $item = fn (Subscription $s, User $user) => ['id' => $s->id, 'user' => $this->person($user)];

        $publicCounts = Playlist::where('is_public', true)
            ->whereIn('created_by', $links->where('subscriber_id', $me)->whereNotNull('accepted_at')->pluck('target_id'))
            ->selectRaw('created_by, count(*) as n')->groupBy('created_by')->pluck('n', 'created_by');

        return response()->json(['data' => [
            'incoming'      => $links->filter(fn ($s) => $s->target_id === $me && ! $s->accepted_at)->map(fn ($s) => $item($s, $s->subscriber))->values(),
            'outgoing'      => $links->filter(fn ($s) => $s->subscriber_id === $me && ! $s->accepted_at)->map(fn ($s) => $item($s, $s->target))->values(),
            'subscriptions' => $links->filter(fn ($s) => $s->subscriber_id === $me && $s->accepted_at)
                ->map(fn ($s) => [...$item($s, $s->target), 'playlists' => (int) ($publicCounts[$s->target_id] ?? 0)])->values(),
            'subscribers'   => $links->filter(fn ($s) => $s->target_id === $me && $s->accepted_at)->map(fn ($s) => $item($s, $s->subscriber))->values(),
        ]]);
    }

    public function search(Request $request)
    {
        $nickname = trim((string) $request->validate(['nickname' => ['required', 'string', 'max:30']])['nickname']);
        $user = User::where('nickname', $nickname)->first();

        if (! $user) {
            return response()->json(['message' => 'Никого не нашлось'], 404);
        }
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Это вы'], 422);
        }

        $link = Subscription::where('subscriber_id', auth()->id())->where('target_id', $user->id)->first();

        return response()->json(['data' => [
            'user' => $this->person($user),
            'link' => $link ? ['id' => $link->id, 'accepted' => (bool) $link->accepted_at] : null,
        ]]);
    }

    public function subscribe(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Нельзя подписаться на себя'], 422);
        }

        $link = Subscription::firstOrCreate(
            ['subscriber_id' => auth()->id(), 'target_id' => $user->id],
        );

        return response()->json(['data' => ['id' => $link->id, 'accepted' => (bool) $link->accepted_at]]);
    }

    public function accept(Subscription $subscription)
    {
        abort_unless($subscription->target_id === auth()->id(), 404, 'Заявка не найдена');

        if (! $subscription->accepted_at) {
            $subscription->update(['accepted_at' => now()]);
        }

        return response()->json(null);
    }

    public function destroy(Subscription $subscription)
    {
        $me = auth()->id();
        abort_unless($subscription->subscriber_id === $me || $subscription->target_id === $me, 404, 'Подписка не найдена');

        $subscription->delete();

        return response()->json(null);
    }

    public function playlists(User $user)
    {
        abort_unless(Subscription::follows(auth()->id(), $user->id), 404, 'Вы не подписаны на этого человека');

        $playlists = $user->playlists()
            ->where('is_public', true)
            ->withTracksCount()
            ->latest('created_at')
            ->get();

        return PlaylistResource::collection($playlists);
    }

    public function playlistTracks(User $user, Playlist $playlist, SyncController $sync)
    {
        abort_unless($playlist->created_by === $user->id && $playlist->isVisibleTo(auth()->id()), 404, 'Плейлист не найден');

        return response()->json(['data' => $sync->tracks($user->id, null, $playlist->id, withTags: false)]);
    }

    private function person(User $user): array
    {
        return [
            'id'        => $user->id,
            'nickname'  => $user->nickname,
            'avatar_id' => $user->avatar_image_id,
            'status'    => $user->status,
        ];
    }
}
