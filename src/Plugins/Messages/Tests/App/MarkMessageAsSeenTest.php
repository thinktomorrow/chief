<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Thinktomorrow\Chief\Admin\Authorization\Permission;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DismissMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MarkMessageAsSeen;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MarkMessageAsSeenTest extends ChiefTestCase
{
    public function test_only_first_seen_command_is_stored(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $user = $this->fakeUser();

        $first = CarbonImmutable::parse('2026-12-10 09:00:00');
        $revision = $message->fresh()->revision;

        $application = app(MessageApplication::class);

        $application->markMessageAsSeen(
            new MarkMessageAsSeen($message->id, $user->id, 'admin.banner', $first, $revision)
        );

        $application->markMessageAsSeen(
            new MarkMessageAsSeen($message->id, $user->id, 'admin.banner', $first->addMinute(), $revision)
        );

        $this->assertSame(1, MessageInteraction::count());

        $interaction = MessageInteraction::sole();
        $this->assertSame($message->fresh()->revision, $interaction->revision);
        $this->assertEquals($first, $interaction->seen_at);
        $this->assertNull($interaction->dismissed_at);
    }

    public function test_a_message_cannot_be_marked_as_seen_at_another_placement(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $user = $this->fakeUser();

        try {
            app(MessageApplication::class)->markMessageAsSeen(
                new MarkMessageAsSeen(
                    $message->id,
                    $user->id,
                    'dashboard',
                    CarbonImmutable::parse('2026-12-10 09:00:00'),
                    $message->fresh()->revision,
                )
            );
            $this->fail('A message cannot be marked as seen outside its placements.');
        } catch (AuthorizationException) {
            $this->assertSame(0, MessageInteraction::count());
        }
    }

    public function test_a_user_without_required_permission_cannot_mark_a_message_as_seen(): void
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

        try {
            app(MessageApplication::class)->markMessageAsSeen(
                new MarkMessageAsSeen(
                    $message->id,
                    $user->id,
                    'admin.banner',
                    CarbonImmutable::parse('2026-12-10 09:00:00'),
                    $message->fresh()->revision,
                )
            );
            $this->fail('A user without the required permission cannot mark this message as seen.');
        } catch (AuthorizationException) {
            $this->assertSame(0, MessageInteraction::count());
        }
    }

    public function test_a_user_with_permission_can_mark_a_message_as_seen(): void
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
        $user->givePermissionTo('read-chief-release-notes');

        app(MessageApplication::class)->markMessageAsSeen(
            new MarkMessageAsSeen(
                $message->id,
                $user->id,
                'admin.banner',
                CarbonImmutable::parse('2026-12-10 09:00:00'),
                $message->fresh()->revision,
            )
        );

        $this->assertSame(1, MessageInteraction::count());
    }

    public function test_a_seen_command_for_an_old_revision_does_not_mark_the_new_revision_as_seen(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();
        $user = $this->fakeUser();
        $revision = $message->revision;

        $message->revision++;
        $message->save();

        app(MessageApplication::class)->markMessageAsSeen(
            new MarkMessageAsSeen(
                $message->id,
                $user->id,
                'admin.banner',
                CarbonImmutable::parse('2026-12-10 09:00:00'),
                $revision,
            )
        );

        $this->assertSame(0, MessageInteraction::count());
    }

    public function test_a_delayed_seen_command_after_dismissal_is_a_no_op(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $user = $this->fakeUser();
        $dismissedAt = CarbonImmutable::parse('2026-12-10 09:00:00');
        $application = app(MessageApplication::class);

        $application->dismissMessage(new DismissMessage(
            $message->id,
            $user->id,
            'admin.banner',
            $dismissedAt,
            $message->revision,
        ));

        // The message has already disappeared when its delayed seen signal arrives.
        $application->markMessageAsSeen(new MarkMessageAsSeen(
            $message->id,
            $user->id,
            'admin.banner',
            $dismissedAt->addSecond(),
            $message->revision,
        ));

        $this->assertSame(1, MessageInteraction::count());
        $this->assertEquals($dismissedAt, MessageInteraction::sole()->dismissed_at);
        $this->assertNull(MessageInteraction::sole()->seen_at);
    }
}
