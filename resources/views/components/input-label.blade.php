@props(['value' => null])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-midnight-700 dark:text-cream/70 mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
