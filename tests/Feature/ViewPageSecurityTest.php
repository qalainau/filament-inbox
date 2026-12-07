<?php

use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\ViewMessage;
use FilamentInbox\Pages\ViewSentMessage;
use FilamentInbox\Tests\Fixtures\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->alice = User::factory()->create();
    $this->bob = User::factory()->create();
    $this->carol = User::factory()->create();

    $this->root = Message::factory()->create([
        'sender_id' => $this->alice->id,
        'subject' => 'Project',
        'body' => 'Root body',
    ]);
    $this->bobRecipient = MessageRecipient::factory()->create([
        'message_id' => $this->root->id,
        'recipient_id' => $this->bob->id,
    ]);
    $this->carolRecipient = MessageRecipient::factory()->create([
        'message_id' => $this->root->id,
        'recipient_id' => $this->carol->id,
    ]);

    $this->bobReply = Message::factory()->reply($this->root)->create([
        'sender_id' => $this->bob->id,
        'body' => 'Secret reply from Bob',
    ]);
    MessageRecipient::factory()->create([
        'message_id' => $this->bobReply->id,
        'recipient_id' => $this->alice->id,
    ]);
});

it('locks the recipient record id so it cannot be tampered with', function () {
    $this->actingAs($this->bob);

    livewire(ViewMessage::class, ['record' => $this->bobRecipient->id])
        ->set('recipientRecordId', $this->carolRecipient->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not trash another users record via a tampered property', function () {
    $this->actingAs($this->bob);

    try {
        livewire(ViewMessage::class, ['record' => $this->bobRecipient->id])
            ->set('recipientRecordId', $this->carolRecipient->id)
            ->callAction('trash');
    } catch (CannotUpdateLockedPropertyException) {
    }

    expect($this->carolRecipient->fresh()->deleted_at)->toBeNull();
});

it('locks the sent message id', function () {
    $this->actingAs($this->alice);

    livewire(ViewSentMessage::class, ['record' => $this->root->id])
        ->set('messageId', $this->bobReply->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not show a reply to a recipient who was not part of it', function () {
    $this->actingAs($this->carol);

    $component = livewire(ViewMessage::class, ['record' => $this->carolRecipient->id]);

    expect($component->threadMessages->pluck('id')->all())->toBe([$this->root->id]);
    $component->assertDontSee('Secret reply from Bob');
});

it('shows the reply to the person it was addressed to', function () {
    $this->actingAs($this->alice);

    $aliceRecipient = MessageRecipient::query()->where('message_id', $this->bobReply->id)->first();

    $component = livewire(ViewMessage::class, ['record' => $aliceRecipient->id]);

    expect($component->threadMessages->pluck('id')->all())->toBe([$this->root->id, $this->bobReply->id]);
    $component->assertSee('Secret reply from Bob');
});

it('shows the sender their own sent reply in the thread', function () {
    $this->actingAs($this->bob);

    $component = livewire(ViewSentMessage::class, ['record' => $this->bobReply->id]);

    expect($component->threadMessages->pluck('id')->all())->toBe([$this->root->id, $this->bobReply->id]);
    $component->assertSee('Secret reply from Bob');
});

it('does not show the sender of the root a reply between others in sent view', function () {
    $carolReply = Message::factory()->reply($this->root)->create([
        'sender_id' => $this->carol->id,
        'body' => 'Private note from Carol to Bob',
    ]);
    MessageRecipient::factory()->create([
        'message_id' => $carolReply->id,
        'recipient_id' => $this->bob->id,
    ]);

    $this->actingAs($this->alice);

    $component = livewire(ViewSentMessage::class, ['record' => $this->root->id]);

    expect($component->threadMessages->pluck('id')->all())->toBe([$this->root->id, $this->bobReply->id]);
    $component->assertDontSee('Private note from Carol to Bob');
});
