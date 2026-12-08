<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

enum MessageStatus: string
{
    case Archived = 'archived';
    case Active = 'active';
    case Inactive = 'inactive';

    public static function allowedStatesForActivation(): array
    {
        return [self::Inactive->value, self::Archived->value];
    }

    public static function allowedStatesForDeactivation(): array
    {
        return [self::Active->value];
    }
}
