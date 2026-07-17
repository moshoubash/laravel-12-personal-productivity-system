@props(['type' => 'submit', 'href' => null])

@if ($href)
    <a {{ $attributes->merge(['class' => 'btn-primary', 'href' => $href]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => $type, 'class' => 'btn-primary']) }}>
        {{ $slot }}
    </button>
@endif
