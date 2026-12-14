<?php

namespace Thinktomorrow\Chief\Tests\Application\Admin;

use Illuminate\Support\Facades\Route;
use Thinktomorrow\Chief\Tests\ChiefTestCase;

class NotFoundAdminResponseTest extends ChiefTestCase
{
    protected bool $useLegacyChiefExceptionHandler = false;

    private string $missingEditUrl;

    public function test_it_renders_a_chief_not_found_page_for_missing_model_on_admin_edit_route(): void
    {
        $response = $this->asAdmin()->get($this->missingEditUrl);

        $response->assertStatus(404);
        $response->assertSee('Pagina niet gevonden');
        $response->assertSee('Naar het dashboard');
    }

    public function test_it_renders_the_chief_page_for_an_unknown_url_under_the_configured_prefix(): void
    {
        $this->get('/backoffice/unknown-page')
            ->assertNotFound()
            ->assertSee('href="'.url('/backoffice').'"', false)
            ->assertSee('Naar het dashboard');
    }

    public function test_it_preserves_headers_on_admin_not_found_responses(): void
    {
        Route::get('/backoffice/missing-with-headers', fn () => abort(404, '', ['X-Test-Header' => 'present']));

        $this->get('/backoffice/missing-with-headers')
            ->assertNotFound()
            ->assertHeader('X-Test-Header', 'present')
            ->assertSee('Naar het dashboard');
    }

    public function test_it_leaves_public_not_found_pages_to_the_application(): void
    {
        $this->get('/backoffice-public/unknown-page')
            ->assertNotFound()
            ->assertDontSee('Naar het dashboard');
    }

    public function test_it_leaves_admin_json_not_found_responses_to_laravel(): void
    {
        $this->asAdmin()->getJson($this->missingEditUrl)
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('chief.route.prefix', 'backoffice');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $model = $this->setUpAndCreateArticle([
            'title' => 'First article',
        ]);

        $this->missingEditUrl = $this->manager($model)->route('edit', 'non-existing-model-id');
    }
}
