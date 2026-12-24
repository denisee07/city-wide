<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', config('app.name'))</title>

<link rel="icon" type="image/png" href="{{ asset('img/santa-rosa-seal.png') }}">

{{-- Fonts are served from public/fonts by app.css, so the page has no
     third-party request blocking the first paint. --}}
<link rel="preload" href="{{ asset('fonts/inter-var.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/bricolage-grotesque-var.woff2') }}" as="font" type="font/woff2" crossorigin>

<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">

{{-- Deliberately not deferred: stored display preferences must be on <html>
     before the first paint, or every page load flashes the wrong theme. --}}
<script src="{{ asset('js/access.js') }}?v={{ @filemtime(public_path('js/access.js')) }}"></script>

@stack('styles')

<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}" defer></script>
@stack('scripts')
