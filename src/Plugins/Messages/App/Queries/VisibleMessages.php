<?php

namespace Thinktomorrow\Chief\Plugins\Messages\App\Queries;

use Illuminate\Support\Collection;
use Thinktomorrow\Chief\Admin\Users\User;
use Thinktomorrow\Chief\Plugins\Messages\Models\Message;

class VisibleMessages
{
    public function forPlacement(string $placement, User $user, \DateTimeInterface $at): Collection
    {
        // Get all visible messages not yet dismissed by this user
        $messages = Message::query()
            ->visibleAt($at)
            ->notDismissedBy($user)
            ->get();

        // Filter by placement
        $messages = $messages->filter(function (Message $message) use ($placement, $user): bool {
            $hasPlacement = $message->presentationFor($placement) !== null;
            $permissions = $message->permissions ?? [];

            return $hasPlacement && ($permissions === [] || $user->hasAnyPermission($permissions));
        });

        return $messages->values();
    }
}
