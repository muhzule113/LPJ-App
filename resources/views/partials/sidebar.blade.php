<aside x-show="sidebarOpen || window.innerWidth >= 1024" x-cloak class="fixed inset-y-0 left-0 z-40 w-72 shrink-0 -translate-x-full bg-[var(--sidebar-bg)] text-white shadow-xl transition-transform lg:static lg:w-20 lg:translate-x-0 xl:w-72" :class="sidebarOpen ? 'translate-x-0' : ''" aria-label="Navigasi utama">
    <div class="flex h-full flex-col">
        <div class="flex items-center gap-3 border-b border-white/10 px-6 py-6 lg:justify-center lg:px-2 xl:justify-start xl:px-6">
            <div class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-cyan-300 via-sky-500 to-blue-700 font-bold text-white">LP</div>
            <div class="min-w-0 lg:hidden xl:block"><p class="truncate text-sm font-semibold">{{ $organization->short_name ?: $organization->name }}</p><p class="text-xs text-slate-400">Sistem LPJ</p></div>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5 text-sm lg:px-2 xl:px-3">
            @php($links = [['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => '⌂'], ['route' => 'lpj.index', 'label' => 'LPJ', 'icon' => '▣'], ['route' => 'approvals.index', 'label' => 'Persetujuan', 'icon' => '✓'], ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => '◫'], ['route' => 'masters.index', 'label' => 'Master Data', 'icon' => '⚙'], ['route' => 'users.index', 'label' => 'Pengguna & Akses', 'icon' => '♙'], ['route' => 'audit.index', 'label' => 'Audit Log', 'icon' => '◌'], ['route' => 'settings.organization.edit', 'label' => 'Pengaturan', 'icon' => '⚒']])
            @foreach ($links as $link)
                @if (\Illuminate\Support\Facades\Route::has($link['route']) && ($link['route'] !== 'users.index' || auth()->user()->hasPermission('users.manage')) && ($link['route'] !== 'settings.organization.edit' || auth()->user()->hasPermission('settings.manage')) && ($link['route'] !== 'audit.index' || auth()->user()->hasPermission('audit.view')))
                    <a href="{{ route($link['route']) }}" title="{{ $link['label'] }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-3 transition hover:bg-white/10 lg:justify-center lg:px-0 xl:justify-start xl:px-3 {{ request()->routeIs($link['route'].'*') ? 'border-l-4 border-cyan-300 bg-[var(--sidebar-surface)] text-white' : 'text-slate-300' }}">
                        <span class="grid h-6 w-6 place-items-center text-lg text-cyan-300" aria-hidden="true">{{ $link['icon'] }}</span><span class="lg:hidden xl:inline">{{ $link['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            <a href="{{ route('profile.edit') }}" title="Profil & keamanan" class="flex items-center gap-3 rounded-xl p-2 hover:bg-white/10 lg:justify-center xl:justify-start">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-cyan-600 font-semibold">{{ str($user->name ?? auth()->user()->name)->substr(0, 1)->upper() }}</span>
                <span class="min-w-0 lg:hidden xl:block"><span class="block truncate text-sm font-medium">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-slate-400">{{ auth()->user()->roles->first()?->label }}</span></span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" title="Keluar" aria-label="Keluar" class="flex min-h-11 w-full items-center justify-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-300 transition hover:bg-white/10 hover:text-white xl:justify-start">
                    <span class="grid h-6 w-6 place-items-center text-lg text-cyan-300" aria-hidden="true">↪</span><span class="lg:hidden xl:inline">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
<div x-show="sidebarOpen" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" @click="sidebarOpen=false"></div>
