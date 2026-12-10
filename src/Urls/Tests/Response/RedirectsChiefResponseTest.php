<?php

namespace Thinktomorrow\Chief\Urls\Tests\Response;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Thinktomorrow\Chief\ManagedModels\States\PageState\PageState;
use Thinktomorrow\Chief\Sites\ChiefSites;
use Thinktomorrow\Chief\Tests\ChiefTestCase;
use Thinktomorrow\Chief\Tests\Shared\Fakes\ArticlePage;
use Thinktomorrow\Chief\Urls\App\Actions\CreateUrl;
use Thinktomorrow\Chief\Urls\App\Actions\Redirects\AddRedirect;
use Thinktomorrow\Chief\Urls\App\Actions\Redirects\CreateRedirectTo;
use Thinktomorrow\Chief\Urls\App\Actions\Redirects\RedirectApplication;
use Thinktomorrow\Chief\Urls\App\Actions\UrlApplication;
use Thinktomorrow\Chief\Urls\ChiefResponse;

class RedirectsChiefResponseTest extends ChiefTestCase
{
    private UrlApplication $application;

    private RedirectApplication $redirectApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->application = app(UrlApplication::class);
        $this->redirectApplication = app(RedirectApplication::class);

        ArticlePage::migrateUp();
    }

    public function test_it_can_redirect_url(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $model = ArticlePage::create(['title' => 'Foobar', 'current_state' => PageState::archived]);
        $recordId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'foo/bar', 'online'));

        $this->redirectApplication->createRedirectTo(new CreateRedirectTo($recordId, 'redirected-url'));

        $response = ChiefResponse::fromSlug('redirected-url');

        $this->assertEquals(301, $response->getStatusCode());
        $this->assertTrue($response->isRedirect('http://localhost/foo/bar'));
    }

    public function test_it_redirects_an_archived_url()
    {
        $model = ArticlePage::create(['title' => 'Foobar', 'current_state' => PageState::archived]);
        $model2 = ArticlePage::create(['title' => 'Foobar', 'current_state' => PageState::published]);

        $recordId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'foo/bar', 'online'));
        $record2Id = $this->application->create(new CreateUrl($model2->modelReference(), 'nl', 'foo/bar/new', 'online'));

        $this->redirectApplication->addRedirect(new AddRedirect($recordId, $record2Id));

        $response = ChiefResponse::fromSlug('nl-base/foo/bar');

        $this->assertEquals(301, $response->getStatusCode());
        $this->assertTrue($response->isRedirect('http://localhost/nl-base/foo/bar/new'));
    }

    public function test_it_redirects_to_the_site_of_the_target_url(): void
    {
        config()->set('chief.sites', [
            ['locale' => 'nl', 'primary' => true],
            ['locale' => 'fr'],
        ]);
        ChiefSites::clearCache();

        $model = ArticlePage::create(['current_state' => PageState::published, 'allowed_sites' => ['fr']]);
        $originId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'xander_FR', 'online'));
        $targetId = $this->application->create(new CreateUrl($model->modelReference(), 'fr', 'xander', 'online'));

        $this->redirectApplication->addRedirect(new AddRedirect($originId, $targetId));

        ArticlePage::setRouteResolver(fn ($name, $parameters, $locale) => 'http://localhost/'.$locale.'/'.$parameters[0]);

        try {
            $response = ChiefResponse::fromSlug('nl-base/xander_FR', 'nl');

            $this->assertEquals(301, $response->getStatusCode());
            $this->assertTrue($response->isRedirect('http://localhost/fr/fr-base/xander'));
        } finally {
            ArticlePage::setRouteResolver();
            ChiefSites::clearCache();
        }
    }

    public function test_it_does_not_redirect_to_an_excluded_site(): void
    {
        $model = ArticlePage::create(['current_state' => PageState::published, 'allowed_sites' => ['nl']]);
        $originId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'old', 'online'));
        $targetId = $this->application->create(new CreateUrl($model->modelReference(), 'en', 'new', 'online'));
        $this->redirectApplication->addRedirect(new AddRedirect($originId, $targetId));

        $this->expectException(NotFoundHttpException::class);

        ChiefResponse::fromSlug('nl-base/old', 'nl');
    }

    public function test_it_returns_not_found_when_the_redirect_target_url_is_offline(): void
    {
        $model = ArticlePage::create(['current_state' => PageState::published]);
        $originId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'old', 'online'));
        $targetId = $this->application->create(new CreateUrl($model->modelReference(), 'nl', 'new', 'offline'));
        $this->redirectApplication->addRedirect(new AddRedirect($originId, $targetId));

        $this->expectException(NotFoundHttpException::class);

        ChiefResponse::fromSlug('nl-base/old', 'nl');
    }
}
