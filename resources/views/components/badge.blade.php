{{--
    Status pill. Tones map 1:1 to the app's status vocabulary — do not invent a
    new tone; if you need another meaning, add an icon instead.

    &lt;x-badge tone="overdue">{{ __('messages.overdue') }}&lt;/x-badge>
--}}
@props(['tone' => 'neutral'])
@php
    // Only supply a display utility when the caller hasn't. Several badges are
    // `hidden md:inline-flex`; baking in `inline-flex` would collide at equal
    // specificity and the winner would depend on stylesheet order.
    $incoming = (string) $attributes->get('class');
    $callerSetsDisplay = (bool) preg_match('/(?:^|\s)(hidden|inline-flex|flex|block|inline-block|inline|grid)(?:\s|$)/', $incoming);

    $toneClass = match ($tone) {
        // Red and green are signals only: late, and done. Everything that is
        // simply on its way stays neutral.
        'brand', 'partial' => 'bg-amber-500 text-slate-900',
        'overdue'  => 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300',
        'soon'     => 'bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-400',
        'paid'     => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400',
        default    => 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300',
    };
@endphp
<span {{ $attributes->class([
    'items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap',
    'inline-flex' => ! $callerSetsDisplay,
    $toneClass,
]) }}>
    {{ $slot }}
</span>
