<?php

use Filament\Actions\Testing\TestAction;
use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\SentMessages;
use FilamentInbox\Tests\Fixtures\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->recipient = User::factory()->create();
});

it('shows only messages sent by the current user', function () {
    $myMessage = Message::factory()->create(['sender_id' => $this->user->id]);
    MessageRecipient::factory()->create([
        'message_id' => $myMessage->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $otherMessage = Message::factory()->create(['sender_id' => $this->recipient->id]);
    MessageRecipient::factory()->create([
        'message_id' => $otherMessage->id,
        'recipient_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    livewire(SentMessages::class)
        ->assertCanSeeTableRecords([$myMessage])
        ->assertCanNotSeeTableRecords([$otherMessage]);
});

it('does not show messages deleted by sender', function () {
    $deletedMessage = Message::factory()->deletedBySender()->create(['sender_id' => $this->user->id]);
    MessageRecipient::factory()->create([
        'message_id' => $deletedMessage->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->user);

    livewire(SentMessages::class)
        ->assertCanNotSeeTableRecords([$deletedMessage]);
});

it('can delete a message from sent folder', function () {
    $message = Message::factory()->create(['sender_id' => $this->user->id]);
    MessageRecipient::factory()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->user);

    livewire(SentMessages::class)
        ->callAction(TestAction::make('delete')->table($message));

    expect($message->fresh()->sender_deleted_at)->not->toBeNull();
});
