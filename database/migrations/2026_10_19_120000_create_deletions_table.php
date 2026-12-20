<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $logged = [
        'playlists'       => ['playlist', 'created_by'],
        'folders'         => ['folder', 'created_by'],
        'tags'            => ['tag', 'created_by'],
        'playlist_tracks' => ['playlist_track', 'playlist_id'],
    ];

    public function up(): void
    {
        Schema::create('deletions', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 20);
            $table->string('entity_id', 26);
            $table->string('owner_id', 26);
            $table->timestamp('deleted_at')->useCurrent();

            $table->index(['owner_id', 'deleted_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION log_deletion() RETURNS trigger AS $$
            BEGIN
                INSERT INTO deletions (entity, entity_id, owner_id, deleted_at)
                VALUES (TG_ARGV[0], OLD.id, to_jsonb(OLD) ->> TG_ARGV[1], now());
                RETURN OLD;
            END
            $$ LANGUAGE plpgsql;
        SQL);

        foreach ($this->logged as $table => [$entity, $owner]) {
            DB::unprepared("
                CREATE TRIGGER {$table}_log_deletion
                AFTER DELETE ON {$table}
                FOR EACH ROW EXECUTE FUNCTION log_deletion('{$entity}', '{$owner}');
            ");
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->logged) as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_log_deletion ON {$table};");
        }

        DB::unprepared('DROP FUNCTION IF EXISTS log_deletion();');
        Schema::dropIfExists('deletions');
    }
};
