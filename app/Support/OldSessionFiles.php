<?php

namespace App\Support;

/**
 * Removes leftover file sessions. Sessions live in the database (config/session.php), so nothing reads these
 * files any more, and one file per visitor once filled the Hostinger file quota and stopped deploys.
 */
class OldSessionFiles
{
    /**
     * Deletes in one pass, stopping after $seconds so a web request never times out. Only touches regular
     * files named like a Laravel session id (40 letters/digits); .gitignore and anything else stay.
     *
     * @return array{deleted:int, bytes:int, kept:int, finished:bool}
     */
    public static function purge(string $dir, int $seconds = 20): array
    {
        $result = ['deleted' => 0, 'bytes' => 0, 'kept' => 0, 'finished' => true];

        if (config('session.driver') === 'file' || ! is_dir($dir) || ! ($handle = opendir($dir))) {
            return $result;
        }

        $stopAt = microtime(true) + $seconds;

        while (($name = readdir($handle)) !== false) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            if (microtime(true) > $stopAt) {
                $result['finished'] = false;
                break;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $name;

            if (! preg_match('/^[A-Za-z0-9]{40}$/', $name) || is_link($path) || ! is_file($path)) {
                $result['kept']++;
                continue;
            }

            $size = (int) @filesize($path);

            if (@unlink($path)) {
                $result['deleted']++;
                $result['bytes'] += $size;
            } else {
                $result['kept']++;
            }
        }

        closedir($handle);

        return $result;
    }
}
