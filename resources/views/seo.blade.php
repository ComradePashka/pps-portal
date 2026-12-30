{{-- Link previews and crawlers need these tags even when server rendering is off. --}}
<title data-inertia="">{{ $seo['title'] }}</title>
<meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
<link data-inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
@if ($seo['noindex'])
<meta data-inertia="robots" name="robots" content="noindex">
@endif
<meta data-inertia="og:site_name" property="og:site_name" content="{{ $siteName }}">
<meta data-inertia="og:title" property="og:title" content="{{ $seo['title'] }}">
<meta data-inertia="og:description" property="og:description" content="{{ $seo['description'] }}">
<meta data-inertia="og:url" property="og:url" content="{{ $seo['canonical'] }}">
<meta data-inertia="og:type" property="og:type" content="{{ $seo['type'] }}">
<meta data-inertia="twitter:card" name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
@if ($seo['image'])
<meta data-inertia="og:image" property="og:image" content="{{ $seo['image']['url'] }}">
<meta data-inertia="og:image:type" property="og:image:type" content="image/jpeg">
<meta data-inertia="og:image:width" property="og:image:width" content="{{ $seo['image']['width'] }}">
<meta data-inertia="og:image:height" property="og:image:height" content="{{ $seo['image']['height'] }}">
<meta data-inertia="og:image:alt" property="og:image:alt" content="{{ $seo['image']['alt'] }}">
@endif
@if ($seo['schema'])
<script data-inertia="schema" type="application/ld+json">{!! $seo['schema'] !!}</script>
@endif
