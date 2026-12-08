<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages;

use Livewire\Livewire;
use Thinktomorrow\Chief\Plugins\ChiefPluginServiceProvider;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageManager;
use Thinktomorrow\Chief\Plugins\Messages\Models\MessageResource;
use Thinktomorrow\Chief\Plugins\Messages\UI\Livewire\Messages;

class MessagesServiceProvider extends ChiefPluginServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');

        $this->loadViewsFrom(__DIR__.'/UI/views', 'chief-messages');

        // <x-chief-messages placement="admin.banner" />
        Livewire::component('chief-wire::messages', Messages::class);

        chiefRegister()->resource(MessageResource::class, MessageManager::class);
    }
}
