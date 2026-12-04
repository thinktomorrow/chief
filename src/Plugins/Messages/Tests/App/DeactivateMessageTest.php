<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DeactivateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageDeactivated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class DeactivateMessageTest extends ChiefTestCase
{
    public function test_deactivating_a_local_message_preserves_its_revision(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $originalRevision = $message->revision;
        Event::fake([MessageDeactivated::class]);

        app(MessageApplication::class)->deactivateMessage(
            new DeactivateMessage($message->id)
        );

        $this->assertSame('inactive', $message->fresh()->status);
        $this->assertSame($originalRevision, $message->fresh()->revision);
        Event::assertDispatchedTimes(MessageDeactivated::class, 1);
    }

    public function test_a_hub_message_cannot_be_deactivated_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        Event::fake([MessageDeactivated::class]);

        try {
            app(MessageApplication::class)->deactivateMessage(new DeactivateMessage($message->id));
            $this->fail('A Hub message cannot be deactivated locally.');
        } catch (AuthorizationException) {
            $this->assertSame('active', $message->fresh()->status);
            Event::assertNotDispatched(MessageDeactivated::class);
        }
    }
}
