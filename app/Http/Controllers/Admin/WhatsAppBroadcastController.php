<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmLead;
use App\Models\WaBroadcast;
use App\Models\WaBroadcastRecipient;
use App\Services\WhatsAppGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Paced broadcasts to existing WhatsApp chats.
 *
 * Nothing is sent in bulk. While a broadcast is running and its page is open,
 * the page asks sendNext() for one message at a time; sendNext refuses unless
 * every limit in config('whatsapp.broadcast') allows it, so a second tab or a
 * fast browser cannot speed anything up.
 */
class WhatsAppBroadcastController extends Controller
{
    public function __construct(protected WhatsAppGateway $gateway)
    {
    }

    public function index()
    {
        $broadcasts = WaBroadcast::withCount([
            'recipients',
            'recipients as sent_count'    => fn ($q) => $q->where('status', 'sent'),
            'recipients as pending_count' => fn ($q) => $q->where('status', 'pending'),
        ])->latest()->get();

        return view('admin.whatsapp.broadcasts.index', compact('broadcasts'));
    }

    public function create()
    {
        return view('admin.whatsapp.broadcasts.create', [
            'defaults' => [
                'name'     => 'Saumitra Vihar plots',
                'keywords' => 'saumitra, soumitra, somitra, सौमित्र, सोमित्र',
                'body_a'   => self::SAUMITRA_A,
                'body_b'   => self::SAUMITRA_B,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request) + $request->validate([
            'keywords' => ['required', 'string', 'max:500'],
        ]);

        $broadcast = WaBroadcast::create($data + ['status' => 'draft']);
        $count = $broadcast->build();

        return redirect()
            ->route('admin.whatsapp.broadcasts.show', $broadcast)
            ->with('success', "List built: {$count} chats. Check it, then press Start.");
    }

    public function show(WaBroadcast $broadcast)
    {
        $recipients = $broadcast->recipients()->with('chat.lead')->orderBy('position')->get();
        $replies = $broadcast->replies();

        $counts = [
            'total'   => $recipients->count(),
            'pending' => $recipients->where('status', 'pending')->count(),
            'sent'    => $recipients->where('status', 'sent')->count(),
            'failed'  => $recipients->where('status', 'failed')->count(),
            'skipped' => $recipients->where('status', 'skipped')->count(),
            'replied' => $replies->where('kind', '!=', 'none')->count(),
            'yes'     => $replies->where('kind', 'yes')->count(),
            'no'      => $replies->where('kind', 'no')->count(),
            'angry'   => $replies->where('kind', 'angry')->count(),
        ];

        $today = [
            'sent'  => WaBroadcast::sentSince(today()),
            'limit' => WaBroadcast::dailyLimit(),
        ];

        $byDay = $broadcast->recipients()
            ->where('status', 'sent')
            ->selectRaw('date(sent_at) as d, count(*) as n')
            ->groupBy('d')->orderBy('d')
            ->pluck('n', 'd');

        return view('admin.whatsapp.broadcasts.show', [
            'broadcast'  => $broadcast,
            'recipients' => $recipients,
            'replies'    => $replies,
            'counts'     => $counts,
            'today'      => $today,
            'byDay'      => $byDay,
            'inWindow'   => WaBroadcast::inWindow(),
            'nextWindow' => WaBroadcast::nextWindowStart(),
            'previewA'   => $broadcast->render('A'),
            'previewB'   => $broadcast->render('B'),
        ]);
    }

    /** Edit the two messages. Only while nothing is going out. */
    public function update(Request $request, WaBroadcast $broadcast)
    {
        if ($broadcast->status === 'running') {
            return back()->with('error', 'Pause the broadcast before editing the message.');
        }

        $broadcast->update($this->validated($request));

        return back()->with('success', 'Message saved.');
    }

    /** Skip or un-skip one number before it is sent. */
    public function toggle(WaBroadcast $broadcast, WaBroadcastRecipient $recipient)
    {
        abort_unless($recipient->wa_broadcast_id === $broadcast->id, 404);

        if (! in_array($recipient->status, ['pending', 'skipped'], true)) {
            return back()->with('error', 'That number has already been sent to.');
        }

        $recipient->status === 'pending'
            ? $recipient->update(['status' => 'skipped', 'skip_reason' => 'Skipped by admin'])
            : $recipient->update(['status' => 'pending', 'skip_reason' => null]);

        return back();
    }

    public function start(WaBroadcast $broadcast)
    {
        if ($broadcast->status === 'done') {
            return back()->with('error', 'This broadcast has finished.');
        }

        $broadcast->update([
            'status'               => 'running',
            'pause_reason'         => null,
            'consecutive_failures' => 0,
            'started_at'           => $broadcast->started_at ?? now(),
        ]);

        return back()->with('success', 'Started. Keep this page open — messages go out one at a time.');
    }

    public function pause(WaBroadcast $broadcast)
    {
        if ($broadcast->status === 'running') {
            $broadcast->update(['status' => 'paused', 'pause_reason' => 'Paused by admin']);
        }

        return back()->with('info', 'Paused. Nothing more will be sent until you press Start.');
    }

    /**
     * Send at most one message, if every limit allows it. Always answers with
     * what the page should do next and how long to wait.
     */
    public function sendNext(WaBroadcast $broadcast)
    {
        $cfg = config('whatsapp.broadcast');
        $broadcast->refresh();

        if ($broadcast->status !== 'running') {
            return $this->reply($broadcast, 'stopped', 0, $broadcast->pause_reason ?: 'Not running.');
        }

        if (! WaBroadcast::inWindow()) {
            $next = WaBroadcast::nextWindowStart();

            return $this->reply($broadcast, 'wait', min(600, now()->diffInSeconds($next)),
                'Outside sending hours. Next window: ' . $next->format('D H:i') . '.');
        }

        // Daily, hourly and gap limits count every broadcast: they protect the number.
        $limit = WaBroadcast::dailyLimit();
        if (WaBroadcast::sentSince(today()) >= $limit) {
            return $this->reply($broadcast, 'wait', 600, "Today's limit ({$limit}, all broadcasts) reached. Continues tomorrow.");
        }

        if (WaBroadcast::sentSince(now()->subHour()) >= $cfg['hourly_cap']) {
            return $this->reply($broadcast, 'wait', 300, "Hourly limit ({$cfg['hourly_cap']}) reached. Waiting.");
        }

        $angry = $broadcast->replies(today())->where('kind', 'angry')->count();
        if ($angry >= $cfg['max_angry_per_day']) {
            return $this->pauseFor($broadcast, "Auto-paused: {$angry} angry replies today. Read them before going on.");
        }

        $lastSent = WaBroadcastRecipient::where('status', 'sent')->max('sent_at');
        if ($lastSent && now()->diffInSeconds($lastSent) < $cfg['gap_min']) {
            return $this->reply($broadcast, 'wait', $cfg['gap_min'] - now()->diffInSeconds($lastSent) + 5, 'Another broadcast sent a moment ago. Waiting.');
        }

        if (! $this->gateway->isConnected()) {
            return $this->pauseFor($broadcast, 'Auto-paused: WhatsApp is not connected.');
        }

        // Claim the next slot atomically, so two open tabs cannot both send.
        $gap = random_int($cfg['gap_min'], $cfg['gap_max']);
        $claimed = WaBroadcast::whereKey($broadcast->id)
            ->where('status', 'running')
            ->where(fn ($q) => $q->whereNull('next_send_at')->orWhere('next_send_at', '<=', now()))
            ->update(['next_send_at' => now()->addSeconds($gap)]);

        if (! $claimed) {
            $wait = max(5, now()->diffInSeconds($broadcast->fresh()->next_send_at, false));

            return $this->reply($broadcast, 'wait', (int) $wait, 'Waiting between messages.');
        }

        $recipient = DB::transaction(function () use ($broadcast) {
            $r = $broadcast->recipients()->where('status', 'pending')
                ->orderBy('batch')->orderBy('position')->lockForUpdate()->first();
            $r?->update(['status' => 'sending']);

            return $r;
        });

        if (! $recipient) {
            $broadcast->update(['status' => 'done', 'next_send_at' => null]);

            return $this->reply($broadcast, 'done', 0, 'Everyone on the list has been sent to.');
        }

        $chat = $recipient->chat;

        if (! $chat) {
            $recipient->update(['status' => 'failed', 'error' => 'Chat no longer exists']);

            return $this->reply($broadcast, 'failed', 5, 'Chat no longer exists — skipped.');
        }

        $body = $broadcast->render($recipient->variant);

        try {
            $sent = $this->gateway->sendText($chat->phone, $body);
        } catch (RuntimeException $e) {
            $notOnWa = str_contains($e->getMessage(), 'not on WhatsApp');
            $unreachable = str_contains($e->getMessage(), 'not running');

            // The service being down is not this number's fault: keep it in the queue.
            $recipient->update($unreachable
                ? ['status' => 'pending']
                : ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);

            $failures = $notOnWa ? $broadcast->consecutive_failures : $broadcast->consecutive_failures + 1;
            $broadcast->update(['consecutive_failures' => $failures]);

            // Many numbers that are no longer on WhatsApp looks like a bought list to WhatsApp.
            $notOnWaCount = $broadcast->recipients()->where('status', 'failed')->where('error', 'like', '%not on WhatsApp%')->count();
            if ($notOnWa && $notOnWaCount >= 10) {
                return $this->pauseFor($broadcast, "Auto-paused: {$notOnWaCount} numbers are not on WhatsApp. Check the list before going on.");
            }

            if ($unreachable || $failures >= $cfg['max_consecutive_failures']) {
                return $this->pauseFor($broadcast, 'Auto-paused: ' . ($unreachable
                    ? 'the WhatsApp service is not reachable.'
                    : "{$failures} sends failed in a row. Last error: " . $e->getMessage()));
            }

            return $this->reply($broadcast, 'failed', $gap, $recipient->phone_display . ': ' . $e->getMessage());
        }

        // Saved exactly like a message sent from the inbox.
        $message = $chat->messages()->create([
            'wa_message_id' => $sent['wa_message_id'] ?? null,
            'direction'     => 'out',
            'type'          => 'text',
            'body'          => $body,
            'status'        => 'sent',
            'sent_at'       => now(),
        ]);

        $chat->forceFill([
            'last_preview'    => mb_substr($body, 0, 280),
            'last_message_at' => $message->sent_at,
        ])->save();

        if ($chat->crm_lead_id) {
            CrmLead::whereKey($chat->crm_lead_id)->update(['last_contact_at' => now()]);
        }

        $recipient->update([
            'status'        => 'sent',
            'body'          => $body,
            'wa_message_id' => $sent['wa_message_id'] ?? null,
            'sent_at'       => $message->sent_at,
            'error'         => null,
        ]);
        $broadcast->update(['consecutive_failures' => 0]);

        return $this->reply($broadcast, 'sent', $gap, 'Sent to ' . $recipient->phone_display . '.');
    }

    protected function pauseFor(WaBroadcast $broadcast, string $reason)
    {
        $broadcast->update(['status' => 'paused', 'pause_reason' => $reason]);

        return $this->reply($broadcast, 'stopped', 0, $reason);
    }

    protected function reply(WaBroadcast $broadcast, string $state, int $wait, string $message)
    {
        return response()->json([
            'state'   => $state,
            'wait'    => max(0, $wait),
            'message' => $message,
            'at'      => now()->format('H:i:s'),
            'sent_today' => WaBroadcast::sentSince(today()),
            'pending'    => $broadcast->recipients()->where('status', 'pending')->count(),
        ])->header('Cache-Control', 'no-store');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:191'],
            'body_a' => ['required', 'string', 'max:3000'],
            'body_b' => ['required', 'string', 'max:3000'],
        ]);

        return array_map(fn ($v) => str_replace("\r\n", "\n", $v), $data);
    }

    private const SAUMITRA_SIZES_AND_PRICE = <<<'TXT'
We have plots available in these sizes:
• 40.74 sq m (439 sq ft)
• 60.29 sq m (649 sq ft)
• 75 sq m (807 sq ft)
• 122.23 sq m (1,316 sq ft)
• 200 sq m (2,153 sq ft)
• 300 sq m (3,229 sq ft)

*Price (per sq ft, approx.):*
• 6 m road: ₹3,500 – ₹4,000
• 9 m / 12 m road: ₹4,000 – ₹4,500
• 18 m / 24 m road: ₹4,500 – ₹4,800

If you are interested, please reply *YES*.
If you do not wish to receive such messages, reply NO.

{regards},
DSD Properties
TXT;

    public const SAUMITRA_A = "{greeting},\n\nAs discussed earlier, are you still looking for a plot in *Saumitra Vihar*?\n\n" . self::SAUMITRA_SIZES_AND_PRICE;

    public const SAUMITRA_B = "{greeting},\n\nYou had enquired with us earlier, are you still looking for a plot in *Saumitra Vihar*?\n\n" . self::SAUMITRA_SIZES_AND_PRICE;
}
