<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A paced WhatsApp broadcast to existing chats.
 *
 * The list is frozen when the broadcast is created (see build()). Sending is
 * driven by the admin page one message at a time; every limit (sending hours,
 * daily ramp, hourly cap, gap between messages, auto-pause rules) is checked
 * on the server in WhatsAppBroadcastController::sendNext.
 */
class WaBroadcast extends Model
{
    protected $fillable = [
        'name', 'keywords', 'body_a', 'body_b', 'status', 'pause_reason',
        'consecutive_failures', 'next_send_at', 'started_at',
    ];

    protected $casts = [
        'next_send_at'         => 'datetime',
        'started_at'           => 'datetime',
        'consecutive_failures' => 'integer',
    ];

    /** Someone said they do not want this — never message them in a broadcast. */
    public const NOT_INTERESTED = '/\b(not interested|no need|don\'?t (call|message|msg)|do not (call|message)|stop (calling|messaging)|unsubscribe|mat bhej|band karo|nahi chahiye|interested nahi)\b|नहीं चाहिए|मत भेज/iu';

    /** A reply that suggests the person may block or report the number. */
    public const ANGRY = '/\b(who (is|r|are) (this|you|u)|kaun|kon ho|spam|block|report|don\'?t (message|msg|disturb)|do not (message|disturb)|stop (messaging|sending)|mat bhej|pareshan|disturb)\b|कौन|ब्लॉक|मत भेज/iu';

    public const YES = '/^\s*(yes|yess+|yeah|yup|y|ha+n?|haa+|ji|ji haan|interested|ok interested|yes sir|yes interested)\b/iu';

    public const NO = '/^\s*(no|nope|nahi|nahin|nhi|na|not interested|no thanks|no sir)\b/iu';

    public function recipients()
    {
        return $this->hasMany(WaBroadcastRecipient::class);
    }

