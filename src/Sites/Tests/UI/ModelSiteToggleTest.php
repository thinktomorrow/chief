<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Sites\Tests\UI;

use Livewire\Livewire;
use Thinktomorrow\Chief\Sites\ChiefSites;
use Thinktomorrow\Chief\Sites\UI\Livewire\SiteToggle\ModelSiteToggle;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

final class ModelSiteToggleTest extends ChiefTestCase
{
    public function test_it_selects_the_allowed_site_when_the_requested_site_is_not_allowed(): void
    {
        config()->set('chief.sites', [['locale' => 'nl'], ['locale' => 'fr']]);
        ChiefSites::clearCache();

        $model = $this->setUpAndCreateArticle(['allowed_sites' => ['fr']]);

        Livewire::withQueryParams(['site' => 'nl'])
            ->test(ModelSiteToggle::class, ['model' => $model])
            ->assertSet('scopedLocale', 'fr');
    }
}
