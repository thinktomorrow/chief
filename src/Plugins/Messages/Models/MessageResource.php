<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Thinktomorrow\Chief\Forms\Dialogs\Dialog;
use Thinktomorrow\Chief\Forms\Fields\Boolean;
use Thinktomorrow\Chief\Forms\Fields\Html;
use Thinktomorrow\Chief\Forms\Fields\MultiSelect;
use Thinktomorrow\Chief\Forms\Fields\Repeat;
use Thinktomorrow\Chief\Forms\Fields\Select;
use Thinktomorrow\Chief\Forms\Fields\Text;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\ActivateLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\ArchiveLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\CreateLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\DeactivateLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\DeleteLocalMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Local\UpdateLocalMessage;
use Thinktomorrow\Chief\Resource\PageResource;
use Thinktomorrow\Chief\Resource\PageResourceDefault;
use Thinktomorrow\Chief\Shared\ModelReferences\ModelReference;
use Thinktomorrow\Chief\Table\Actions\Action;
use Thinktomorrow\Chief\Table\Actions\RowAction;
use Thinktomorrow\Chief\Table\Columns\ColumnBadge;
use Thinktomorrow\Chief\Table\Columns\ColumnText;
use Thinktomorrow\Chief\Table\Table;
use Thinktomorrow\Chief\Table\Table\References\TableReference;

final class MessageResource implements PageResource
{
    use PageResourceDefault;

    public static function modelClassName(): string
    {
        return Message::class;
    }

    public function fields($model): iterable
    {
        return [
            Select::make('type')
                ->label('Berichttype')
                ->options([
                    ['value' => 'announcement', 'label' => 'Aankondiging'],
                    ['value' => 'security', 'label' => 'Beveiliging'],
                    ['value' => 'upgrade', 'label' => 'Upgrade'],
                ])
                ->required(),

            Select::make('severity')
                ->label('Urgentie')
                ->options([
                    ['value' => 'info', 'label' => 'Info'],
                    ['value' => 'success', 'label' => 'Succes'],
                    ['value' => 'warning', 'label' => 'Waarschuwing'],
                    ['value' => 'critical', 'label' => 'Kritiek'],
                ])
                ->default('info')
                ->required(),

            Text::make('title')->label('Titel')->required(),

            Boolean::make('dismissible')
                ->optionLabel('Wegklikbaar')
                ->optionDescription('Kan de gebruiker dit bericht wegklikken of niet?')
                ->defaultOn(),

            MultiSelect::make('placements')
                ->label('Waar tonen?')
                ->multiple()
                ->options([
                    ['value' => 'admin.banner', 'label' => 'Bovenaan Chief'],
                    ['value' => 'dashboard', 'label' => 'Dashboard'],
                ])
                ->value(fn (Message $message) => array_column(
                    $message->presentations ?? [],
                    'placement',
                ))
                ->required(),

            Html::make('content')->label('Inhoud'),

            Repeat::make('links')->label('Links')->items([
                Text::make('label')->label('Linktekst'),
                Text::make('url')->label('URL'),
            ]),
        ];
    }

    public function getIndexTitle(): string
    {
        return 'Berichten';
    }

    protected function getNavTags(): array
    {
        return ['nav-settings'];
    }

    public function getIndexTable(): Table
    {
        return Table::make()
            ->query(fn () => Message::query()->latest('updated_at'))
            ->setTableReference(new TableReference(self::class, 'getIndexTable'))
            ->columns([
                ColumnText::make('title')->label('Bericht'),
                ColumnText::make('source')->label('Bron'),
                ColumnBadge::make('status')->label('Status'),
                ColumnText::make('revision')->label('Revision'),
            ])
            ->actions([
                Action::make('create')
                    ->label('Nieuw bericht')
                    ->primary()
                    ->dialog(function (): Dialog {
                        $message = new Message;

                        return Dialog::make('create-message')
                            ->asDrawer()
                            ->title('Nieuw bericht')
                            ->button('Aanmaken')
                            ->form($this->fields($message))
                            ->model($message);
                    })
                    ->effect(function (array $formData): bool {
                        app(CreateLocalMessage::class)->handle($formData);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht aangemaakt'),
            ])
            ->rowActions([
                RowAction::make('edit')
                    ->label('Bewerken')
                    ->when(fn ($table, Message $message): bool => ! $message->isExternal())
                    ->dialog(function (array $data): Dialog {
                        Gate::authorize('update-setting');

                        $reference = ModelReference::fromString($data['item']);

                        if ($reference->className() !== Message::class) {
                            throw new InvalidArgumentException('Invalid message reference.');
                        }

                        $message = Message::findOrFail((int) $reference->id());

                        if ($message->isExternal()) {
                            throw new AuthorizationException('This message is managed outside Chief.');
                        }

                        return Dialog::make('edit-message')
                            ->asDrawer()
                            ->title('Bericht bewerken')
                            ->button('Opslaan')
                            ->form($this->fields($message))
                            ->model($message);
                    })
                    ->effect(function (array $formData, array $data): bool {
                        app(UpdateLocalMessage::class)->handle($data['item'], $formData);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht bijgewerkt'),

                RowAction::make('activate')
                    ->label('Activeren')
                    ->when(fn ($table, Message $message): bool => ! $message->isExternal()
                        && in_array($message->status, MessageStatus::allowedStatesForActivation(), true))
                    ->effect(function (array $formData, array $data): bool {
                        app(ActivateLocalMessage::class)->handle($formData, $data);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht geactiveerd'),

                RowAction::make('deactivate')
                    ->label('Deactiveren')
                    ->when(fn ($table, Message $message): bool => ! $message->isExternal()
                        && in_array($message->status, MessageStatus::allowedStatesForDeactivation(), true))
                    ->effect(function (array $formData, array $data): bool {
                        app(DeactivateLocalMessage::class)->handle($formData, $data);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht gedeactiveerd'),

                RowAction::make('archive')
                    ->label('Archiveren')
                    ->when(fn ($table, Message $message): bool => ! $message->isExternal()
                        && in_array($message->status, MessageStatus::allowedStatesForArchiving(), true))
                    ->effect(function (array $formData, array $data): bool {
                        app(ArchiveLocalMessage::class)->handle($formData, $data);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht gearchiveerd'),

                RowAction::make('delete')
                    ->label('Verwijderen')
                    ->variant('red')
                    ->when(fn ($table, Message $message): bool => ! $message->isExternal()
                        && in_array($message->status, [MessageStatus::Inactive->value, MessageStatus::Archived->value], true))
                    ->dialog(
                        Dialog::make('delete-message')
                            ->title('Bericht verwijderen')
                            ->content('Weet je zeker dat je dit bericht wilt verwijderen? Dit kun je niet ongedaan maken.')
                            ->button('Verwijderen')
                            ->buttonVariant('red')
                    )
                    ->effect(function (array $formData, array $data): bool {
                        app(DeleteLocalMessage::class)->handle($data['item']);

                        return true;
                    })
                    ->notifyOnSuccess('Bericht verwijderd'),
            ]);
    }
}
