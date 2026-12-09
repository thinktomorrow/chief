<?php

namespace Thinktomorrow\Chief\Urls\Tests;

use Livewire\Livewire;
use Thinktomorrow\Chief\Sites\ChiefSites;
use Thinktomorrow\Chief\Tests\ChiefTestCase;
use Thinktomorrow\Chief\Urls\App\Repositories\UrlRepository;
use Thinktomorrow\Chief\Urls\UI\Livewire\Links\EditLinks;

class EditLinksTest extends ChiefTestCase
{
    public function test_it_adds_an_english_link_without_changing_the_existing_french_slug(): void
    {
        config()->set('chief.sites', [['locale' => 'fr'], ['locale' => 'en']]);
        ChiefSites::clearCache();

        $model = $this->setUpAndCreateArticle(['allowed_sites' => ['fr', 'en']]);
        $reference = $model->modelReference();
        $repository = app(UrlRepository::class);

        $frenchId = $repository->create($reference, [
            'site' => 'fr',
            'slug' => 'fr-base/à-propos-de-nous',
            'status' => 'online',
        ]);

        Livewire::test(EditLinks::class, ['model' => $model])
            ->call('open')
            ->set('form.en.slug', 'testje')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('links-updated');

        $this->assertSame('fr-base/à-propos-de-nous', $repository->find($frenchId)->slug);
        $this->assertSame('en-base/testje', $repository->findActiveByModel($reference, 'en')?->slug);
        $this->assertCount(0, $repository->getAllRedirects($reference));
    }
}
