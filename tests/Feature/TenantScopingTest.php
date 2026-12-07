<?php

use Filament\Facades\Filament;
use FilamentInbox\FilamentInboxPlugin;
use FilamentInbox\Models\Message;
use FilamentInbox\Models\MessageRecipient;
use FilamentInbox\Pages\Inbox;
use FilamentInbox\Pages\ViewMessage;
use FilamentInbox\Tests\Fixtures\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function Pest\Livewire\livewire;

class InboxTestTeam extends Model
{
    protected $table = 'teams';

    protected $guarded = [];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_user', 'team_id', 'user_id');
    }
}

class InboxTestBareTeam extends Model
{
    protected $table = 'teams';

    protected $guarded = [];
}

function enableInboxTenancy(string $tenantModel, Model $tenant): void
{
    Filament::getCurrentOrDefaultPanel()->tenant($tenantModel);

    $plugin = FilamentInboxPlugin::make();
    $plugin->registerTenantScopes();
    $plugin->registerTenantObserver();

    Filament::setTenant($tenant, isQuiet: true);
}

beforeEach(function () {
    Schema::create('teams', function ($table) {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
    Schema::create('team_user', function ($table) {
        $table->id();
        $table->foreignId('team_id');
        $table->foreignId('user_id');
    });

    $this->teamX = InboxTestTeam::create(['name' => 'X']);
    $this->teamY = InboxTestTeam::create(['name' => 'Y']);

    $this->sender = User::factory()->create();
    $this->recipient = User::factory()->create();
    $this->outsider = User::factory()->create();

    $this->teamX->members()->attach([$this->sender->id, $this->recipient->id]);
    $this->teamY->members()->attach([$this->outsider->id]);

    $this->messageX = Message::factory()->create([
        'sender_id' => $this->sender->id,
        'tenant_type' => $this->teamX->getMorphClass(),
        'tenant_id' => $this->teamX->getKey(),
    ]);
    $this->recipientX = MessageRecipient::factory()->create([
        'message_id' => $this->messageX->id,
        'recipient_id' => $this->recipient->id,
    ]);

    $this->actingAs($this->recipient);
});

afterEach(function () {
    Message::clearBootedModels();
    MessageRecipient::clearBootedModels();
    Filament::setTenant(null, isQuiet: true);
    Filament::getCurrentOrDefaultPanel()->tenant(null);
});

it('shows messages of the current tenant', function () {
    enableInboxTenancy(InboxTestTeam::class, $this->teamX);

    livewire(Inbox::class)->assertCanSeeTableRecords([$this->recipientX]);

    expect(Inbox::getNavigationBadge())->toBe('1');
});

it('hides messages of another tenant in the inbox table and badge', function () {
    enableInboxTenancy(InboxTestTeam::class, $this->teamY);

    livewire(Inbox::class)->assertCanNotSeeTableRecords([$this->recipientX]);

    expect(Inbox::getNavigationBadge())->toBeNull();
});

it('does not open a message of another tenant', function () {
    enableInboxTenancy(InboxTestTeam::class, $this->teamY);

    $notFound = false;

    try {
        livewire(ViewMessage::class, ['record' => $this->recipientX->id])
            ->assertNotFound();

        $notFound = true;
    } catch (ModelNotFoundException|NotFoundHttpException) {
        $notFound = true;
    }

    expect($notFound)->toBeTrue();
});

it('limits recipient options to members of the current tenant', function () {
    enableInboxTenancy(InboxTestTeam::class, $this->teamX);

    $options = FilamentInboxPlugin::getRecipientOptions();

    expect($options->keys()->all())->toBe([$this->sender->id])
        ->and($options->has($this->outsider->id))->toBeFalse();
});

it('returns no recipient options when the tenant has no users relationship', function () {
    $bareTeam = InboxTestBareTeam::create(['name' => 'Bare']);

    enableInboxTenancy(InboxTestBareTeam::class, $bareTeam);

    expect(FilamentInboxPlugin::getRecipientOptions())->toBeEmpty();
});

it('attaches the current tenant to new messages', function () {
    enableInboxTenancy(InboxTestTeam::class, $this->teamX);

    $message = Message::create([
        'sender_id' => $this->recipient->id,
        'subject' => 'Hello',
        'body' => 'Body',
    ]);

    expect($message->tenant_id)->toBe($this->teamX->getKey())
        ->and($message->tenant_type)->toBe($this->teamX->getMorphClass());
});
