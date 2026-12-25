<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes WhatsApp photos, PDFs and videos older than config('whatsapp.media.keep_days') from the server.
 *
 * Works from the age of the file itself and never edits wa_messages, so the text and the file's name stay in the
 * thread; WaMessage::has_media turns false at the same age, so the inbox shows a label instead of a dead link.
 */
class OldWhatsAppMedia
{
    /**
     * Runs after the response, at most once a day. Called whenever a new file is saved: the server has no cron,
     * and the folder only grows when a file comes in.
     */
    public static function purgeDaily(): void
    {
        if (! Cache::add('wa-media-purged', 1, now()->addDay())) {
            return;
        }

        app()->terminating(function () {
            try {
                self::purge();
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /** @return array{deleted:int, bytes:int, kept:int} */
    public static function purge(): array
    {
        $result = ['deleted' => 0, 'bytes' => 0, 'kept' => 0];
        $days   = (int) config('whatsapp.media.keep_days');

        // 0 (or a bad value) means keep everything.
        if ($days < 1) {
            return $result;
        }

        $disk   = Storage::disk(config('whatsapp.media.disk'));
        $cutoff = now()->subDays($days)->getTimestamp();

        foreach ($disk->allFiles('whatsapp') as $path) {
            if ($disk->lastModified($path) >= $cutoff) {
                $result['kept']++;
                continue;
            }

            $size = $disk->size($path);

            if ($disk->delete($path)) {
                $result['deleted']++;
                $result['bytes'] += $size;
            }
        }

        // Empty chat folders count towards the file quota too. rmdir refuses a folder that still has files.
        foreach ($disk->directories('whatsapp') as $dir) {
            @rmdir($disk->path($dir));
        }

        return $result;
    }
}
