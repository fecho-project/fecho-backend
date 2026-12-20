<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->text('note')->nullable();
        });

        DB::transaction(function () {
            $fixed = DB::table('files')
                ->where('format', 'mp4')
                ->pluck('id')
                ->all();
            DB::table('files')->whereIn('id', $fixed)->update(['format' => 'm4a']);

            $slow = DB::table('files as f')
                ->join('tracks as t', 't.audio_file_id', '=', 'f.id')
                ->where(fn ($q) => $q->whereNull('f.bitrate')->orWhere('f.bitrate', '<', 16))
                ->where('t.duration', '>', 0)
                ->where('f.size', '>', 0)
                ->get(['f.id', 'f.size', 't.duration']);
            foreach ($slow as $f) {
                DB::table('files')->where('id', $f->id)
                    ->update(['bitrate' => min((int) round($f->size * 8 / $f->duration / 1000), 65535)]);
            }

            $files = array_values(array_unique([...$fixed, ...$slow->pluck('id')->all()]));
            if ($files) {
                DB::table('tracks')->whereIn('audio_file_id', $files)->update(['updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('playlist_tracks', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
