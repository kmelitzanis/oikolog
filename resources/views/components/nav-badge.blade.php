@props(['count' => 0])
@if($count > 0)
    @php $label = trans_choice('messages.overdue_count', $count, ['count' => $count]); @endphp
    <span {{ $attributes->class('min-w-5 h-5 px-1 inline-flex items-center justify-center rounded-full bg-red-600 text-white text-xs font-semibold leading-none') }}
          title="{{ $label }}" aria-label="{{ $label }}">{{ $count > 99 ? '99+' : $count }}</span>
@endif
