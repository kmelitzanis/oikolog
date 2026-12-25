{{--
    The amber top of a phone screen. It reaches under the status bar and the
    page's own padding; from lg up the page shows its own heading instead.
    Pages using it set @section('hero', '1') so the status bar turns amber too.
--}}
<div {{ $attributes->class('lg:hidden -mx-4 sm:-mx-6 -mt-[calc(1rem+env(safe-area-inset-top))] pt-[calc(1rem+env(safe-area-inset-top))] px-4 sm:px-6 pb-4 rounded-b-[34px] bg-amber-500 text-slate-900 flex flex-col gap-3') }}>
    {{ $slot }}
</div>
