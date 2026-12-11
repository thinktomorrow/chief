<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\App;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\UpdateLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class UpdateLocalMessageTest extends ChiefTestCase
{
    public function test_a_local_form_update_preserves_the_visibility_cycle(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'data' => ['url' => '/oude-release'],
        ])->refresh();

        $this->actingAs($this->developer(), 'chief');

        app(UpdateLocalMessage::class)->handle($message->modelReference()->get(), [
            'type' => 'announcement',
            'title' => 'Nieuwe titel',
            'severity' => 'warning',
            'dismissible' => false,
            'placements' => ['admin.banner', 'dashboard'],
            'content' => '<p>Nieuwe versie beschikbaar</p>',
            'links' => [
                ['label' => 'Release notes', 'url' => '/nieuwe-release'],
                ['label' => 'Contact', 'url' => 'mailto:support@getchief.be'],
            ],
        ]);

        $message->refresh();

        $this->assertSame('Nieuwe titel', $message->title);
        $this->assertSame('active', $message->status);
        $this->assertSame(1, $message->revision);
        $this->assertSame('warning', $message->severity);
        $this->assertFalse($message->dismissible);
        $this->assertSame([
            ['placement' => 'admin.banner', 'type' => 'banner'],
            ['placement' => 'dashboard', 'type' => 'card'],
        ], $message->presentations);
        $this->assertSame('<p>Nieuwe versie beschikbaar</p>', $message->dynamic('content'));
        $this->assertSame([
            ['label' => 'Release notes', 'url' => '/nieuwe-release'],
            ['label' => 'Contact', 'url' => 'mailto:support@getchief.be'],
        ], $message->links());
    }

    public function test_an_external_message_cannot_be_updated_through_the_local_form(): void
    {
        $message = Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $this->actingAs($this->developer(), 'chief');

        try {
            app(UpdateLocalMessage::class)->handle($message->modelReference()->get(), [
                'type' => 'announcement',
                'title' => 'Gewijzigd',
                'severity' => 'info',
                'dismissible' => true,
                'placements' => ['dashboard'],
            ]);

            $this->fail('An externally managed message cannot be updated locally.');
        } catch (AuthorizationException) {
            $this->assertSame('Hub-bericht', $message->fresh()->title);
            $this->assertSame([['placement' => 'admin.banner', 'type' => 'banner']], $message->fresh()->presentations);
        }
    }

    public function test_an_unsupported_placement_does_not_update_the_message(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();

        $this->actingAs($this->developer(), 'chief');

        try {
            app(UpdateLocalMessage::class)->handle($message->modelReference()->get(), [
                'type' => 'announcement',
                'title' => 'Gewijzigd',
                'severity' => 'info',
                'dismissible' => true,
                'placements' => ['unknown.placement'],
            ]);

            $this->fail('An unsupported placement cannot be saved.');
        } catch (ValidationException) {
            $this->assertSame('Oude titel', $message->fresh()->title);
        }
    }

    public function test_removing_all_links_does_not_restore_an_old_single_link(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'data' => ['url' => '/oude-release', 'link_label' => 'Oude link'],
        ])->refresh();

        $this->actingAs($this->developer(), 'chief');

        app(UpdateLocalMessage::class)->handle($message->modelReference()->get(), [
            'type' => 'announcement',
            'title' => 'Nieuwe titel',
            'severity' => 'info',
            'placements' => ['admin.banner'],
            'links' => [['label' => '', 'url' => '']],
        ]);

        $this->assertSame([], $message->fresh()->links());
        $this->assertSame([], $message->fresh()->dynamic('links'));
    }

    public function test_an_incomplete_or_unsafe_link_does_not_update_the_message(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Oude titel',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);

        $this->actingAs($this->developer(), 'chief');

        foreach ([
            ['label' => 'Meer informatie', 'url' => 'javascript:alert(1)'],
            ['label' => '', 'url' => '/release'],
        ] as $link) {
            try {
                app(UpdateLocalMessage::class)->handle($message->modelReference()->get(), [
                    'type' => 'announcement',
                    'title' => 'Nieuwe titel',
                    'severity' => 'info',
                    'placements' => ['admin.banner'],
                    'links' => [$link],
                ]);

                $this->fail('An incomplete or unsafe link cannot be saved.');
            } catch (ValidationException) {
                $this->assertSame('Oude titel', $message->fresh()->title);
            }
        }
    }
}
