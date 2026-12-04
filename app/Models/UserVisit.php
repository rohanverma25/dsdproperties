<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One visit by a browser (visitors row): a new visit starts when it comes back
 * 4 hours or more after its previous visit began. Stores the landing page,
 * the referrer and the IP's location at that time.
 *
 * Six rows from 4 Dec 2026 05:00–07:00 IST predate visitor_id (IP-based trial)
 * and were removed when cookie tracking went live.
 */
class UserVisit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'visitor_id', 'user_location_id', 'ip', 'country', 'city', 'page', 'referrer', 'visit_no', 'created_at',
        'source', 'medium', 'campaign', 'content', 'term', 'tagged',
    ];

    protected $casts = ['created_at' => 'datetime', 'tagged' => 'boolean'];

    /** "google / organic", "newsletter / email · 2026-w48" … */
    public function sourceLabel(): string
    {
        if ($this->source === null) {
            return '';
        }

        return $this->source . ' / ' . $this->medium . ($this->campaign ? ' · ' . $this->campaign : '');
    }

    public function pageviews()
    {
        return $this->hasMany(VisitorPageview::class)->orderBy('created_at');
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
