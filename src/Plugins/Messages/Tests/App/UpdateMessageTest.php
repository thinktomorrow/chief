<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Admin\Authorization\Permission;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\UpdateMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageUpdated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class UpdateMessageTest extends ChiefTestCase
{
    public function test_correcting_a_title_does_not_renew_a_dismissed_message(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versoe',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $user = $this->fakeUser();
        $revision = $message->revision;
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');

        MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => $revision,
            'dismissed_at' => $at,
        ]);

        Event::fake([MessageUpdated::class]);

        app(MessageApplication::class)->updateMessage(
            new UpdateMessage($message->id, ['title' => 'Nieuwe versie'])
        );

        $this->assertSame('Nieuwe versie', $message->fresh()->title);
        $this->assertSame($revision, $message->fresh()->revision);

        // Current user has dismissed to this updated message remains dismissed
        $this->assertFalse(
            app(VisibleMessages::class)->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );

        // Other user can still see this message
        $otherUser = $this->fakeUser();
        $this->assertTrue(
            app(VisibleMessages::class)->forPlacement('admin.banner', $otherUser, $at)
                ->contains('id', $message->id)
        );

        Event::assertDispatchedTimes(MessageUpdated::class, 1);
    }

    public function test_a_hub_message_cannot_be_updated_locally(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        Event::fake([MessageUpdated::class]);

        try {
            app(MessageApplication::class)->updateMessage(new UpdateMessage(
                $message->id,
                ['title' => 'Gewijzigde titel'],
            ));
            $this->fail('A Hub message cannot be updated locally.');
        } catch (AuthorizationException) {
            $this->assertSame('Hub-bericht', $message->fresh()->title);
            Event::assertNotDispatched(MessageUpdated::class);
        }
    }

    public function test_an_invalid_period_does_not_save_other_changes(): void
    {
        $startsAt = CarbonImmutable::parse('2026-12-10 09:00:00');
        $expiresAt = CarbonImmutable::parse('2026-12-20 09:00:00');

        $message = Message::create([
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Oorspronkelijke titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ]);

        Event::fake([MessageUpdated::class]);

        try {
            app(MessageApplication::class)->updateMessage(new UpdateMessage(
                messageId: $message->id,
                changes: [
                    'title' => 'Gewijzigde titel',
                    'starts_at' => $startsAt,
                    'expires_at' => $startsAt,
                ],
            ));
            $this->fail('An invalid period cannot be saved.');
        } catch (\DomainException) {
            $message->refresh();

            $this->assertSame('Oorspronkelijke titel', $message->title);
            $this->assertEquals($expiresAt, $message->expires_at);
            Event::assertNotDispatched(MessageUpdated::class);
        }
    }

    public function test_updating_the_title_preserves_other_message_settings(): void
    {
        $startsAt = CarbonImmutable::parse('2026-12-10 09:00:00');
        $expiresAt = CarbonImmutable::parse('2026-12-20 09:00:00');

        $message = Message::create([
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'permissions' => ['read-chief-release-notes'],
            'dismissible' => false,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ]);

        app(MessageApplication::class)->updateMessage(
            new UpdateMessage(messageId: $message->id, changes: ['title' => 'Nieuwe titel'])
        );

        $message->refresh();

        $this->assertSame('Nieuwe titel', $message->title);
        $this->assertSame('announcement', $message->type);
        $this->assertSame([['placement' => 'admin.banner', 'type' => 'banner']], $message->presentations);
        $this->assertSame(['read-chief-release-notes'], $message->permissions);
        $this->assertFalse($message->dismissible);
        $this->assertEquals($startsAt, $message->starts_at);
        $this->assertEquals($expiresAt, $message->expires_at);
    }

    public function test_omitted_dates_are_preserved_but_explicit_null_clears_a_date(): void
    {
        $startsAt = CarbonImmutable::parse('2026-12-10 09:00:00');
        $expiresAt = CarbonImmutable::parse('2026-12-20 09:00:00');

        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ]);

        $application = app(MessageApplication::class);
        $application->updateMessage(new UpdateMessage($message->id, ['title' => 'Nieuwe titel']));

        $this->assertSame('Nieuwe titel', $message->fresh()->title);
        $this->assertEquals($startsAt, $message->fresh()->starts_at);
        $this->assertEquals($expiresAt, $message->fresh()->expires_at);

        $application->updateMessage(new UpdateMessage($message->id, ['starts_at' => null]));

        $this->assertNull($message->fresh()->starts_at);
        $this->assertEquals($expiresAt, $message->fresh()->expires_at);
    }

    public function test_an_update_cannot_change_message_identity_or_lifecycle(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'inactive',
            'title' => 'Oorspronkelijke titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        Event::fake([MessageUpdated::class]);

        foreach ([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'revision' => 2,
            'status' => 'active',
        ] as $field => $value) {
            try {
                app(MessageApplication::class)->updateMessage(
                    new UpdateMessage($message->id, [
                        'title' => 'Gewijzigde titel',
                        $field => $value,
                    ])
                );
                $this->fail("The [$field] field cannot be changed through UpdateMessage.");
            } catch (\InvalidArgumentException) {
                $this->assertSame('Oorspronkelijke titel', $message->fresh()->title);
                Event::assertNotDispatched(MessageUpdated::class);
            }
        }
    }

    public function test_permissions_remain_when_omitted_and_can_be_cleared_explicitly(): void
    {
        Permission::create(['name' => 'read-chief-release-notes']);

        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Release notes',
            'permissions' => ['read-chief-release-notes'],
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $visibleMessages = app(VisibleMessages::class);
        $application = app(MessageApplication::class);

        $application->updateMessage(new UpdateMessage($message->id, ['title' => 'Nieuwe release notes']));

        $this->assertSame(['read-chief-release-notes'], $message->fresh()->permissions);
        $this->assertFalse(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );

        $application->updateMessage(new UpdateMessage($message->id, ['permissions' => null]));

        $this->assertNull($message->fresh()->permissions);
        $this->assertTrue(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );
    }

    public function test_updating_one_data_key_preserves_the_other_content(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'data' => [
                'url' => '/oude-release',
                'link_label' => 'Bekijk de release notes',
            ],
        ])->refresh();

        app(MessageApplication::class)->updateMessage(new UpdateMessage(
            $message->id,
            ['data' => ['url' => '/nieuwe-release']],
        ));

        $message->refresh();

        $this->assertSame('/nieuwe-release', $message->dynamic('url'));
        $this->assertSame('Bekijk de release notes', $message->dynamic('link_label'));
    }
}
