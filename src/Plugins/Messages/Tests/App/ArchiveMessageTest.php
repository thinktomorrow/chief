<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\ArchiveMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageArchived;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class ArchiveMessageTest extends ChiefTestCase
{
    public function test_archiving_a_local_message_hides_it_without_renewing_it(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Oud bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $originalRevision = $message->revision;
        $visibleMessages = app(VisibleMessages::class);

        $this->assertTrue(
            $visibleMessages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id)
        );

        Event::fake([MessageArchived::class]);

        app(MessageApplication::class)->archiveMessage(new ArchiveMessage($message->id));

        $this->assertSame('archived', $message->fresh()->status);
        $this->assertSame($originalRevision, $message->fresh()->revision);
        $this->assertFalse(
            $visibleMessages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id)
        );
        Event::assertDispatchedTimes(MessageArchived::class, 1);
    }

    public function test_a_hub_message_cannot_be_archived_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        Event::fake([MessageArchived::class]);

        try {
            app(MessageApplication::class)->archiveMessage(new ArchiveMessage($message->id));
            $this->fail('A Hub message cannot be archived locally.');
        } catch (AuthorizationException) {
            $this->assertSame('active', $message->fresh()->status);
            Event::assertNotDispatched(MessageArchived::class);
        }
    }
}
