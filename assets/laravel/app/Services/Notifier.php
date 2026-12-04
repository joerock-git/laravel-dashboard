<?php

namespace App\Services;

use App\Models\Notification;

class Notifier
{
    public static function send(int $userId, string $title, ?string $body = null, ?string $url = null, ?int $actorId = null): Notification
    {
        return Notification::create([
            'user_id' => $userId, 'actor_id' => $actorId, 'title' => $title, 'body' => $body, 'url' => $url,
        ]);
    }

    public static function unreadCount(?int $userId): int
    {
        return $userId ? Notification::where('user_id', $userId)->whereNull('read_at')->count() : 0;
    }

    public static function latest(?int $userId, int $limit = 8)
    {
        if ($userId === null) {
            return collect();
        }

        return Notification::where('user_id', $userId)->whereNull('read_at')
            ->with('actor:id,name')->latest('id')->limit($limit)->get()
            ->map(fn (Notification $n) => [
                'id'    => $n->id,
                'title' => $n->title,
                'body'  => $n->body,
                'read'  => $n->read_at !== null,
                'actor' => $n->actor?->name,
                'at'    => $n->created_at?->toIso8601String(),
            ]);
    }
}
