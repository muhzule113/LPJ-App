@php($organization = app(\App\Domain\Organization\OrganizationContext::class)->current())
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? $organization->short_name ?? $organization->name }} · {{ $organization->name }}</title>
    <style>
        :root { --brand-primary: {{ $organization->settings?->primary_color ?? '#078BD2' }}; --brand-secondary: {{ $organization->settings?->secondary_color ?? '#0756C9' }}; --sidebar-bg:#121827; --sidebar-surface:#20283A; --page-bg:#F5F7FA; --surface:#fff; --border:#E3E8EF; --text-primary:#17202E; --text-secondary:#556070; }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[var(--page-bg)] text-[var(--text-primary)] antialiased" x-data="{ sidebarOpen: false }">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:shadow-lg">Lewati ke konten utama</a>
    <div class="min-h-screen lg:flex">
        @include('partials.sidebar')
        <div class="min-w-0 flex-1 lg:pl-0">
            @include('partials.topbar')
            <main id="main-content" class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
                @if (session('success')) <x-alert type="success" :message="session('success')" /> @endif
                @if (session('error')) <x-alert type="danger" :message="session('error')" /> @endif
                @if ($errors->any()) <x-alert type="danger" title="Periksa kembali input Anda" :message="$errors->first()" /> @endif
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
