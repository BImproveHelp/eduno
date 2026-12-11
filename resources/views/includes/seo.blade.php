@php
    $isHome = request()->routeIs('home');
    $isUpdates = request()->routeIs('updates');
    $isIndexable = $isHome || ($isUpdates && request()->integer('page', 1) === 1);
    $pageTitle = trim($__env->yieldContent('page-title')) ?: (trim($__env->yieldContent('dashboard-title')) ?: 'Dashboard');
    $seoTitle = $siteSettings['meta_title'] ?? 'Eduno | '.$pageTitle;
    $seoDescription = $isHome
        ? $siteSettings['meta_description']
        : 'Follow Eduno education management software updates, improvements, and fixes through the public development history.';
    $seoImage = $siteSettings['og_image_url'] ?? '';
    $baseUrl = rtrim(config('app.url'), '/');
    $homeUrl = $baseUrl.route('home', [], false);
    $canonicalUrl = $isHome ? $homeUrl : $baseUrl.route('updates', [], false);
@endphp

<title>{{ $seoTitle }}</title>
<meta name="robots" content="{{ $isIndexable ? 'index, follow, max-image-preview:large' : 'noindex, follow' }}">

@if ($isHome || $isUpdates)
    <meta name="description" content="{{ $seoDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="Eduno">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:card" content="{{ $seoImage !== '' ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    @if ($seoImage !== '')
        <meta property="og:image" content="{{ $seoImage }}">
        <meta name="twitter:image" content="{{ $seoImage }}">
    @endif
@endif

@if ($isHome)
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl.'#website',
                'name' => 'Eduno',
                'url' => $homeUrl,
                'description' => $seoDescription,
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $homeUrl.'#software',
                'name' => 'Eduno',
                'url' => $homeUrl,
                'description' => $seoDescription,
                'applicationCategory' => 'EducationalApplication',
                'operatingSystem' => 'Web',
            ],
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
@endif
