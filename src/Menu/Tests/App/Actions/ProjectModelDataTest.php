<?php

namespace Thinktomorrow\Chief\Menu\Tests\App\Actions;

use Thinktomorrow\Chief\ManagedModels\States\Actions\UpdateState;
use Thinktomorrow\Chief\ManagedModels\States\PageState\PageState;
use Thinktomorrow\Chief\Menu\App\Actions\ProjectModelData;
use Thinktomorrow\Chief\Menu\App\Queries\MenuTree;
use Thinktomorrow\Chief\Menu\Menu;
use Thinktomorrow\Chief\Menu\MenuItem;
use Thinktomorrow\Chief\Models\App\Actions\ModelApplication;
use Thinktomorrow\Chief\Models\App\Actions\UpdateForm;
use Thinktomorrow\Chief\Sites\Actions\SaveAllowedSites;
use Thinktomorrow\Chief\Tests\ChiefTestCase;
use Thinktomorrow\Chief\Tests\Shared\Fakes\ArticlePage;
use Thinktomorrow\Chief\Tests\Shared\PageFormParams;
use Thinktomorrow\Chief\Urls\Models\LinkStatus;
use Thinktomorrow\Chief\Urls\Models\UrlRecord;

class ProjectModelDataTest extends ChiefTestCase
{
    use PageFormParams;

    private ArticlePage $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->page = $this->setupAndCreateArticle([
            'title.nl' => 'artikel titel nl',
            'title.en' => 'artikel titel en',
            'current_state' => PageState::published,
        ]);

        $menu = Menu::create(['type' => 'main', 'allowed_sites' => ['nl', 'en']]);

