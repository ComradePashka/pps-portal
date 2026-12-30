@php($site = \App\Support\Site::current()->brandModel())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @if ($site)
            @if ($style = \App\Support\BrandStyle::url($site))
                <link rel="stylesheet" href="{{ $style }}">
            @endif
            @if ($site->favicon_path)
                <link rel="icon" type="image/png" href="{{ Storage::disk(config('portal.media.public_disk'))->url($site->favicon_path) }}">
                <link rel="apple-touch-icon" href="{{ Storage::disk(config('portal.media.public_disk'))->url($site->favicon_path) }}">
            @endif
        @endif
        <x-inertia::head>
            @if (isset($page['props']['seo']))
                @include('seo', ['seo' => $page['props']['seo'], 'siteName' => $site?->name])
            @endif
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
