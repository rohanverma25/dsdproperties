<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One number on a broadcast list, and what happened when it was sent. */
class WaBroadcastRecipient extends Model
{
    protected $fillable = [
        'wa_broadcast_id', 'wa_chat_id', 'phone', 'name', 'variant', 'batch', 'position',
        'first_contact_at', 'status', 'skip_reason', 'error', 'body', 'wa_message_id', 'sent_at',
    ];

    protected $casts = [
        'first_contact_at' => 'datetime',
        'sent_at'          => 'datetime',
        'batch'            => 'integer',
        'position'         => 'integer',
    ];

    public function broadcast()
    {
        return $this->belongsTo(WaBroadcast::class, 'wa_broadcast_id');
    }

    public function chat()
    {
        return $this->belongsTo(WaChat::class, 'wa_chat_id');
    }

    /** "+91 98123 45678" */
    public function getPhoneDisplayAttribute(): string
    {
        $p = preg_replace('/\D+/', '', $this->phone);

        return strlen($p) === 12 && str_starts_with($p, '91')
            ? '+91 ' . substr($p, 2, 5) . ' ' . substr($p, 7)
            : '+' . $p;
    }
}
