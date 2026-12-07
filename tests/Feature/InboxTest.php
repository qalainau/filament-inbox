<?php

use Filament\Actions\Testing\TestAction;
use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\Inbox;
use FilamentInbox\Tests\Fixtures\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->sender = User::factory()->create();
    $this->recipient = User::factory()->create();
});

it('allows authenticated users to access inbox page', function () {
    $this->actingAs($this->recipient)
        ->get(Inbox::getUrl())
        ->assertSuccessful();
});

it('redirects unauthenticated users to login', function () {
    $this->get(Inbox::getUrl())
        ->assertRedirect();
});

it('shows only messages for the current user', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $otherUser = User::factory()->create();
    $otherMessage = Message::factory()->create(['sender_id' => $this->sender->id]);
    $otherMr = MessageRecipient::factory()->create([
        'message_id' => $otherMessage->id,
        'recipient_id' => $otherUser->id,
    ]);

    $this->actingAs($this->recipient);

    livewire(Inbox::class)
        ->assertCanSeeTableRecords([$mr])
        ->assertCanNotSeeTableRecords([$otherMr]);
});

it('does not show deleted messages', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->trashed()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->recipient);

    livewire(Inbox::class)
        ->assertCanNotSeeTableRecords([$mr]);
});

it('can mark a message as read', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->recipient);

    livewire(Inbox::class)
        ->callAction(TestAction::make('markAsRead')->table($mr));

    expect($mr->fresh()->read_at)->not->toBeNull();
});

it('can move a message to trash', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->recipient);

    livewire(Inbox::class)
        ->callAction(TestAction::make('moveToTrash')->table($mr));

    expect($mr->fresh()->deleted_at)->not->toBeNull();
});

it('shows unread count in navigation badge', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    MessageRecipient::factory()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->recipient);

    expect(Inbox::getNavigationBadge())->toBe('1');
});

it('has unread and starred filters', function () {
    $this->actingAs($this->recipient);

    livewire(Inbox::class)
        ->assertTableFilterExists('is_unread')
        ->assertTableFilterExists('is_starred');
});
