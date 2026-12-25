{{-- Error pages stand alone: they must render when the session, the database
     or the user are the very thing that failed. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ __('messages.error_' . ($text ?? $code)) }} · Oikolog</title>
    <link rel="icon" href="/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.assets')
</head>
<body class="min-h-dvh font-sans antialiased flex flex-col items-center justify-center !bg-amber-500 text-slate-900 p-6 text-center">
    <x-logo size="md" class="!text-slate-900 [&_rect:last-child]:fill-white" />
    <p class="mt-10 text-[7rem] leading-none tracking-[-0.06em] tabular-nums">{{ $code }}</p>
    <h1 class="mt-4 text-2xl font-medium tracking-[-0.03em]">{{ __('messages.error_' . ($text ?? $code)) }}</h1>
    <p class="mt-2 max-w-sm text-base">{{ __('messages.error_' . ($text ?? $code) . '_hint') }}</p>
    <a href="{{ $code === 419 ? url()->previous() : '/' }}" class="mt-8 inline-flex items-center justify-center min-h-14 px-8 rounded-full bg-slate-900 text-white text-[1.0625rem] font-semibold">{{ $code === 419 ? __('messages.go_back') : __('messages.go_home') }}</a>
</body>
</html>
