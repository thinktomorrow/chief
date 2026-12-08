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
            'url' => '/nieuwe-release',
            'link_label' => 'Bekijk de release notes',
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
        $this->assertSame('/nieuwe-release', $message->dynamic('url'));
        $this->assertSame('Bekijk de release notes', $message->dynamic('link_label'));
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
}
