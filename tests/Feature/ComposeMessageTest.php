<?php

use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\Inbox;
use FilamentInbox\Tests\Fixtures\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->sender = User::factory()->create();
    $this->recipient = User::factory()->create();
});

it('can compose and send a message to one recipient', function () {
    $this->actingAs($this->sender);

    livewire(Inbox::class)
        ->callAction('compose', data: [
            'recipient_ids' => [$this->recipient->id],
            'subject' => 'Hello World',
            'body' => '<p>Test body</p>',
        ])
        ->assertNotified('Message sent successfully');

    $this->assertDatabaseHas('inbox_messages', [
        'sender_id' => $this->sender->id,
        'subject' => 'Hello World',
    ]);

    $this->assertDatabaseHas('inbox_message_recipients', [
        'recipient_id' => $this->recipient->id,
        'read_at' => null,
    ]);
});

it('can compose and send a message to multiple recipients', function () {
    $recipient2 = User::factory()->create();

    $this->actingAs($this->sender);

    livewire(Inbox::class)
        ->callAction('compose', data: [
            'recipient_ids' => [$this->recipient->id, $recipient2->id],
            'subject' => 'Multi recipient',
            'body' => '<p>Hello all</p>',
        ])
        ->assertNotified('Message sent successfully');

    $message = Message::where('subject', 'Multi recipient')->first();
    expect($message->messageRecipients)->toHaveCount(2);
});

it('requires subject when composing', function () {
    $this->actingAs($this->sender);

    livewire(Inbox::class)
        ->callAction('compose', data: [
            'recipient_ids' => [$this->recipient->id],
            'subject' => null,
            'body' => '<p>Body</p>',
        ])
        ->assertHasActionErrors(['subject' => 'required']);
});

it('requires recipients when composing', function () {
    $this->actingAs($this->sender);

    livewire(Inbox::class)
        ->callAction('compose', data: [
            'recipient_ids' => [],
            'subject' => 'Subject',
            'body' => '<p>Body</p>',
        ])
        ->assertHasActionErrors(['recipient_ids' => 'required']);
});

it('shows sent message in recipients inbox', function () {
    $this->actingAs($this->sender);

    livewire(Inbox::class)
        ->callAction('compose', data: [
            'recipient_ids' => [$this->recipient->id],
            'subject' => 'Inbox Check',
            'body' => '<p>Content</p>',
        ]);

    $this->actingAs($this->recipient);

    $mr = MessageRecipient::where('recipient_id', $this->recipient->id)->first();

    livewire(Inbox::class)
        ->assertCanSeeTableRecords([$mr]);
});
