<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DismissMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class DismissMessageTest extends ChiefTestCase
{
    public function test_a_non_dismissible_message_cannot_be_dismissed(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Belangrijk bericht',
            'dismissible' => false,
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $user = $this->fakeUser();

        try {
            app(MessageApplication::class)->dismissMessage(
                new DismissMessage(
                    $message->id,
                    $user->id,
                    'admin.banner',
                    CarbonImmutable::parse('2026-12-10 09:00:00'),
                    $message->fresh()->revision,
                )
            );
            $this->fail('A non-dismissible message cannot be dismissed.');
        } catch (AuthorizationException) {
            $this->assertSame(0, MessageInteraction::count());
        }
    }

    public function test_repeated_dismissal_keeps_the_first_moment(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
                ['placement' => 'dashboard', 'type' => 'card'],
            ],
        ]);

        $user = $this->fakeUser();

        $first = CarbonImmutable::parse('2026-12-10 09:00:00');
        $revision = $message->fresh()->revision;

        $application = app(MessageApplication::class);

        $application->dismissMessage(
            new DismissMessage($message->id, $user->id, 'admin.banner', $first, $revision)
        );
        $application->dismissMessage(
            new DismissMessage($message->id, $user->id, 'dashboard', $first->addMinute(), $revision)
        );

        $this->assertSame(1, MessageInteraction::count());
        $this->assertEquals($first, MessageInteraction::sole()->dismissed_at);
    }

    public function test_a_dismissal_for_an_old_revision_does_not_hide_the_new_revision(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'revision' => 1,
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $user = $this->fakeUser();
        $revision = $message->revision;

        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $application = app(MessageApplication::class);

        $application->dismissMessage(
            new DismissMessage($message->id, $user->id, 'admin.banner', $at, $revision)
        );

        $message->revision++;
        $message->save();

        $application->dismissMessage(
            new DismissMessage($message->id, $user->id, 'admin.banner', $at->addMinute(), $revision)
        );

        $this->assertSame(1, MessageInteraction::count());
        $this->assertTrue(
            app(VisibleMessages::class)
                ->forPlacement('admin.banner', $user, $at->addMinute())
                ->contains('id', $message->id)
        );
    }
}
