{{--
    One titled group of fields inside a form. The bill form used to be a single
    300-line column of 14 undifferentiated inputs; grouping is what makes it
    scannable.

    &lt;x-form-section :title="__('messages.section_basics')"
                    :hint="__('messages.section_basics_hint')"> … &lt;/x-form-section>
--}}
@props([
    'title' => null,
    'hint'  => null,
])
<x-card class="!rounded-[30px] space-y-4">
    @if($title)
        <div class="flex items-start gap-3 pb-1">
            <div class="min-w-0">
                <h2 class="text-xl font-medium tracking-[-0.03em] text-gray-900 dark:text-white">{{ $title }}</h2>
                @if($hint)
                    <p class="text-[0.9375rem] text-gray-500 dark:text-slate-400 mt-0.5">{{ $hint }}</p>
                @endif
            </div>
        </div>
    @endif
    {{ $slot }}
</x-card>
