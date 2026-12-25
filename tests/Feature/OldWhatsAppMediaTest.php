<?php

namespace Tests\Feature;

use App\Models\WaMessage;
use App\Support\OldWhatsAppMedia;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OldWhatsAppMediaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.media.disk' => 'wa-test', 'whatsapp.media.keep_days' => 30]);
        Storage::fake('wa-test');
    }

    private function file(string $path, int $daysOld): void
    {
        $disk = Storage::disk('wa-test');
        $disk->put($path, 'data');
        touch($disk->path($path), now()->subDays($daysOld)->getTimestamp());
    }

    public function test_only_whatsapp_files_past_the_limit_are_deleted(): void
    {
        $this->file('whatsapp/1/old.jpg', 31);
        $this->file('whatsapp/2/old.pdf', 60);
        $this->file('whatsapp/2/new.pdf', 29);
        $this->file('wa-avatars/1.img', 90);
        $this->file('private/reports/r.pdf', 90);

        $result = OldWhatsAppMedia::purge();

        $this->assertSame(2, $result['deleted']);
        $this->assertSame(1, $result['kept']);
        $disk = Storage::disk('wa-test');
        $disk->assertMissing(['whatsapp/1/old.jpg', 'whatsapp/2/old.pdf']);
        $disk->assertExists(['whatsapp/2/new.pdf', 'wa-avatars/1.img', 'private/reports/r.pdf']);
        $this->assertDirectoryDoesNotExist($disk->path('whatsapp/1'));
    }

    public function test_zero_days_keeps_everything(): void
    {
        config(['whatsapp.media.keep_days' => 0]);
        $this->file('whatsapp/1/old.jpg', 400);

        $this->assertSame(0, OldWhatsAppMedia::purge()['deleted']);
        Storage::disk('wa-test')->assertExists('whatsapp/1/old.jpg');
    }

    public function test_an_expired_message_shows_a_label_not_a_dead_link(): void
    {
        $make = function (int $days, ?string $body) {
            $m = new WaMessage(['type' => 'image', 'direction' => 'in', 'body' => $body, 'sent_at' => now()->subDays($days),
                'media_path' => 'whatsapp/1/a.jpg', 'media_mime' => 'image/jpeg', 'media_name' => 'a.jpg']);
            $m->id = 5;
            $m->created_at = now()->subDays($days);

            return view('admin.whatsapp.partials.bubble', ['m' => $m])->render();
        };

        $old = $make(31, 'Plot ka naksha');
        $this->assertStringNotContainsString('<img', $old);
        $this->assertStringContainsString('File removed after 30 days', $old);
        $this->assertStringContainsString('Plot ka naksha', $old);

        $new = $make(5, null);
        $this->assertStringContainsString('<img', $new);
        $this->assertStringNotContainsString('File removed', $new);
    }
}
