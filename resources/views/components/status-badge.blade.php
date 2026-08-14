@props(['status'])
@php($status = $status instanceof \BackedEnum ? $status : \App\Enums\LpjStatus::tryFrom((string) $status))
@php($colors = ['slate' => 'bg-slate-100 text-slate-700', 'info' => 'bg-sky-100 text-sky-800', 'cyan' => 'bg-cyan-100 text-cyan-800', 'warning' => 'bg-amber-100 text-amber-900', 'teal' => 'bg-teal-100 text-teal-800', 'indigo' => 'bg-indigo-100 text-indigo-800', 'success' => 'bg-emerald-100 text-emerald-800', 'danger' => 'bg-red-100 text-red-800'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold '.$colors[$status?->color() ?? 'slate']]) }}><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $status?->label() ?? ucfirst((string) $status) }}</span>
