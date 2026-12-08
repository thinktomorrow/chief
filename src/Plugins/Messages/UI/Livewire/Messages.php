<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\UI\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\DismissMessage;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MarkMessageAsSeen;
use Thinktomorrow\Chief\Plugins\Messages\App\Actions\MessageApplication;
use Thinktomorrow\Chief\Plugins\Messages\App\Queries\VisibleMessages;

class Messages extends Component
{
    #[Locked]
    public string $placement;

    public function mount(string $placement): void
    {
        if (trim($placement) === '') {
            throw new \InvalidArgumentException('A message placement is required.');
        }

        $this->placement = $placement;
    }

    public function render(VisibleMessages $visibleMessages): View
    {
        return view('chief-messages::livewire.messages', [
            'messages' => $visibleMessages->forPlacement(
                $this->placement,
                auth('chief')->user(),
                now(),
            ),
        ]);
    }

    public function dismiss(int $messageId, int $revision, MessageApplication $application): void
    {
        // Use the authenticated user and locked placement; the client supplies only the presented message.
        $application->dismissMessage(new DismissMessage(
            $messageId,
            auth('chief')->id(),
            $this->placement,
            now(),
            $revision,
        ));
    }

    public function markAsSeen(int $messageId, int $revision, MessageApplication $application): void
    {
        // Only the authenticated user's currently presented revision can be marked as seen.
        $application->markMessageAsSeen(new MarkMessageAsSeen(
            $messageId,
            auth('chief')->id(),
            $this->placement,
            now(),
            $revision,
        ));
    }
}
