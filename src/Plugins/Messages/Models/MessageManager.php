<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Thinktomorrow\Chief\Managers\Manager;
use Thinktomorrow\Chief\Managers\Routes\ManagedRoute;

final class MessageManager implements Manager
{
    public function __construct(private MessageResource $resource) {}

    public function routes(): array
    {
        return [ManagedRoute::get('index', '')];
    }

    public function route(string $action, $model = null, ...$parameters): string
    {
        if ($action !== 'index') {
            throw new InvalidArgumentException("Unknown message manager action [$action].");
        }

        return route('chief.'.$this->resource::resourceKey().'.'.$action, $parameters);
    }

    public function can(string $action, $model = null): bool
    {
        return $action === 'index' && Gate::check('update-setting');
    }

    public function index(Request $request): View
    {
        Gate::authorize('update-setting');

        return view('chief::manager.index', [
            'resource' => $this->resource,
            'manager' => $this,
            'table' => $this->resource->getIndexTable(),
        ]);
    }
}
