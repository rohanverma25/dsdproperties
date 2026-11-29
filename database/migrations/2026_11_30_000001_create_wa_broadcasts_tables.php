<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paced WhatsApp broadcasts (/admin/whatsapp/broadcasts).
 *
 * One broadcast = one message (two variants) sent slowly to a fixed list of
 * existing chats, so the business number is not flagged for bulk messaging.
 * New tables only — nothing existing is altered.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('wa_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('keywords', 500)->nullable();
            $table->text('body_a');                 // chats we have replied to before
            $table->text('body_b');                 // chats we never replied to
            $table->string('status', 20)->default('draft'); // draft|running|paused|done
            $table->string('pause_reason', 500)->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamp('next_send_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wa_broadcast_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wa_broadcast_id')->index();
            $table->unsignedBigInteger('wa_chat_id')->index();
            $table->string('phone', 32);
            $table->string('name', 191)->nullable();
            $table->char('variant', 1);             // A|B
            $table->unsignedTinyInteger('batch');   // 1..4, sent in this order
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('first_contact_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending|sending|sent|failed|skipped
            $table->string('skip_reason', 191)->nullable();
            $table->string('error', 500)->nullable();
            $table->text('body')->nullable();       // exactly what was sent
            $table->string('wa_message_id', 191)->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['wa_broadcast_id', 'wa_chat_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('wa_broadcast_recipients');
        Schema::dropIfExists('wa_broadcasts');
    }
};
