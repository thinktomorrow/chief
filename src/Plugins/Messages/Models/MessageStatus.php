<?php

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

enum MessageStatus: string
{
    case Archived = 'archived';
    case Active = 'active';
    case Inactive = 'inactive';
}
