{{-- Previous and next with the page you are on: a phone has no room for a row
     of numbers, and nobody here has hundreds of pages. --}}
@if($paginator->hasPages())
    @php $step = 'w-11 h-11 rounded-full flex items-center justify-center bg-white dark:bg-slate-800 text-gray-900 dark:text-white'; @endphp
    <nav class="flex items-center justify-center gap-4" aria-label="{{ __('messages.pages') }}">
        @if($paginator->onFirstPage())<span class="{{ $step }} opacity-40" aria-hidden="true"><span class="material-icons-round">chevron_left</span></span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $step }}" aria-label="{{ __('messages.previous') }}"><span class="material-icons-round" aria-hidden="true">chevron_left</span></a>@endif
        <span class="text-[0.9375rem] text-gray-900 dark:text-white tabular-nums">{{ __('messages.page_of', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}</span>
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $step }}" aria-label="{{ __('messages.next') }}"><span class="material-icons-round" aria-hidden="true">chevron_right</span></a>@else<span class="{{ $step }} opacity-40" aria-hidden="true"><span class="material-icons-round">chevron_right</span></span>@endif
    </nav>
@endif
