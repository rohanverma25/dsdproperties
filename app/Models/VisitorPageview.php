<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One page viewed by a visitor inside a visit (path + query, no host). */
class VisitorPageview extends Model
{
    public $timestamps = false;

    protected $fillable = ['visitor_id', 'user_visit_id', 'path', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
