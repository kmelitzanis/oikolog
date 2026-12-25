{{-- Theme, language and sign out: under the phone's menu and the avatar on a computer. --}}
<div class="grid grid-cols-[1fr_auto] gap-2">
    <button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
            @click="dark = window.toggleTheme()"
            class="min-h-12 px-4 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white text-[0.9375rem] font-medium flex items-center gap-2.5">
        <span class="material-icons-round text-xl" x-text="dark ? 'light_mode' : 'dark_mode'" aria-hidden="true"></span>
        <span x-text="dark ? @js(__('messages.light')) : @js(__('messages.dark'))"></span></button>
    <div class="flex p-0.5 rounded-full bg-gray-100 dark:bg-slate-700" role="group" aria-label="{{ __('messages.language') }}">
        @foreach($availableLocales ?? ['en'] as $loc)
            <a href="{{ route('locale.set', $loc) }}" hreflang="{{ $loc }}" @if(app()->getLocale() === $loc) aria-current="true" @endif
               class="min-w-11 h-11 px-3 rounded-full text-sm font-medium flex items-center justify-center {{ app()->getLocale() === $loc ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-gray-600 dark:text-slate-300' }}">{{ ['en' => 'EN', 'el' => 'ΕΛ'][$loc] ?? strtoupper($loc) }}</a>
        @endforeach
    </div>
</div>
<div class="flex items-center justify-between gap-3">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="min-h-11 px-3 -ml-1 rounded-full text-[0.9375rem] font-medium text-gray-700 dark:text-slate-300 flex items-center gap-2">
            <span class="material-icons-round text-xl" aria-hidden="true">logout</span>{{ __('messages.logout') }}</button>
    </form>
    <span class="text-xs text-gray-400 dark:text-slate-500 select-all">v{{ config('app.version') }}</span>
</div>