    public function getKeywordListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->keywords))));
    }

    /**
     * Freeze the recipient list: every phone chat where the customer mentioned
     * one of the keywords, minus the people a broadcast should not reach.
     * Skipped rows are kept (with the reason) so the admin can see and undo them.
     */
    public function build(): int
    {
        $keywords = $this->keyword_list;
        $cfg = config('whatsapp.broadcast');

        $chatIds = WaMessage::query()
            ->where('direction', 'in')
            ->where(function ($q) use ($keywords) {
                foreach ($keywords as $k) {
                    $q->orWhere('body', 'like', '%' . $k . '%');
                }
            })
            ->get(['wa_chat_id', 'body'])
            // Only what the customer wrote or the button they pressed counts —
            // not the "Page: …" URL, which names whatever page they were on.
            ->filter(function ($m) use ($keywords) {
                $text = preg_replace('/^\s*Page:.*$/mu', '', (string) $m->body);
                foreach ($keywords as $k) {
                    if (mb_stripos($text, $k) !== false) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('wa_chat_id')
            ->unique();

        $ownNumbers = array_filter([
            config('contact.wa'),
            '919554102933', // sales-domain number, also ours
        ]);

        $activeSince = now()->subDays($cfg['skip_active_days']);
        $rows = [];

        foreach (WaChat::with('lead')->whereIn('id', $chatIds)->get() as $chat) {
            $messages = $chat->messages()->where('type', '!=', 'note')->get(['direction', 'type', 'body', 'sent_at', 'created_at']);
            $inbound  = $messages->where('direction', 'in');
            $firstIn  = $inbound->min(fn ($m) => $m->sent_at ?? $m->created_at);
            $lastAny  = $messages->max(fn ($m) => $m->sent_at ?? $m->created_at);
            $weReplied = $messages->contains(fn ($m) => $m->direction === 'out' && $m->type !== 'call');
            $phone = preg_replace('/\D+/', '', (string) $chat->phone);

            $skip = match (true) {
                ! str_ends_with((string) $chat->jid, '@s.whatsapp.net')      => 'Not a phone-number chat',
                strlen($phone) !== 12 || ! str_starts_with($phone, '91')    => 'Not an Indian mobile number',
                in_array($phone, $ownNumbers, true)                         => 'Our own number',
                stripos((string) $chat->name, 'DSD') !== false              => 'Team number (name has DSD)',
                in_array($chat->lead?->stage, ['won', 'lost'], true)        => 'CRM lead is ' . $chat->lead->stage,
                $inbound->contains(fn ($m) => preg_match(self::NOT_INTERESTED, (string) $m->body) === 1)
                                                                            => 'Said not interested',
                $lastAny && Carbon::parse($lastAny)->gte($activeSince)      => 'Talked in the last ' . $cfg['skip_active_days'] . ' days',
                default                                                     => null,
            };

            $first = $firstIn ? Carbon::parse($firstIn) : null;
            // "Recent" = this month or last month.
            $recent = $first && $first->gte(now()->subMonthNoOverflow()->startOfMonth());

            // 1: this month + talked, 2: last month + talked, 3: recent, never replied, 4: the rest.
            $batch = $weReplied
                ? ($first && $first->gte(now()->startOfMonth()) ? 1 : ($recent ? 2 : 4))
                : ($recent ? 3 : 4);

            $rows[] = [
                'wa_broadcast_id'  => $this->id,
                'wa_chat_id'       => $chat->id,
                'phone'            => $phone,
                'name'             => $chat->name,
                'variant'          => $weReplied ? 'A' : 'B',
                'batch'            => $batch,
                'first_contact_at' => $first,
                'status'           => $skip ? 'skipped' : 'pending',
                'skip_reason'      => $skip,
                'created_at'       => now(),
                'updated_at'       => now(),
            ];
        }

        // Within a batch, the most recent enquiries go first.
        usort($rows, fn ($a, $b) => [$a['batch'], -($a['first_contact_at']?->timestamp ?? 0)]
                                <=> [$b['batch'], -($b['first_contact_at']?->timestamp ?? 0)]);

        foreach ($rows as $i => &$r) {
            $r['position'] = $i + 1;
        }
        unset($r);

        DB::transaction(function () use ($rows) {
            $this->recipients()->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                WaBroadcastRecipient::insert($chunk);
            }
        });

        return count($rows);
    }

    /** The text for one recipient, with a random greeting and sign-off. */
    public function render(string $variant): string
    {
        $cfg = config('whatsapp.broadcast');
        $body = $variant === 'B' ? $this->body_b : $this->body_a;

        return trim(strtr(str_replace("\r\n", "\n", $body), [
            '{greeting}' => $cfg['greetings'][array_rand($cfg['greetings'])],
            '{regards}'  => $cfg['regards'][array_rand($cfg['regards'])],
        ]));
    }

    /**
     * How many may go out today, across ALL broadcasts — the limit protects
     * the one WhatsApp number, not a list. The ramp step is the number of
     * earlier days anything was broadcast.
     */
    public static function dailyLimit(): int
    {
        $ramp = config('whatsapp.broadcast.daily_ramp');

        $earlierDays = WaBroadcastRecipient::query()
            ->where('status', 'sent')
            ->where('sent_at', '<', today())
            ->selectRaw('count(distinct date(sent_at)) as d')
            ->value('d');

        return $ramp[min((int) $earlierDays, count($ramp) - 1)];
    }

    /** Broadcast messages sent since a moment, across all broadcasts. */
    public static function sentSince($since): int
    {
        return WaBroadcastRecipient::where('status', 'sent')->where('sent_at', '>=', $since)->count();
    }

    /** True inside one of the configured sending windows (app timezone, IST). */
    public static function inWindow(?Carbon $at = null): bool
    {
        $windows = config('whatsapp.broadcast.windows');
        if (empty($windows)) {
            return true;
        }

        $at ??= now();
        $hm = $at->format('H:i');

        foreach ($windows as [$from, $to]) {
            if ($hm >= $from && $hm < $to) {
                return true;
            }
        }

        return false;
    }

    /** Next window opening, for the "waiting until" line on the page. */
    public static function nextWindowStart(): Carbon
    {
        $now = now();

        foreach ([0, 1] as $day) {
            foreach (config('whatsapp.broadcast.windows') as [$from]) {
                $start = $now->copy()->addDays($day)->setTimeFromTimeString($from);
                if ($start->gt($now)) {
                    return $start;
                }
            }
        }

        return $now->copy()->addDay();
    }

    /**
     * What happened after each sent message: the customer's first reply and
     * whether it was a yes, a no or an angry one. Keyed by recipient id.
     *
     * @return Collection<int, array{reply:?string, at:?string, kind:string}>
     */
    public function replies(?Carbon $sentSince = null): Collection
    {
        $sent = $this->recipients()
            ->where('status', 'sent')
            ->when($sentSince, fn ($q) => $q->where('sent_at', '>=', $sentSince))
            ->get(['id', 'wa_chat_id', 'sent_at']);

        if ($sent->isEmpty()) {
            return collect();
        }

        $inbound = WaMessage::query()
            ->whereIn('wa_chat_id', $sent->pluck('wa_chat_id'))
            ->where('direction', 'in')
            ->where('sent_at', '>=', $sent->min('sent_at'))
            ->orderBy('sent_at')
            ->get(['wa_chat_id', 'type', 'body', 'sent_at'])
            ->groupBy('wa_chat_id');

        return $sent->mapWithKeys(function ($r) use ($inbound) {
            $reply = ($inbound[$r->wa_chat_id] ?? collect())->first(fn ($m) => $m->sent_at && $m->sent_at->gte($r->sent_at));

            if (! $reply) {
                return [$r->id => ['reply' => null, 'at' => null, 'kind' => 'none']];
            }

            $text = (string) $reply->body;
            $kind = match (true) {
                preg_match(self::ANGRY, $text) === 1 => 'angry',
                preg_match(self::NO, $text) === 1    => 'no',
                preg_match(self::YES, $text) === 1   => 'yes',
                default                              => 'other',
            };

            return [$r->id => [
                'reply' => $text !== '' ? mb_substr($text, 0, 200) : '[' . $reply->type . ']',
                'at'    => $reply->sent_at->format('d M, H:i'),
                'kind'  => $kind,
            ]];
        });
    }
}
