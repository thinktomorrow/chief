<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DismissMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\RenewMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageRenewed;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class RenewMessageTest extends ChiefTestCase
{
    public function test_renewing_a_local_message_makes_it_visible_again(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $originalRevision = $message->revision;
        $application = app(MessageApplication::class);

        $application->dismissMessage(
            new DismissMessage($message->id, $user->id, 'admin.banner', $at, $originalRevision)
        );

        $this->assertFalse(
            app(VisibleMessages::class)->forPlacement('admin.banner', $user, $at)->contains('id', $message->id)
        );

        Event::fake([MessageRenewed::class]);

        $application->renewMessage(new RenewMessage($message->id));

        $this->assertSame($originalRevision + 1, $message->fresh()->revision);
        $this->assertSame($originalRevision, MessageInteraction::sole()->revision);
        $this->assertTrue(
            app(VisibleMessages::class)->forPlacement('admin.banner', $user, $at)->contains('id', $message->id)
        );
        Event::assertDispatched(MessageRenewed::class);
    }

    public function test_a_hub_message_cannot_be_renewed_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $originalRevision = $message->revision;
        Event::fake([MessageRenewed::class]);

        try {
            app(MessageApplication::class)->renewMessage(new RenewMessage($message->id));
            $this->fail('A Hub message cannot be renewed locally.');
        } catch (AuthorizationException) {
            $this->assertSame($originalRevision, $message->fresh()->revision);
            Event::assertNotDispatched(MessageRenewed::class);
        }
    }

    public function test_a_message_with_an_external_id_cannot_be_renewed_locally(): void
    {
        $message = Message::create([
            'source' => 'local',
            'external_id' => 'external-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Extern bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $originalRevision = $message->revision;
        Event::fake([MessageRenewed::class]);

        try {
            app(MessageApplication::class)->renewMessage(new RenewMessage($message->id));
            $this->fail('A message with an external ID cannot be renewed locally.');
        } catch (AuthorizationException) {
            $this->assertSame($originalRevision, $message->fresh()->revision);
            Event::assertNotDispatched(MessageRenewed::class);
        }
    }
}
