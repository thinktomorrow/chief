@php
    use Thinktomorrow\Chief\Plugins\ChiefPluginSections;

    // Used to determine initial locale scope for our livewire components (livewire:initialized)
    $requestedSite = request()->query('site');
    $allowedSites = ($model ?? null) instanceof \Thinktomorrow\Chief\Sites\HasAllowedSites
        ? $model->getAllowedSites()
        : \Thinktomorrow\Chief\Sites\ChiefSites::locales();
@endphp

@props([
    'title' => null,
])

    <!DOCTYPE html>
<html class="no-js" lang="{{ app()->getLocale() }}">
<!-- This project was proudly build by Think Tomorrow. More info at https://thinktomorrow.be -->
<head>
    <script>
        (function(html) {
            html.className = html.className.replace(/\bno-js\b/, 'js');
        })(document.documentElement);
    </script>

    @include('chief::templates.page._partials.metatags', ['title' => $title])
    @include('chief::templates.page._partials.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter+Tight:ital,wght@0,100..900;1,100..900&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet"
    />

    {{-- Hide Alpine elements until Alpine is fully loaded --}}
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <link rel="preload" as="style" href="{{ Vite::buildAsset('resources/assets/css/main.css') }}" />
    <link rel="modulepreload" href="{{ Vite::buildAsset('resources/assets/js/main.js') }}" />
    <link rel="stylesheet" href="{{ Vite::buildAsset('resources/assets/css/main.css') }}" />
    <script>
        window.chiefSessionHandlerConfig = @json([
                'pingUrl' => route('chief.back.session.ping'),
                'debug' => (bool) config('app.debug'),
            ]);
    </script>
    <script type="module" src="{{ Vite::buildAsset('resources/assets/js/main.js') }}"></script>

    @livewireStyles

    @stack('custom-styles')
</head>
<body class="bg-grey-50/50 min-h-screen">
<main>
    {{ $slot }}
    @stack('portals')
</main>

@include('chief::templates.page._partials.notifications')
@include('chief::templates.page._partials.refresh-modal')

@livewireScripts

@stack('custom-scripts')

@if (\Thinktomorrow\Chief\Sites\ChiefSites::verify($requestedSite) && in_array($requestedSite, $allowedSites, true))
    <script>
        document.addEventListener('livewire:initialized', () => {
            // Trigger the admin scoped locale via query parameter e.g. ?site=nl
            window.dispatchEvent(
                new CustomEvent('scoped-to-locale', {
                    detail: {
                        locale: @js($requestedSite),
                    },
                }),
            );
        });
    </script>
@endif

@foreach (app(ChiefPluginSections::class)->getFooterSections() as $footerSection)
    @include($footerSection)
@endforeach
</body>
</html>
