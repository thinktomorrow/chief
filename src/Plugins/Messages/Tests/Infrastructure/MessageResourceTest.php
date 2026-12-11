<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Tests\Infrastructure;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Thinktomorrow\Chief\Forms\Fields\Html;
use Thinktomorrow\Chief\Forms\Fields\Repeat;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\DeleteLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageResource;
use Thinktomorrow\Chief\Table\Livewire\TableComponent;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class MessageResourceTest extends ChiefTestCase
{
    public function test_the_index_lists_local_and_external_messages(): void
    {
        Message::create([
            'type' => 'announcement',
            'title' => 'Lokaal bericht',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ]);

        Message::create([
            'source' => 'hub',
            'external_id' => 'hub-message-123',
            'type' => 'announcement',
            'status' => 'active',
            'title' => 'Hub-bericht',
            'presentations' => [
                ['placement' => 'admin.banner', 'type' => 'banner'],
            ],
        ]);

        $this->actingAs($this->developer(), 'chief')
            ->get(route('chief.message.index'))
            ->assertOk()
            ->assertSeeText('Lokaal bericht')
            ->assertSeeText('Hub-bericht');
    }

    public function test_the_index_requires_settings_permission(): void
    {
        $this->actingAs($this->fakeUser(), 'chief')
            ->get(route('chief.message.index'))
            ->assertRedirect(route('chief.back.dashboard'))
            ->assertSessionHas('messages.error');
    }

    public function test_a_local_message_is_deleted_only_after_confirming_the_row_action(): void
    {
        $message = $this->message('inactive');
        $this->actingAs($this->developer(), 'chief');

        $table = app(MessageResource::class)->getIndexTable();
        $action = $table->findAction('delete');

        $this->assertSame('Verwijderen', $action->getDialogResolver()()->getButton());
        $this->assertSame('red', $action->getDialogResolver()()->getButtonVariant());

        $component = Livewire::test(TableComponent::class, ['table' => $table]);

        $component->call('applyRowAction', 'delete', $message->modelReference()->get());

        $this->assertTrue(Message::whereKey($message->id)->exists());

        $component->call('onActionDialogSaved', [
            'dialogReference' => ['actionKey' => 'delete'],
            'form' => [],
            'data' => ['item' => $message->modelReference()->get()],
        ]);

        $this->assertFalse(Message::whereKey($message->id)->exists());
    }

    public function test_only_inactive_or_archived_local_messages_offer_the_delete_action(): void
    {
        $table = app(MessageResource::class)->getIndexTable();
        $action = $table->findAction('delete');

        foreach (['inactive', 'archived'] as $status) {
            $this->assertTrue($action->getWhen()($table, $this->message($status)));
        }

        $this->assertFalse($action->getWhen()($table, $this->message('active')));
        $this->assertFalse($action->getWhen()($table, $this->message('inactive', external: true)));
    }

    public function test_active_and_external_messages_cannot_be_deleted_by_calling_the_local_action_directly(): void
    {
        $this->actingAs($this->developer(), 'chief');

        $active = $this->message('active');

        try {
            app(DeleteLocalMessage::class)->handle($active->modelReference()->get());
            $this->fail('An active message cannot be deleted.');
        } catch (DomainException) {
            $this->assertTrue(Message::whereKey($active->id)->exists());
        }

        $external = $this->message('inactive', external: true);

        try {
            app(DeleteLocalMessage::class)->handle($external->modelReference()->get());
            $this->fail('An externally managed message cannot be deleted locally.');
        } catch (AuthorizationException) {
            $this->assertTrue(Message::whereKey($external->id)->exists());
        }
    }

    public function test_deleting_a_local_message_requires_settings_permission(): void
    {
        $message = $this->message('archived');
        $this->actingAs($this->fakeUser(), 'chief');

        try {
            app(DeleteLocalMessage::class)->handle($message->modelReference()->get());
            $this->fail('Deleting a message requires settings permission.');
        } catch (AuthorizationException) {
            $this->assertTrue(Message::whereKey($message->id)->exists());
        }
    }

    public function test_edit_form_prefills_content_and_legacy_links(): void
    {
        $message = Message::create([
            'type' => 'announcement',
            'title' => 'Bestaand bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
            'data' => [
                'content' => '<p>Meer informatie</p>',
                'url' => '/release',
                'link_label' => 'Release notes',
            ],
        ]);

        $fields = collect(app(MessageResource::class)->fields($message))->keyBy(fn ($field) => $field->getKey());

        $content = $fields->get('content');
        $links = $fields->get('links');

        $this->assertInstanceOf(Html::class, $content);
        $this->assertInstanceOf(Repeat::class, $links);
        $this->assertSame('<p>Meer informatie</p>', $content->model($message)->getValue());
        $this->assertSame([['label' => 'Release notes', 'url' => '/release']], $links->model($message)->getValue());
    }

    private function message(string $status, bool $external = false): Message
    {
        return Message::create([
            'source' => $external ? 'hub' : 'local',
            'external_id' => $external ? 'hub-message-123' : null,
            'type' => 'announcement',
            'status' => $status,
            'title' => 'Bericht',
            'presentations' => [['placement' => 'admin.banner', 'type' => 'banner']],
        ]);
    }
}
