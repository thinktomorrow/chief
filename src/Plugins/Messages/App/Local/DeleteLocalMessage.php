<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\App\Local;

use Illuminate\Support\Facades\Gate;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DeleteMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;

final class DeleteLocalMessage
{
    use WithLocalMessage;

    public function __construct(private MessageApplication $application) {}

    public function handle(string $referenceString): void
    {
        Gate::authorize('update-setting');

        $message = $this->findMessageByReference($referenceString);

        $this->application->deleteMessage(new DeleteMessage($message->id));
    }
}
