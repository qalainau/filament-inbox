<?php

use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\ViewMessage;
use FilamentInbox\Tests\Fixtures\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->sender = User::factory()->create();
    $this->recipient = User::factory()->create();

    $this->message = Message::factory()->create([
        'sender_id' => $this->sender->id,
        'subject' => 'Original Subject',
    ]);
    $this->messageRecipient = MessageRecipient::factory()->create([
        'message_id' => $this->message->id,
        'recipient_id' => $this->recipient->id,
    ]);
});

it('can view a received message', function () {
    $this->actingAs($this->recipient)
        ->get(ViewMessage::getUrl(['record' => $this->messageRecipient->id]))
        ->assertSuccessful();
});

it('cannot view a message addressed to another user', function () {
    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)
        ->get(ViewMessage::getUrl(['record' => $this->messageRecipient->id]))
        ->assertForbidden();
});

it('marks message as read when viewing', function () {
    expect($this->messageRecipient->read_at)->toBeNull();

    $this->actingAs($this->recipient)
        ->get(ViewMessage::getUrl(['record' => $this->messageRecipient->id]));

    expect($this->messageRecipient->fresh()->read_at)->not->toBeNull();
});

it('can reply to a message', function () {
    $this->actingAs($this->recipient);

    livewire(ViewMessage::class, ['record' => $this->messageRecipient->id])
        ->callAction('reply', data: [
            'body' => '<p>This is my reply</p>',
        ])
        ->assertNotified('Reply sent');

    $reply = Message::where('parent_id', $this->message->id)->first();

    expect($reply)->not->toBeNull()
        ->and($reply->sender_id)->toBe($this->recipient->id)
        ->and($reply->thread_id)->toBe($this->message->id)
        ->and($reply->subject)->toBe('Re: Original Subject');

    $replyRecipient = MessageRecipient::where('message_id', $reply->id)->first();
    expect($replyRecipient->recipient_id)->toBe($this->sender->id);
});

it('does not duplicate Re: prefix on reply to reply', function () {
    $reply1 = Message::factory()->reply($this->message)->create([
        'sender_id' => $this->recipient->id,
    ]);
    $reply1Recipient = MessageRecipient::factory()->create([
        'message_id' => $reply1->id,
        'recipient_id' => $this->sender->id,
    ]);

    $this->actingAs($this->sender);

    livewire(ViewMessage::class, ['record' => $reply1Recipient->id])
        ->callAction('reply', data: [
            'body' => '<p>Reply to reply</p>',
        ]);

    $reply2 = Message::where('parent_id', $reply1->id)->first();
    expect($reply2->subject)->toBe('Re: Original Subject');
});

it('displays thread messages in chronological order', function () {
    $reply = Message::factory()->reply($this->message)->create([
        'sender_id' => $this->recipient->id,
    ]);
    MessageRecipient::factory()->create([
        'message_id' => $reply->id,
        'recipient_id' => $this->sender->id,
    ]);

    $this->actingAs($this->recipient);

    $component = livewire(ViewMessage::class, ['record' => $this->messageRecipient->id]);

    expect($component->threadMessages)->toHaveCount(2)
        ->and($component->threadMessages->first()->id)->toBe($this->message->id)
        ->and($component->threadMessages->last()->id)->toBe($reply->id);
});
