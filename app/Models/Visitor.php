<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One browser, identified by a random id in the long-lived dsd_vid cookie
 * (see LogUserLocation). visit_count goes up each time it comes back 4 h+
 * after its last visit began, whatever IP it comes from.
 */
class Visitor extends Model
{
    public const COOKIE = 'dsd_vid';

    protected $fillable = [
        'vid', 'visit_count', 'first_seen_at', 'last_visit_at', 'first_page',
        'last_ip', 'ua_hash', 'country', 'city', 'device',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_visit_at' => 'datetime',
    ];

    public function visits()
    {
        return $this->hasMany(UserVisit::class)->orderBy('created_at');
    }

    public function pageviews()
    {
        return $this->hasMany(VisitorPageview::class)->orderBy('created_at');
    }

    /** visitors.id of the browser making the current request, or null. */
    public static function currentId(): ?int
    {
        $request = request();
        if (!$request) {
            return null;
        }

        $vid = $request->cookie(self::COOKIE);
        if (!is_string($vid) || !preg_match('/^[a-f0-9]{32}$/', $vid)) {
            return null;
        }

        $id = static::where('vid', $vid)->value('id');

        return $id ? (int) $id : null;
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