        MenuItem::create([
            'menu_id' => $menu->id,
            'label' => ['nl' => 'label nl', 'en' => 'label en'],
            'type' => 'internal',
            'owner_type' => $this->page->getMorphClass(),
            'owner_id' => $this->page->id,
        ]);
    }

    public function test_it_can_project_page_data()
    {
        app(ProjectModelData::class)->handleByOwner($this->page->getMorphClass(), $this->page->id);

        $collection = MenuTree::bySite('nl', 'main');

        $this->assertEquals('label nl', $collection->first()->getLabel());
        $this->assertEquals('artikel titel nl', $collection->first()->getOwnerLabel());
    }

    public function test_it_can_project_page_data_for_all_locales()
    {
        app(ProjectModelData::class)->handleByOwner($this->page->getMorphClass(), $this->page->id);

        $collection = MenuTree::bySite('nl', 'main');
        $this->assertEquals('label nl', $collection->first()->getLabel('nl'));
        $this->assertEquals('artikel titel nl', $collection->first()->getOwnerLabel('nl'));
        $this->assertEquals('label en', $collection->first()->getLabel('en'));
        $this->assertEquals('artikel titel en', $collection->first()->getOwnerLabel('en'));
    }

    public function test_it_can_project_page_data_when_page_is_updated()
    {
        $this->disableExceptionHandling();

        app(ModelApplication::class)->updateForm(new UpdateForm(
            $this->page->modelReference(),
            ['nl', 'en'],
            'title_form',
            [
                'title' => [
                    'nl' => 'aangepaste titel nl',
                    'en' => 'updated title en',
                ],
            ], []
        ));

        $collection = MenuTree::bySite('nl', 'main');
        $this->assertEquals('label nl', $collection->first()->getLabel('nl'));
        $this->assertEquals('aangepaste titel nl', $collection->first()->getOwnerLabel('nl'));
        $this->assertEquals('label en', $collection->first()->getLabel('en'));
        $this->assertEquals('updated title en', $collection->first()->getOwnerLabel('en'));
    }

    public function test_it_can_project_page_data_when_url_is_updated()
    {
        $this->updateLinks($this->page, ['nl' => 'foobar-nl', 'en' => 'foobar-en']);
        $collection = MenuTree::bySite('nl', 'main');

        $this->assertEquals('/nl-base/foobar-nl', $collection->first()->getUrl('nl'));
        $this->assertEquals('artikel titel nl', $collection->first()->getOwnerLabel('nl'));
        $this->assertEquals('/en-base/foobar-en', $collection->first()->getUrl('en'));
        $this->assertEquals('artikel titel en', $collection->first()->getOwnerLabel('en'));
    }

    public function test_it_can_project_page_data_when_page_has_archived()
    {
        app(UpdateState::class)->handle('article_page', $this->page->modelReference(), 'current_state', 'archive');

        // Get via query builder so offline items are included
        $collection = MenuTree::byMenu('1');

        $this->assertEquals('label nl', $collection->first()->getLabel());
        $this->assertEquals('artikel titel nl', $collection->first()->getOwnerLabel());
        $this->assertTrue($collection->first()->isOffline());
    }

    public function test_it_can_project_page_data_when_page_has_published()
    {
        $this->updateLinks($this->page, ['nl' => 'foobar-nl']);

        app(UpdateState::class)->handle('article_page', $this->page->modelReference(), 'current_state', 'unpublish');
        app(UpdateState::class)->handle('article_page', $this->page->modelReference(), 'current_state', 'publish');

        $collection = MenuTree::bySite('nl', 'main');
        $this->assertFalse($collection->first()->isOffline());
    }

    public function test_it_can_project_page_data_when_page_is_deleted()
    {
        $this->updateLinks($this->page, ['nl' => 'foobar-nl', 'en' => 'foobar-en']);

        $this->assertEquals('/nl-base/foobar-nl', MenuItem::first()->getUrl('nl'));

        app(UpdateState::class)->handle('article_page', $this->page->modelReference(), 'current_state', 'unpublish');
        app(UpdateState::class)->handle('article_page', $this->page->modelReference(), 'current_state', 'delete');

        $this->assertNull(MenuItem::first()->owner);

        // Get by menu so offline items are included
        $collection = MenuTree::byMenu('1');

        $this->assertEquals('label nl', $collection->first()->getLabel());
        $this->assertEquals('artikel titel nl', $collection->first()->getOwnerLabel());
        $this->assertEquals(null, $collection->first()->getUrl());
        $this->assertTrue($collection->first()->isOffline());
    }

    public function test_it_clears_the_url_when_the_owner_loses_its_online_url()
    {
        $this->updateLinks($this->page, ['nl' => 'foobar-nl', 'en' => 'foobar-en']);

        $this->assertEquals('/nl-base/foobar-nl', MenuItem::first()->getUrl('nl'));
        $this->assertEquals('/en-base/foobar-en', MenuItem::first()->getUrl('en'));

        UrlRecord::query()->where('site', 'en')->update(['status' => LinkStatus::offline->value]);

        app(ProjectModelData::class)->handleByOwner($this->page->getMorphClass(), $this->page->id);

        $this->assertEquals('/nl-base/foobar-nl', MenuItem::first()->getUrl('nl'));
        $this->assertNull(MenuItem::first()->getUrl('en'));
    }

    public function test_internal_menu_urls_follow_the_pages_site_selection(): void
    {
        $this->updateLinks($this->page, ['nl' => 'foobar-nl', 'en' => 'foobar-en']);
        $this->assertSame('/en-base/foobar-en', MenuItem::firstOrFail()->getUrl('en'));

        app(SaveAllowedSites::class)->handle($this->page, ['nl']);

        $item = MenuItem::firstOrFail();
        $this->assertNull($item->getUrl('en'));
        $this->assertSame('/nl-base/foobar-nl', $item->getUrl('nl'));

        app(SaveAllowedSites::class)->handle($this->page, ['nl', 'en']);

        $this->assertSame('/en-base/foobar-en', $item->refresh()->getUrl('en'));
        $this->assertSame('label en', $item->getLabel('en'));
    }
}
