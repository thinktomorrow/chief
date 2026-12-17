<?php

namespace Thinktomorrow\Chief\Sites;

use ArrayIterator;
use Illuminate\Support\Collection;
use Thinktomorrow\Chief\Admin\Users\LocaleScope;
use Traversable;

class ChiefSites implements \Countable, \IteratorAggregate
{
    /** @var ChiefSite[] */
    private array $sites;

    private static ?ChiefSites $cachedSites = null;

    private function __construct(ChiefSite ...$sites)
    {
        $this->sites = $sites;

        $this->assertAllIdsAreUnique($sites);
    }

    public static function fromConfig(): self
    {
        $self = self::fromArray(config('chief.sites', []));
        $self->assertAtLeastOneSiteIsAdded();

        return $self;
    }

    public static function fromArray(array $sites): self
    {
        $chiefSites = [];

        foreach ($sites as $site) {
            $chiefSites[] = ChiefSite::fromArray($site);
        }

        return new self(...$chiefSites);
    }

    public function get(): array
    {
        return $this->sites;
    }

    public function exists(string $locale): bool
    {
        foreach ($this->sites as $site) {
            if ($site->locale === $locale) {
                return true;
            }
        }

        return false;
    }

    public function find(string $locale): ChiefSite
    {
        foreach ($this->sites as $site) {
            if ($site->locale === $locale) {
                return $site;
            }
        }

        throw new \InvalidArgumentException('Site with id ['.$locale.'] not found in chief config.');
    }

    public function getLocales(): array
    {
        return array_map(fn (ChiefSite $site) => $site->locale, $this->sites);
    }

    public function getPrimaryLocale(): ?string
    {
        return $this->getPrimarySite()->locale;
    }

    public static function name(string $site): string
    {
        return self::all()->find($site)->name;
    }

    public static function shortName(string $site): string
    {
        return self::all()->find($site)->shortName;
    }

    /**
     * The locale format based on the IETF BCP 47 format language[-REGION]
     * e.g. nl, fr, nl-BE, fr-BE
     */
    public static function code(string $site): ?string
    {
        return self::all()->find($site)->code;
    }

    public static function adjective(string $site): string
    {
        return self::all()->find($site)->adjective;
    }

    public function getNames(): array
    {
        return $this->toCollection()->mapWithKeys(fn ($site) => [$site->locale => $site->name])->toArray();
    }

    public function getShortNames(): array
    {
        return $this->toCollection()->mapWithKeys(fn ($site) => [$site->locale => $site->shortName])->toArray();
    }

    public function toArray(): array
    {
        return array_map(fn (ChiefSite $site) => $site->toArray(), $this->sites);
    }

    public function toCollection(): Collection
    {
        return collect($this->sites);
    }

    private function onlyActive(): self
    {
        return new self(...array_filter($this->sites, fn (ChiefSite $site) => $site->isActive));
    }

    public function filterByLocales(array $locales): self
    {
        return new self(...array_filter($this->sites, fn (ChiefSite $site) => in_array($site->locale, $locales)));
    }

    public function rejectByLocales(array $locales): self
    {
        return new self(...array_filter($this->sites, fn (ChiefSite $site) => ! in_array($site->locale, $locales)));
    }

    /** Get all active sites */
    public static function all(): self
    {
        if (self::$cachedSites) {
            return self::$cachedSites;
        }

        return self::$cachedSites = self::fromConfig();
    }

    public static function locales(): array
    {
        return self::all()->getLocales();
    }

    /**
     * Get the locales that are available on frontend
     */
    public static function activeLocales(): array
    {
        return self::all()->onlyActive()->getLocales();
    }

    /**
     * Verify that passed locales are present in the sites config.
     */
    public static function verifiedLocales(array $locales): array
    {
        return self::all()->filterByLocales($locales)->getLocales();
    }

    public static function verify(mixed $locale): bool
    {
        if (! is_string($locale)) {
            return false;
        }

        return in_array($locale, self::locales());
    }

    public static function fallbackLocales(): array
    {
        $fallbackLocales = [];

        foreach (self::all() as $site) {
            $fallbackLocales[$site->locale] = $site->fallbackLocale;
        }

        return $fallbackLocales;
    }

    public static function assetFallbackLocales(): array
    {
        $fallbackLocales = [];

        foreach (self::all() as $site) {
            $fallbackLocales[$site->locale] = $site->assetFallbackLocale;
        }

        return $fallbackLocales;
    }

    public static function primaryLocale(): string
    {
        return self::all()->getPrimaryLocale();
    }

    public static function getLocaleScope(): string
    {
        return app(LocaleScope::class)->get() ?: self::primaryLocale();
    }

    /**
     * The initial locale scope, which is the locale that the admin sees the content on page load
     * It is not always the primary locale since pages can be opted out of the primary locale
     */
    public static function getInitialLocaleScope(array $locales): string
    {
        $locales = self::verifiedLocales($locales);

        // if the request has a site query param, we'll use that as the initial locale
        $requestedLocale = request()->query('site');

        if (in_array($requestedLocale, $locales, true)) {
            return $requestedLocale;
        }

        // If no locale was given, we'll use the current or primary locale
        $defaultLocale = self::getLocaleScope();

        // Opening a page should respect its allowed sites without changing the editor's global preference.
        if (in_array($defaultLocale, $locales, true)) {
            return $defaultLocale;
        }

        return $locales[0] ?? $defaultLocale;
    }

    private function getPrimarySite(): ChiefSite
    {
        foreach ($this->sites as $site) {
            if ($site->isPrimary) {
                return $site;
            }
        }

        // By default, we assume the first site is primary
        return $this->sites[0];
    }

    public static function clearCache(): void
    {
        self::$cachedSites = null;
    }

    private function assertAtLeastOneSiteIsAdded(): void
    {
        if (empty($this->sites)) {
            throw new \InvalidArgumentException('At least one site should be provided.');
        }
    }

    private function assertAllIdsAreUnique(array $sites): void
    {
        $locales = array_map(fn (ChiefSite $site) => $site->locale, $sites);

        if (count($locales) !== count(array_unique($locales))) {
            throw new \InvalidArgumentException('Site locales should be unique.');
        }
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->sites);
    }

    public function count(): int
    {
        return count($this->sites);
    }
}
