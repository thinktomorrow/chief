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

    public static function allowedStatesForArchiving(): array
    {
        return [self::Active->value, self::Inactive->value];
    }
}
