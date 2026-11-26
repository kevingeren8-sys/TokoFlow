@props(['value'])

<span {{ $attributes->class('text-nowrap') }}>Rp {{ number_format((int) $value, 0, ',', '.') }}</span>
