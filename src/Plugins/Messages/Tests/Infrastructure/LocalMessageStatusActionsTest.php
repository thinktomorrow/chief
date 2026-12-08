<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Infrastructure;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Thinktomorrow\Chief\Plugins\Messages\Events\MessageArchived;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageResource;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class LocalMessageStatusActionsTest extends ChiefTestCase
{
    public function test_local_status_actions_change_status_without_renewing_the_message(): void
    {
        $this->actingAs($this->developer(), 'chief');

        foreach ([
            ['activate', 'archived', 'active'],
            ['deactivate', 'active', 'inactive'],
            ['archive', 'active', 'archived'],
            ['archive', 'inactive', 'archived'],
        ] as [$action, $from, $to]) {
            $message = $this->message($from);
            $revision = $message->revision;

            $this->applyRowAction($action, $message);

            $this->assertSame($to, $message->fresh()->status);
            $this->assertSame($revision, $message->fresh()->revision);
        }
    }

    public function test_local_status_actions_cannot_change_externally_managed_messages(): void
    {
        $this->actingAs($this->developer(), 'chief');

        foreach ([['activate', 'inactive'], ['deactivate', 'active'], ['archive', 'active']] as [$action, $status]) {
            $message = $this->message($status, external: true);

            try {
                $this->applyRowAction($action, $message);
                $this->fail("An external message cannot be {$action}d locally.");
            } catch (AuthorizationException) {
                $this->assertSame($status, $message->fresh()->status);
            }
        }
    }

    public function test_local_status_actions_require_settings_permission_even_when_called_directly(): void
    {
        $this->actingAs($this->fakeUser(), 'chief');

        foreach ([['activate', 'inactive'], ['deactivate', 'active'], ['archive', 'active']] as [$action, $status]) {
            $message = $this->message($status);

            try {
                $this->applyRowAction($action, $message);
                $this->fail("The {$action} action requires settings permission.");
            } catch (AuthorizationException) {
                $this->assertSame($status, $message->fresh()->status);
            }
        }
    }

    public function test_an_archived_message_cannot_be_archived_a_second_time(): void
    {
        $this->actingAs($this->developer(), 'chief');
        $message = $this->message('archived');
        Event::fake([MessageArchived::class]);

        try {
            $this->applyRowAction('archive', $message);
            $this->fail('An archived message cannot be archived again.');
        } catch (DomainException) {
            $this->assertSame('archived', $message->fresh()->status);
            Event::assertNotDispatched(MessageArchived::class);
        }
    }

    public function test_an_invalid_message_reference_cannot_be_used_to_archive_a_message(): void
    {
        $this->actingAs($this->developer(), 'chief');
        $message = $this->message('active');
        $action = app(MessageResource::class)->getIndexTable()->findAction('archive');

        try {
            $action->getEffect()([], ['item' => Message::class.'@not-an-id']);
            $this->fail('An invalid message reference cannot be archived.');
        } catch (InvalidArgumentException) {
            $this->assertSame('active', $message->fresh()->status);
        }
    }

    private function applyRowAction(string $key, Message $message): void
    {
        $action = app(MessageResource::class)->getIndexTable()->findAction($key);

        $this->assertNotNull($action);
        $this->assertTrue($action->getEffect()([], ['item' => $message->modelReference()->get()]));
    }

    private function message(string $status, bool $external = false): Message
    {
        return Message::create([
            'source' => $external ? 'hub' : 'local',
            'external_id' => $external ? uniqid('hub-message-', true) : null,
            'type' => 'announcement',
            'status' => $status,
            'title' => 'Bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ])->refresh();
    }
}
