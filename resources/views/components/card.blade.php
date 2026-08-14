@props(['class' => ''])
<section {{ $attributes->merge(['class' => 'rounded-2xl border border-[var(--border)] bg-white shadow-[0_8px_24px_rgba(17,24,39,.06)] '.$class]) }}>{{ $slot }}</section>
