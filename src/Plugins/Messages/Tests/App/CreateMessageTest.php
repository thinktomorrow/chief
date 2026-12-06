<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Admin\Authorization\Permission;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\ActivateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\CreateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DismissMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageCreated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class CreateMessageTest extends ChiefTestCase
{
    public function test_creating_a_local_message_starts_it_inactive(): void
    {
        Event::fake([MessageCreated::class]);

        app(MessageApplication::class)->createMessage(new CreateMessage(
            type: 'announcement',
            title: 'Nieuwe versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
        ));

        $message = Message::sole();

        $this->assertSame('local', $message->source);
        $this->assertNull($message->external_id);
        $this->assertSame('inactive', $message->status);
        $this->assertSame(1, $message->revision);
        $this->assertSame('Nieuwe versie', $message->title);
        Event::assertDispatchedTimes(MessageCreated::class, 1);
    }

    public function test_creating_a_message_can_store_its_active_period(): void
    {
        $startsAt = CarbonImmutable::parse('2026-12-10 09:00:00');
        $expiresAt = CarbonImmutable::parse('2026-12-20 09:00:00');

        app(MessageApplication::class)->createMessage(new CreateMessage(
            type: 'announcement',
            title: 'Gepland bericht',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            startsAt: $startsAt,
            expiresAt: $expiresAt,
        ));

        $message = Message::sole();

        $this->assertEquals($startsAt, $message->starts_at);
        $this->assertEquals($expiresAt, $message->expires_at);
        $this->assertSame('inactive', $message->status);
    }

    public function test_a_message_cannot_expire_at_or_before_its_start(): void
    {
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        Event::fake([MessageCreated::class]);

        foreach ([$at, $at->subSecond()] as $expiresAt) {
            try {
                app(MessageApplication::class)->createMessage(new CreateMessage(
                    type: 'announcement',
                    title: 'Ongeldige periode',
                    presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
                    startsAt: $at,
                    expiresAt: $expiresAt,
                ));
                $this->fail('A message must expire after it starts.');
            } catch (\DomainException) {
                $this->assertSame(0, Message::count());
                Event::assertNotDispatched(MessageCreated::class);
            }
        }
    }

    public function test_a_created_message_is_visible_only_to_users_with_a_required_permission(): void
    {
        Permission::create(['name' => 'read-chief-release-notes']);

        $application = app(MessageApplication::class);
        $application->createMessage(new CreateMessage(
            type: 'announcement',
            title: 'Release notes',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            permissions: ['read-chief-release-notes'],
        ));

        $message = Message::sole();
        $application->activateMessage(new ActivateMessage($message->id));

        $allowedUser = $this->fakeUser();
        $allowedUser->givePermissionTo('read-chief-release-notes');

        $blockedUser = $this->fakeUser();

        $at = CarbonImmutable::parse('2026-12-10 09:00:00');

        $visibleMessages = app(VisibleMessages::class);

        $this->assertTrue(
            $visibleMessages->forPlacement('admin.banner', $allowedUser, $at)
                ->contains('id', $message->id)
        );
        $this->assertFalse(
            $visibleMessages->forPlacement('admin.banner', $blockedUser, $at)
                ->contains('id', $message->id)
        );
    }

    public function test_a_created_non_dismissible_message_cannot_be_dismissed(): void
    {
        $application = app(MessageApplication::class);

        $application->createMessage(new CreateMessage(
            type: 'announcement',
            title: 'Belangrijk bericht',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            dismissible: false,
        ));

        $message = Message::sole();
        $application->activateMessage(new ActivateMessage($message->id));

        $this->assertFalse($message->fresh()->dismissible);

        try {
            $application->dismissMessage(new DismissMessage(
                $message->id,
                $this->fakeUser()->id,
                'admin.banner',
                CarbonImmutable::parse('2026-12-10 09:00:00'),
                $message->revision,
            ));
            $this->fail('A non-dismissible message cannot be dismissed.');
        } catch (AuthorizationException) {
            $this->assertSame(0, MessageInteraction::count());
        }
    }

    public function test_creating_a_message_stores_its_link_content(): void
    {
        app(MessageApplication::class)->createMessage(new CreateMessage(
            type: 'announcement',
            title: 'Nieuwe versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            severity: 'critical',
            data: [
                'url' => '/releases',
                'link_label' => 'Bekijk de release notes',
            ],
        ));

        $message = Message::sole()->fresh();

        $this->assertSame('critical', $message->severity);
        $this->assertSame('/releases', $message->dynamic('url'));
        $this->assertSame('Bekijk de release notes', $message->dynamic('link_label'));
    }
}
