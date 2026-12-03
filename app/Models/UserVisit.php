<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per visit (first or returning) from an IP in user_locations.
 * A new visit starts when the IP comes back 4 hours or more after its last visit began.
 */
class UserVisit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_location_id', 'ip', 'country', 'city', 'page', 'visit_no', 'created_at',
    ];

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
