<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Thinktomorrow\Chief\Plugins\Messages\App\External\ExternalMessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\External\UpsertExternalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageCreated;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageUpdated;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class UpsertExternalMessageTest extends ChiefTestCase
{
    public function test_repeating_an_unchanged_external_message_does_not_create_or_update_it_again(): void
    {
        $command = new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
        );

        Event::fake([MessageCreated::class, MessageUpdated::class]);

        $application = app(ExternalMessageApplication::class);
        $application->upsertExternalMessage($command);
        $firstId = Message::sole()->id;

        $application->upsertExternalMessage($command);

        $message = Message::sole();

        $this->assertSame($firstId, $message->id);
        $this->assertSame('hub', $message->source);
        $this->assertSame('release-2026-12', $message->external_id);
        $this->assertSame(1, $message->revision);
        Event::assertDispatchedTimes(MessageCreated::class, 1);
        Event::assertNotDispatched(MessageUpdated::class);
    }

    public function test_a_higher_external_revision_starts_a_new_visibility_cycle(): void
    {
        $application = app(ExternalMessageApplication::class);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
        ));

        $message = Message::sole();

        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');

        MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => 1,
            'dismissed_at' => $at,
        ]);

        $visibleMessages = app(VisibleMessages::class);

        $this->assertFalse(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );

        Event::fake([MessageUpdated::class]);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 2,
            status: 'active',
        ));

        $this->assertSame($message->id, Message::sole()->id);
        $this->assertSame(2, $message->fresh()->revision);
        $this->assertSame(1, MessageInteraction::sole()->revision);
        $this->assertTrue(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );
        Event::assertDispatchedTimes(MessageUpdated::class, 1);
    }

    public function test_an_external_status_change_deactivates_the_same_message(): void
    {
        $application = app(ExternalMessageApplication::class);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
        ));

        $message = Message::sole();
        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $visibleMessages = app(VisibleMessages::class);

        $this->assertTrue(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );

        Event::fake([MessageUpdated::class]);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'inactive',
        ));

        $this->assertSame($message->id, Message::sole()->id);
        $this->assertSame('inactive', $message->fresh()->status);
        $this->assertSame(1, $message->fresh()->revision);
        $this->assertFalse(
            $visibleMessages->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );
        Event::assertDispatchedTimes(MessageUpdated::class, 1);
    }

    public function test_an_older_external_revision_cannot_overwrite_a_newer_message(): void
    {
        $application = app(ExternalMessageApplication::class);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwste bericht',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 2,
            status: 'active',
        ));

        $messageId = Message::sole()->id;
        Event::fake([MessageUpdated::class]);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Verouderd bericht',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'inactive',
        ));

        $message = Message::sole();

        $this->assertSame($messageId, $message->id);
        $this->assertSame(2, $message->revision);
        $this->assertSame('Nieuwste bericht', $message->title);
        $this->assertSame('active', $message->status);
        Event::assertNotDispatched(MessageUpdated::class);
    }

    public function test_an_external_text_correction_does_not_renew_a_dismissed_message(): void
    {
        $application = app(ExternalMessageApplication::class);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versoe',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
        ));

        $message = Message::sole();
        $user = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');

        MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => 1,
            'dismissed_at' => $at,
        ]);

        Event::fake([MessageUpdated::class]);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
        ));

        $this->assertSame('Nieuwe Chief-versie', $message->fresh()->title);
        $this->assertSame(1, $message->fresh()->revision);
        $this->assertFalse(
            app(VisibleMessages::class)->forPlacement('admin.banner', $user, $at)
                ->contains('id', $message->id)
        );
        Event::assertDispatchedTimes(MessageUpdated::class, 1);
    }

    public function test_an_external_data_patch_preserves_omitted_keys(): void
    {
        $application = app(ExternalMessageApplication::class);

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
            data: [
                'url' => '/oude-release',
                'link_label' => 'Bekijk de release notes',
            ],
        ));

        $application->upsertExternalMessage(new UpsertExternalMessage(
            source: 'hub',
            externalId: 'release-2026-12',
            type: 'announcement',
            title: 'Nieuwe Chief-versie',
            presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
            revision: 1,
            status: 'active',
            data: ['url' => '/nieuwe-release'],
        ));

        $this->assertSame(
            [
                'url' => '/nieuwe-release',
                'link_label' => 'Bekijk de release notes',
            ],
            Message::sole()->rawDynamicValues(),
        );
    }

    public function test_an_external_message_requires_a_non_empty_source_and_external_id(): void
    {
        foreach ([
            ['', 'release-2026-12'],
            ['hub', '   '],
        ] as [$source, $externalId]) {
            try {
                app(ExternalMessageApplication::class)->upsertExternalMessage(
                    new UpsertExternalMessage(
                        source: $source,
                        externalId: $externalId,
                        type: 'announcement',
                        title: 'Nieuwe Chief-versie',
                        presentations: [['placement' => 'admin.banner', 'type' => 'banner']],
                        revision: 1,
                        status: 'active',
                    )
                );

                $this->fail('An external message needs a source and external ID.');
            } catch (\InvalidArgumentException) {
                $this->assertSame(0, Message::count());
            }
        }
    }
}
