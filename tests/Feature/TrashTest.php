<?php

use Filament\Actions\Testing\TestAction;
use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\Inbox;
use FilamentInbox\Pages\Trash;
use FilamentInbox\Tests\Fixtures\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->sender = User::factory()->create();
});

it('shows only trashed messages for current user', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $trashed = MessageRecipient::factory()->trashed()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->user->id,
    ]);

    $message2 = Message::factory()->create(['sender_id' => $this->sender->id]);
    $notTrashed = MessageRecipient::factory()->create([
        'message_id' => $message2->id,
        'recipient_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    livewire(Trash::class)
        ->assertCanSeeTableRecords([$trashed])
        ->assertCanNotSeeTableRecords([$notTrashed]);
});

it('can restore a message from trash', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->trashed()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    livewire(Trash::class)
        ->callAction(TestAction::make('restore')->table($mr));

    expect($mr->fresh()->deleted_at)->toBeNull();
});

it('can permanently delete a message', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->trashed()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    livewire(Trash::class)
        ->callAction(TestAction::make('permanentlyDelete')->table($mr));

    $this->assertDatabaseMissing('inbox_message_recipients', ['id' => $mr->id]);
});

it('can empty all trash', function () {
    $messages = Message::factory(3)->create(['sender_id' => $this->sender->id]);
    foreach ($messages as $message) {
        MessageRecipient::factory()->trashed()->create([
            'message_id' => $message->id,
            'recipient_id' => $this->user->id,
        ]);
    }

    $this->actingAs($this->user);

    livewire(Trash::class)
        ->callAction('emptyTrash');

    expect(
        MessageRecipient::where('recipient_id', $this->user->id)
            ->whereNotNull('deleted_at')
            ->count()
    )->toBe(0);
});

it('restored message appears in inbox again', function () {
    $message = Message::factory()->create(['sender_id' => $this->sender->id]);
    $mr = MessageRecipient::factory()->trashed()->create([
        'message_id' => $message->id,
        'recipient_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    livewire(Trash::class)
        ->callAction(TestAction::make('restore')->table($mr));

    livewire(Inbox::class)
        ->assertCanSeeTableRecords([$mr->fresh()]);
});
