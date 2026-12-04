<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\ActivateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageActivated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class ActivateMessageTest extends ChiefTestCase
{
    public function test_activating_a_local_message_preserves_its_revision(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $originalRevision = $message->revision;
        Event::fake([MessageActivated::class]);

        app(MessageApplication::class)->activateMessage(
            new ActivateMessage($message->id)
        );

        $message->refresh();

        $this->assertSame('active', $message->status);
        $this->assertSame($originalRevision, $message->revision);
        Event::assertDispatchedTimes(MessageActivated::class, 1);
    }

    public function test_a_hub_message_cannot_be_activated_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        Event::fake([MessageActivated::class]);

        try {
            app(MessageApplication::class)->activateMessage(new ActivateMessage($message->id));
            $this->fail('A Hub message cannot be activated locally.');
        } catch (AuthorizationException) {
            $this->assertSame('inactive', $message->fresh()->status);
            Event::assertNotDispatched(MessageActivated::class);
        }
    }

    public function test_an_archived_local_message_can_be_activated_again(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'archived',
            'title' => 'Oud bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $originalRevision = $message->revision;
        Event::fake([MessageActivated::class]);

        app(MessageApplication::class)->activateMessage(new ActivateMessage($message->id));

        $this->assertSame('active', $message->fresh()->status);
        $this->assertSame($originalRevision, $message->fresh()->revision);
        Event::assertDispatchedTimes(MessageActivated::class, 1);
    }
}
