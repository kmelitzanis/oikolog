{{-- A headline figure: the whole part first, cents and currency quieter. --}}
@props(['value', 'currency' => null, 'quiet' => 'opacity-60'])
@php [$whole, $rest] = preg_split('/(?=[.,]\d{2}\x{00A0})/u', money($value, $currency)) + [1 => '']; @endphp
<span {{ $attributes->class('font-normal tracking-[-0.05em] tabular-nums whitespace-nowrap') }}>{{ $whole }}<span class="{{ $quiet }}">{{ $rest }}</span></span>
