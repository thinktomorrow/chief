<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Sites\Tests\App;

use PHPUnit\Framework\Attributes\DataProvider;
use Thinktomorrow\Chief\Forms\Fields\Text;
use Thinktomorrow\Chief\Forms\Layouts\Form;
use Thinktomorrow\Chief\Sites\ChiefSites;
use Thinktomorrow\Chief\Tests\ChiefTestCase;
use Thinktomorrow\Chief\Tests\Shared\Fakes\ArticlePageResource;

final class EditPageLocaleScopeTest extends ChiefTestCase
{
    #[DataProvider('initialLocaleCases')]
    public function test_it_shows_content_for_the_initial_site_on_the_edit_page(
        array $allowedSites,
        string $query,
        string $visibleContent,
        string $hiddenContent,
        bool $dispatchesRequestedSite,
    ): void {
        config()->set('chief.sites', [['locale' => 'nl'], ['locale' => 'fr']]);
        ChiefSites::clearCache();

        $page = $this->setUpAndCreateArticle([
            'allowed_sites' => $allowedSites,
            'content_trans' => ['nl' => 'Nederlandse projectinhoud', 'fr' => 'Contenu du projet'],
        ]);

        ArticlePageResource::setFieldsDefinition(fn () => [
            Form::make('content')->items([Text::make('content_trans')->locales()]),
        ]);

        $response = $this->asAdmin()->withSession(['locale_scope' => 'nl'])
            ->get($this->manager($page)->route('edit', $page).$query)
            ->assertOk()
            ->assertSeeText($visibleContent)
            ->assertDontSeeText($hiddenContent)
            ->assertSessionHas('locale_scope', 'nl');

        $event = "new CustomEvent('scoped-to-locale'";

        if ($dispatchesRequestedSite) {
            $response->assertSee($event, false);
        } else {
            $response->assertDontSee($event, false);
        }
    }

    public static function initialLocaleCases(): array
    {
        return [
            'French-only page uses French' => [['fr'], '', 'Contenu du projet', 'Nederlandse projectinhoud', false],
            'French-only page ignores Dutch query parameter' => [['fr'], '?site=nl', 'Contenu du projet', 'Nederlandse projectinhoud', false],
            'bilingual page uses global preference' => [['nl', 'fr'], '', 'Nederlandse projectinhoud', 'Contenu du projet', false],
            'bilingual page honors French query parameter' => [['nl', 'fr'], '?site=fr', 'Contenu du projet', 'Nederlandse projectinhoud', true],
        ];
    }
}
