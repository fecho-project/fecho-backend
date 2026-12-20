<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE playlist_tracks AS pt
            SET cover_image_id = src.cover_image_id, updated_at = now()
            FROM playlists AS p,
                 (SELECT DISTINCT ON (p2.created_by, r.track_id) p2.created_by, r.track_id, r.cover_image_id
                  FROM playlist_tracks AS r
                  JOIN playlists AS p2 ON p2.id = r.playlist_id
                  WHERE r.cover_image_id IS NOT NULL
                  ORDER BY p2.created_by, r.track_id, r.updated_at DESC) AS src
            WHERE p.id = pt.playlist_id
              AND p.created_by = src.created_by
              AND pt.track_id = src.track_id
              AND pt.cover_image_id IS NULL
              AND NOT pt.cover_hidden
            SQL);
    }

    public function down(): void
    {
    }
};
