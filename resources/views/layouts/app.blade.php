<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('messages.dashboard')) · Oikolog</title>
    @include('partials.pwa')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    {{-- Prevent dark-mode flash before JS loads --}}
    <script>
        (function () {
            // Storage can throw (private mode, blocked cookies); the theme
            // then simply follows the system.
            var t = null;
            try { t = localStorage.getItem('theme'); } catch (e) {}
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
            window.toggleTheme = function () {
                var dark = document.documentElement.classList.toggle('dark');
                try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
                return dark;
            };
            window.setTheme = function (theme) {
                try { theme === 'auto' ? localStorage.removeItem('theme') : localStorage.setItem('theme', theme); } catch (e) {}
                document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches));
            };
        })();
    </script>
    @include('partials.assets')
    @stack('head')
</head>
<body class="font-sans antialiased @hasSection('hero') has-hero @endif {{ $__env->yieldContent('hero') === 'grey' ? 'grey' : '' }}">
<div class="mx-auto max-w-[1560px] lg:px-6 xl:px-8 lg:pt-5">
    @auth
        @include('partials.desktop-nav')
    @endauth
    <main id="page" class="px-4 sm:px-6 lg:px-2 pt-[calc(1rem+env(safe-area-inset-top))] lg:pt-7 pb-[calc(7rem+env(safe-area-inset-bottom))] lg:pb-14">
        {{-- Success and errors surface as toasts, near the end of <body>.
             Validation errors also stay beside the form that produced them. --}}
        @if($errors->any() && ! $__env->hasSection('hero'))
            <div data-errors class="flex items-start gap-3 bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-300 rounded-3xl px-5 py-4 text-sm mb-5">
                <span class="material-icons-round text-lg" aria-hidden="true">error</span>
                <div>
                    <div class="font-medium mb-1">{{ __('messages.whoops') }}</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
        @yield('content')
    </main>
</div>
@auth
    @include('partials.mobile-nav')
    @include('partials.quick-sheets')
    @include('partials.search')
    @include('partials.pay-modal')
@endauth
@include('partials.toast')
@stack('scripts')
</body>
</html>
