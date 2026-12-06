<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DeleteMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageDeleted;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class DeleteMessageTest extends ChiefTestCase
{
    public function test_deleting_an_archived_local_message_removes_its_interactions(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'archived',
            'title' => 'Oud bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $this->fakeUser()->id,
            'revision' => $message->revision,
            'seen_at' => CarbonImmutable::parse('2026-12-10 09:00:00'),
        ]);

        Event::fake([MessageDeleted::class]);

        app(MessageApplication::class)->deleteMessage(new DeleteMessage($message->id));

        $this->assertFalse(Message::whereKey($message->id)->exists());
        $this->assertSame(0, MessageInteraction::where('message_id', $message->id)->count());
        Event::assertDispatchedTimes(MessageDeleted::class, 1);
    }

    public function test_an_inactive_local_message_can_be_deleted(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Inactief bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        Event::fake([MessageDeleted::class]);

        app(MessageApplication::class)->deleteMessage(new DeleteMessage($message->id));

        $this->assertFalse(Message::whereKey($message->id)->exists());
        Event::assertDispatchedTimes(MessageDeleted::class, 1);
    }

    public function test_an_active_message_cannot_be_deleted(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Zichtbaar bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        Event::fake([MessageDeleted::class]);

        try {
            app(MessageApplication::class)->deleteMessage(new DeleteMessage($message->id));
            $this->fail('An active message cannot be deleted.');
        } catch (\DomainException) {
            $this->assertTrue(Message::whereKey($message->id)->exists());
            Event::assertNotDispatched(MessageDeleted::class);
        }
    }

    public function test_an_inactive_hub_message_cannot_be_deleted_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        Event::fake([MessageDeleted::class]);

        try {
            app(MessageApplication::class)->deleteMessage(new DeleteMessage($message->id));
            $this->fail('A Hub message cannot be deleted locally.');
        } catch (AuthorizationException) {
            $this->assertTrue(Message::whereKey($message->id)->exists());
            Event::assertNotDispatched(MessageDeleted::class);
        }
    }
}
