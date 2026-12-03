<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Carbon\CarbonImmutable;
use Thinktomorrow\Chief\Admin\Authorization\Permission;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageInteraction;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class VisibleMessagesTest extends ChiefTestCase
{
    public function test_dismissal_hides_every_message_until_the_revision_changes(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Nieuwe versie',
            'revision' => 1,
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
                ['placement' => 'dashboard', 'type' => 'card'],
            ],
        ]);

        $user = $this->fakeUser();

        $at = CarbonImmutable::parse('2026-12-10 09:00:00');

        $messages = app(VisibleMessages::class);

        $this->assertTrue($messages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id));
        $this->assertTrue($messages->forPlacement('dashboard', $user, $at)->contains('id', $message->id));

        // Dismiss message
        MessageInteraction::create([
            'message_id' => $message->id,
            'user_id' => $user->id,
            'revision' => $message->revision,
            'dismissed_at' => $at,
        ]);

        $this->assertFalse($messages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id));
        $this->assertFalse($messages->forPlacement('dashboard', $user, $at)->contains('id', $message->id));

        // Changing title does not trigger new revision
        $message->title = 'Nieuwe versie beschikbaar';
        $message->save();

        $this->assertFalse($messages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id));

        // Explicit bump of revision does reallow visibility
        $message->revision++;
        $message->save();

        $this->assertTrue($messages->forPlacement('admin.banner', $user, $at)->contains('id', $message->id));
    }

    public function test_a_message_is_returned_only_during_its_active_period(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Gepland bericht',
            'revision' => 1,
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'starts_at' => '2026-12-10 09:00:00',
            'expires_at' => '2026-12-20 09:00:00',
        ]);
        $user = $this->fakeUser();
        $messages = app(VisibleMessages::class);

        $this->assertFalse($messages->forPlacement('admin.banner', $user, CarbonImmutable::parse('2026-12-10 08:59:59'))->contains('id', $message->id));
        $this->assertTrue($messages->forPlacement('admin.banner', $user, CarbonImmutable::parse('2026-12-10 09:00:00'))->contains('id', $message->id));
        $this->assertTrue($messages->forPlacement('admin.banner', $user, CarbonImmutable::parse('2026-12-20 08:59:59'))->contains('id', $message->id));
        $this->assertFalse($messages->forPlacement('admin.banner', $user, CarbonImmutable::parse('2026-12-20 09:00:00'))->contains('id', $message->id));
    }

    public function test_a_message_requires_at_least_one_of_its_permissions(): void
    {
        Permission::create(['name' => 'read-chief-release-notes']);
        Permission::create(['name' => 'manage-chief-release-notes']);

        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Release notes',
            'permissions' => ['read-chief-release-notes', 'manage-chief-release-notes'],
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $allowedUser = $this->fakeUser();
        $allowedUser->givePermissionTo('read-chief-release-notes');
        $blockedUser = $this->fakeUser();
        $at = CarbonImmutable::parse('2026-12-10 09:00:00');
        $messages = app(VisibleMessages::class);

        $this->assertTrue($messages->forPlacement('admin.banner', $allowedUser, $at)->contains('id', $message->id));
        $this->assertFalse($messages->forPlacement('admin.banner', $blockedUser, $at)->contains('id', $message->id));
    }
}
