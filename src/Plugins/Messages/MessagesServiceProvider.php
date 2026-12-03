<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages;

use Thinktomorrow\Chief\Plugins\ChiefPluginServiceProvider;

class MessagesServiceProvider extends ChiefPluginServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
    }
}
