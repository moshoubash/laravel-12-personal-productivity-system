@props(['status' => null])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-teal/10 px-4 py-3 text-sm font-medium text-teal dark:text-teal']) }}>
        {{ $status }}
    </div>
@endif
