{{--
    A figure the invoice-mail crawler parsed out of a provider's email, waiting
    for a person to accept it.

    Nothing writes a crawled amount to a bill without going through here: the
    excerpt is shown precisely so a wrong match is obvious before it is taken.

    &lt;x-amount-suggestion :bill="$bill" :suggestion="$s" />
--}}
@props(['bill', 'suggestion'])
<div class="rounded-[30px] bg-white dark:bg-slate-800 p-5">
    <div class="flex items-start gap-3">
        <div class="w-[42px] h-[42px] rounded-full bg-amber-500 text-slate-900 flex items-center justify-center shrink-0">
            <span class="material-icons-round text-[20px]">mark_email_read</span>
        </div>

        <div class="flex-1 min-w-0">
            <div class="text-base font-medium text-gray-900 dark:text-white">
                {{ __('messages.suggested_amount', [
                    'amount' => money($suggestion->amount, $bill->currency_code),
                ]) }}
            </div>
            <div class="text-sm text-gray-500 dark:text-slate-400 mt-0.5 truncate">
                {{ $suggestion->from_address }}
                @if($suggestion->email_date) · {{ $suggestion->email_date->translatedFormat('j M Y') }} @endif
            </div>
            @if($suggestion->subject)
                <div class="text-sm text-gray-500 dark:text-slate-400 truncate">{{ $suggestion->subject }}</div>
            @endif
            @if($suggestion->excerpt)
                {{-- The matched fragment: this is what makes a bad regex visible. --}}
                <div class="mt-2 text-sm leading-relaxed text-gray-500 dark:text-slate-400
                            bg-gray-100 dark:bg-slate-700 rounded-2xl px-3 py-2">
                    …{{ $suggestion->excerpt }}…
                </div>
            @endif

            <div class="flex gap-2 mt-3">
                <form method="POST" action="{{ route('bills.suggestions.accept', [$bill, $suggestion]) }}">
                    @csrf
                    <x-btn variant="success" type="submit">
                        {{ __('messages.accept_amount') }}
                    </x-btn>
                </form>
                <form method="POST" action="{{ route('bills.suggestions.reject', [$bill, $suggestion]) }}">
                    @csrf
                    <x-btn variant="ghost" type="submit">
                        {{ __('messages.dismiss') }}
                    </x-btn>
                </form>
            </div>
        </div>
    </div>
</div>
