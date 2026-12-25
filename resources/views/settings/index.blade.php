@extends('layouts.app')
@section('title', __('messages.settings'))

{{-- Every field saves itself as it changes; only the password, the 2FA page and
     the mailbox have a button, because they need more than one field. --}}
@section('content')
    @php
        $mailError = $errors->hasAny(['username', 'host', 'provider', 'mailbox']) || (old('username') !== null && $errors->has('password'));
        $passwordError = ! $mailError && $errors->hasAny(['password', 'current_password']);
        $note = 'text-[0.8125rem] text-gray-500 dark:text-slate-400';
        $go = 'flex items-center gap-3 min-h-[58px] px-[18px] py-2 text-[0.9375rem] font-medium text-gray-900 dark:text-white';
        $currencies = ['EUR' => 'Ευρώ (€)', 'USD' => 'US Dollar ($)', 'GBP' => 'British Pound (£)', 'CHF' => 'Swiss Franc (Fr)', 'CAD' => 'Canadian Dollar (CA$)', 'AUD' => 'Australian Dollar (A$)'];
        if (app()->getLocale() !== 'el') $currencies['EUR'] = 'Euro (€)';
        $locale = app()->getLocale();
        $mailProviders = \App\Models\Mailbox::PROVIDERS;
        $microsoftReady = app(\App\Services\MicrosoftMailAuth::class)->isConfigured();
    @endphp

    <div class="max-w-[1040px] mx-auto">
        <x-page-header :title="__('messages.settings')" />

        <div class="grid lg:grid-cols-2 gap-5 items-start">
            <div class="min-w-0 space-y-5">
                <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" data-inplace="quiet" class="space-y-5" x-data
                      @change="$event.target.matches('[data-reload]') || $el.requestSubmit()">
                    @csrf
                    <label class="flex items-center gap-3 rounded-[28px] bg-amber-500 text-slate-900 p-4 cursor-pointer focus-within:ring-2 focus-within:ring-slate-900" x-data="{ preview: @js($avatar) }">
                        <span class="w-14 h-14 rounded-full bg-white overflow-hidden shrink-0 flex items-center justify-center text-xl font-medium">
                            <img x-show="preview" x-cloak :src="preview" alt="" class="w-full h-full object-cover"><span x-show="! preview">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span></span>
                        <span class="flex-1 min-w-0"><span class="block text-[1.0625rem] font-medium truncate">{{ $user->name }}</span><span class="block text-sm">{{ __('messages.change_picture') }}</span></span>
                        <span class="material-icons-round" aria-hidden="true">photo_camera</span>
                        <input type="file" name="avatar" accept="image/*" class="sr-only" @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])">
                    </label>

                    <x-rows :title="__('messages.profile')">
                        <x-row :label="__('messages.name')"><x-pick as="input" name="name" required maxlength="100" autocomplete="name" value="{{ $user->name }}" /></x-row>
                        <x-row :label="__('messages.email')"><x-pick as="input" type="email" name="email" required maxlength="190" autocomplete="email" value="{{ $user->email }}" /></x-row>
                        {{-- Greek copy inflects the article before a name. --}}
                        <x-row :label="__('messages.gender')" :hint="__('messages.gender_hint')"><x-pick name="gender">
                            @unless($user->gender)<option value="">{{ __('messages.optional') }}</option>@endunless
                            @foreach(['male', 'female'] as $g)<option value="{{ $g }}" @selected($user->gender === $g)>{{ __('messages.gender_' . $g) }}</option>@endforeach
                        </x-pick></x-row>
                    </x-rows>

                    <x-rows :title="__('messages.preferences')">
                        <div class="px-[18px] py-2 min-h-[58px] flex items-center flex-wrap gap-x-3 gap-y-1" x-data="{ theme: (() => { try { return localStorage.getItem('theme') || 'auto' } catch (e) { return 'auto' } })(), pick(t) { this.theme = t; window.setTheme(t); } }">
                            <span class="text-[0.9375rem] text-gray-500 dark:text-slate-400">{{ __('messages.theme') }}</span>
                            <span class="ml-auto -mr-2 flex p-0.5 rounded-full bg-gray-100 dark:bg-slate-700" role="group" aria-label="{{ __('messages.theme') }}">
                                @foreach(['light' => 'light', 'dark' => 'dark', 'auto' => 'theme_auto'] as $t => $key)<button type="button" @click="pick('{{ $t }}')" :aria-pressed="theme === '{{ $t }}'" class="min-h-11 px-3 rounded-full text-sm font-medium" :class="theme === '{{ $t }}' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-gray-900 dark:text-white'">{{ __('messages.' . $key) }}</button>@endforeach
                            </span>
                        </div>
                        <x-row :label="__('messages.language')"><x-pick data-reload x-on:change="location.assign($event.target.selectedOptions[0].dataset.url)">
                            @foreach($availableLocales ?? ['en'] as $loc)<option value="{{ $loc }}" data-url="{{ route('locale.set', $loc) }}" @selected($locale === $loc)>{{ ['en' => 'English', 'el' => 'Ελληνικά'][$loc] ?? strtoupper($loc) }}</option>@endforeach
                        </x-pick></x-row>
                        <x-row :label="__('messages.currency')"><x-pick name="currency_code">
                            @foreach($currencies as $code => $name)<option value="{{ $code }}" @selected($user->currency_code === $code)>{{ $name }}</option>@endforeach
                        </x-pick></x-row>
                        <x-row :label="__('messages.default_account_short')" :hint="__('messages.default_account_hint')"><x-pick name="default_account_id" aria-label="{{ __('messages.default_account') }}">
                            <option value="">{{ __('messages.no_default_account') }}</option>
                            @foreach($accounts as $acc)<option value="{{ $acc->id }}" @selected($user->default_account_id === $acc->id)>{{ $acc->name }}</option>@endforeach
                        </x-pick></x-row>
                    </x-rows>
                </form>

            </div>

            <div class="min-w-0 space-y-5">
                <x-rows :title="__('messages.home_group')">
                    <a href="{{ route('family.index') }}" class="{{ $go }}"><span class="flex-1">{{ __('messages.family') }}</span><span class="font-normal text-gray-500 dark:text-slate-400 truncate max-w-[55%]">{{ $user->family?->name }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></a>
                    @if($user->isAdmin())
                        @foreach(['admin.categories.index' => 'categories', 'admin.providers.index' => 'providers', 'admin.users.index' => 'users'] as $route => $key)
                            <a href="{{ route($route) }}" class="{{ $go }}"><span class="flex-1">{{ __('messages.' . $key) }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></a>
                        @endforeach
                        <a href="{{ route('translations.index') }}" class="{{ $go }}"><span class="flex-1">{{ __('messages.translations') }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></a>
                    @endif
                </x-rows>

                <x-rows :title="__('messages.security')">
                    <button type="button" x-data @click="$dispatch('open-sheet', 'password')" class="{{ $go }} w-full text-left"><span class="flex-1">{{ __('messages.change_password') }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></button>
                    <a href="{{ route('2fa.setup') }}" class="{{ $go }}"><span class="flex-1">{{ __('messages.two_factor_short') }}</span><span class="font-normal {{ $user->two_factor_enabled ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-500 dark:text-slate-400' }}">{{ $user->two_factor_enabled ? __('messages.is_on') : __('messages.is_off') }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></a>
                </x-rows>

                {{-- Invoice mail: its own forms, it carries a password. --}}
                <x-rows :title="__('messages.invoice_mail')">
                    <div class="px-[18px] py-3.5 space-y-3">
                        <p class="{{ $note }}">{{ __('messages.mailbox_hint') }}</p>
                        @error('mailbox')<p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
                        @if(! ($mailboxReady ?? true))
                            {{-- The table is missing, so the form has nowhere to save
                                 to. Say why rather than showing dead fields. --}}
                            <p class="text-[0.9375rem] text-gray-900 dark:text-white">{{ __('messages.mailbox_needs_migration') }}</p>
                        @elseif($mailbox?->exists)
                            <div class="flex items-center gap-3">
                                <span class="shrink-0 w-[42px] h-[42px] rounded-full bg-gray-100 dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 flex items-center justify-center" aria-hidden="true"><span class="material-icons-round text-[20px]">mark_email_read</span></span>
                                <div class="min-w-0 flex-1"><div class="text-[0.9375rem] font-medium text-gray-900 dark:text-white truncate">{{ $mailbox->username }}</div><div class="{{ $note }}">{{ $mailbox->last_scanned_at ? __('messages.last_scanned', ['when' => $mailbox->last_scanned_at->diffForHumans()]) : $mailbox->providerName() }}</div></div>
                            </div>
                            @if($mailbox->last_error)<p class="text-sm text-red-700 dark:text-red-300">{{ $mailbox->last_error }}</p>@endif
                            <div class="flex flex-wrap gap-2">
                                <x-btn form="mailbox-scan-form">{{ __('messages.scan_now') }}</x-btn>
                                <x-btn form="mailbox-test-form" variant="ghost">{{ __('messages.test_connection') }}</x-btn>
                                <x-btn form="mailbox-disconnect-form" variant="danger">{{ __('messages.mailbox_disconnect') }}</x-btn>
                            </div>
                        @else
                            {{-- Microsoft only takes its own sign-in; the others take
                                 a password. Port and folder are filled in server-side. --}}
                            <div class="-mx-[18px] -mb-3.5 border-t border-gray-100 dark:border-slate-700 divide-y divide-gray-100 dark:divide-slate-700" x-data>
                                @foreach($mailProviders as $key => $provider)
                                    @if($key === 'microsoft' && $microsoftReady)
                                        <a href="{{ route('mailbox.microsoft.connect') }}" class="{{ $go }}"><span class="flex-1 min-w-0">{{ $provider }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></a>
                                    @else
                                        <button type="button" @click="$dispatch('open-sheet', 'mail-{{ $key }}')" class="{{ $go }} w-full text-left"><span class="flex-1 min-w-0">{{ $provider }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500" aria-hidden="true">chevron_right</span></button>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-rows>

                {{-- SparkyFitness reads recipes through the Mealie-compatible API.
                     The key is shown once, right after it is made. --}}
                <x-rows title="SparkyFitness">
                    <details class="group" @if(session('sparky_token')) open @endif>
                        <summary class="{{ $go }} list-none [&::-webkit-details-marker]:hidden cursor-pointer"><span class="flex-1">{{ __('messages.sparky_connect') }}</span><span class="font-normal {{ $sparkyToken ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-500 dark:text-slate-400' }}">{{ $sparkyToken ? __('messages.is_on') : __('messages.is_off') }}</span><span class="material-icons-round text-gray-400 dark:text-slate-500 transition group-open:rotate-180" aria-hidden="true">expand_more</span></summary>
                        <div class="px-[18px] pb-4 space-y-3 text-[0.9375rem]">
                            <p class="{{ $note }}">{{ __('messages.sparky_hint') }}</p>
                            <dl class="space-y-2">
                                <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-slate-400">{{ __('messages.sparky_provider_type') }}</dt><dd class="font-medium text-gray-900 dark:text-white">Mealie</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-slate-400 shrink-0">{{ __('messages.sparky_base_url') }}</dt><dd class="font-medium text-gray-900 dark:text-white break-all select-all text-right">{{ url('/') }}</dd></div>
                                <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-slate-400 shrink-0">{{ __('messages.sparky_api_key') }}</dt><dd class="text-right text-gray-900 dark:text-white">
                                    @if($sparkyToken){{ __('messages.sparky_token_exists', ['date' => $sparkyToken->created_at->translatedFormat('j M Y')]) }}@if($sparkyToken->last_used_at) · {{ __('messages.sparky_token_last_used', ['when' => $sparkyToken->last_used_at->diffForHumans()]) }}@endif @else{{ __('messages.sparky_token_none') }}@endif</dd></div>
                            </dl>
                            @if(session('sparky_token'))
                                <div class="rounded-[20px] bg-amber-500 text-slate-900 p-4"><code class="block font-mono text-sm break-all select-all">{{ session('sparky_token') }}</code><p class="text-sm mt-1.5">{{ __('messages.sparky_token_once') }}</p></div>
                            @endif
                            <div class="flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('settings.sparky.store') }}" @if($sparkyToken) data-confirm="{{ __('messages.sparky_token_renew_confirm') }}" data-confirm-ok="{{ __('messages.sparky_token_renew') }}" @endif>@csrf<x-btn variant="ghost">{{ $sparkyToken ? __('messages.sparky_token_renew') : __('messages.sparky_token_create') }}</x-btn></form>
                                @if($sparkyToken)<form method="POST" action="{{ route('settings.sparky.destroy') }}" data-confirm="{{ __('messages.sparky_revoke_confirm') }}" data-confirm-ok="{{ __('messages.sparky_token_revoke') }}">@csrf @method('DELETE')<x-btn variant="danger">{{ __('messages.sparky_token_revoke') }}</x-btn></form>@endif
                            </div>
                        </div>
                    </details>
                </x-rows>

                <form method="POST" action="{{ route('logout') }}">@csrf<x-btn variant="outline" size="lg" block class="!text-red-700 dark:!text-red-300">{{ __('messages.logout') }}</x-btn></form>
                <p class="text-center text-sm text-gray-500 dark:text-slate-400 select-all">Oikolog {{ config('app.version') }}</p>
            </div>
        </div>
    </div>

    <x-sheet name="password" :title="__('messages.change_password')" :show="$passwordError">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="name" value="{{ $user->name }}">
            <input type="hidden" name="email" value="{{ $user->email }}" autocomplete="username">
            <x-field :label="__('messages.current_password')"><x-input type="password" name="current_password" required autocomplete="current-password" :aria-label="__('messages.current_password')" /></x-field>
            <x-field :label="__('messages.new_password')"><x-input type="password" name="password" required minlength="8" autocomplete="new-password" :aria-label="__('messages.new_password')" /></x-field>
            <x-field :label="__('messages.confirm_password')"><x-input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" :aria-label="__('messages.confirm_password')" /></x-field>
            @if($passwordError) @foreach(['current_password', 'password'] as $f) @error($f)<p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror @endforeach @endif
            <p class="{{ $note }}">{{ __('messages.password_signs_out') }}</p>
            <x-save-bar />
        </form>
    </x-sheet>

    @if(($mailboxReady ?? true) && ! $mailbox?->exists)
        @foreach(\Illuminate\Support\Arr::except($mailProviders, 'microsoft') as $key => $provider)
            <x-sheet name="mail-{{ $key }}" :title="$provider" :show="$mailError && old('provider', 'gmail') === $key">
                <form method="POST" action="{{ route('mailbox.update') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="provider" value="{{ $key }}">
                    @if($key === 'exchange')
                        <p class="{{ $note }}">{{ __('messages.mailbox_exchange_hint') }}</p>
                        <x-field :label="__('messages.mailbox_server')"><x-input name="host" required maxlength="190" autocomplete="off" autocapitalize="none" placeholder="mail.example.com" value="{{ old('host') }}" :aria-label="__('messages.mailbox_server')" /></x-field>
                        <x-field :label="__('messages.mailbox_exchange_user')"><x-input name="username" required maxlength="190" autocomplete="off" autocapitalize="none" value="{{ old('username') }}" :aria-label="__('messages.mailbox_exchange_user')" /></x-field>
                    @else
                        <x-field :label="__('messages.email')"><x-input type="email" name="username" required maxlength="190" autocomplete="off" :placeholder="'you@' . $key . '.com'" value="{{ old('username') }}" :aria-label="__('messages.email')" /></x-field>
                    @endif
                    {{-- Never rendered back to the browser. --}}
                    <x-field :label="__($key === 'exchange' ? 'messages.password' : 'messages.app_password')" :hint="$key === 'exchange' ? null : __('messages.mailbox_' . $key . '_app_password_hint')"><x-input type="password" name="password" required maxlength="190" autocomplete="new-password" :aria-label="__('messages.password')" /></x-field>
                    @if($mailError) @foreach(['host', 'username', 'password'] as $f) @error($f)<p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror @endforeach @endif
                    <x-save-bar>{{ __('messages.mailbox_connect') }}</x-save-bar>
                </form>
            </x-sheet>
        @endforeach
        @unless($microsoftReady)
            {{-- The sign-in needs an app registered with Microsoft, once per server. --}}
            <x-sheet name="mail-microsoft" :title="$mailProviders['microsoft']">
                <p class="text-[0.9375rem] text-gray-900 dark:text-white">{{ __('messages.mailbox_microsoft_setup') }}</p>
                @if($user->isAdmin())
                    <p class="{{ $note }} mt-3">{{ __('messages.mailbox_microsoft_setup_admin') }}</p>
                    <code class="block mt-2 rounded-[20px] bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white p-4 font-mono text-sm break-all select-all">MICROSOFT_CLIENT_ID=<br>MICROSOFT_CLIENT_SECRET=</code>
                    <p class="{{ $note }} mt-3">{{ __('messages.mailbox_microsoft_redirect') }}</p>
                    <code class="block mt-2 rounded-[20px] bg-gray-100 dark:bg-slate-700 text-gray-900 dark:text-white p-4 font-mono text-sm break-all select-all">{{ route('mailbox.microsoft.callback') }}</code>
                    <a href="https://github.com/kmelitzanis/oikolog#invoice-mail-with-outlook" target="_blank" rel="noopener" class="inline-flex items-center min-h-11 mt-2 text-[0.9375rem] font-medium text-gray-900 dark:text-white underline underline-offset-4">{{ __('messages.mailbox_microsoft_guide') }}</a>
                @endif
            </x-sheet>
        @endunless
    @endif
    @if($mailbox?->exists)
        <form id="mailbox-test-form" method="POST" action="{{ route('mailbox.test') }}" class="hidden">@csrf</form>
        <form id="mailbox-scan-form" method="POST" action="{{ route('mailbox.scan') }}" class="hidden">@csrf</form>
        <form id="mailbox-disconnect-form" method="POST" action="{{ route('mailbox.disconnect') }}" class="hidden" data-confirm="{{ __('messages.mailbox_disconnect_confirm') }}" data-confirm-ok="{{ __('messages.mailbox_disconnect') }}">@csrf</form>
    @endif
@endsection
