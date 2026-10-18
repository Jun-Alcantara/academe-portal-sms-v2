<!DOCTYPE html>
{{-- Ocean is the chosen colour scheme for SMS v2. Preline keys every
     theme off this attribute, so setting it here colours the whole
     application at once. The showcase may switch it for a visit; this
     is the one that decides what the application actually looks like. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme="theme-ocean">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title inertia>{{ config('app.name', 'SMS v2') }}</title>

    {{-- Pulls in the self-hosted webfont built by the fonts plugin in
         vite.config.ts. Without this the @font-face rules are never on the
         page and the font quietly falls back to whatever the system has. --}}
    {{ Vite::fonts() }}

    {{-- React Fast Refresh needs its runtime on the page before app.tsx runs.
         Without this the plugin throws "can't detect preamble" in the browser
         and nothing renders, leaving a blank page with the HTML otherwise intact. --}}
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @inertiaHead
</head>
{{-- Named colours, not fixed ones: these follow the chosen scheme and flip
     with dark mode. A fixed colour here leaves the page behind the content
     light while everything on top of it goes dark. --}}
<body class="bg-background text-foreground h-full font-sans antialiased">
    @inertia
</body>
</html>
