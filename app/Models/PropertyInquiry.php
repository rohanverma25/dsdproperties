<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyInquiry extends Model
{
    protected $table = 'property_inquiries';

    protected $fillable = ['listing_id', 'name', 'phone', 'email', 'message', 'ip_address'];

    public function listing()
    {
        return $this->belongsTo(PropertyListing::class, 'listing_id');
    }

    public function visitor()
    {
        return $this->belongsTo(Visitor::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $row) {
            if ($row->visitor_id === null) {
                try {
                    $row->visitor_id = Visitor::currentId();
                } catch (\Throwable $e) {
                    report($e); // never lose an inquiry over tracking
                }
            }
        });
    }
}
