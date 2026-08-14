<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Verifikasi LPJ</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">
    <main class="mx-auto flex min-h-screen max-w-xl items-center justify-center p-6">
        <section class="w-full rounded-3xl border border-slate-200 bg-white p-8 shadow-xl sm:p-10">
            <div class="flex items-center gap-3">
                <div class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br from-cyan-400 to-blue-700 font-bold text-white">LP</div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Verifikasi dokumen</p>
                    <p class="font-semibold">{{ data_get($snapshot, 'organization.name', 'Instansi') }}</p>
                </div>
            </div>

            @if($valid)
                <div class="mt-8 rounded-2xl bg-emerald-50 p-5 text-emerald-900">
                    <p class="text-sm font-semibold">✓ Dokumen valid dan QR aktif</p>
                    <p class="mt-1 text-sm">Metadata berikut berasal dari snapshot dokumen final.</p>
                </div>
                <dl class="mt-6 space-y-4 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Nomor LPJ</dt><dd class="text-right font-semibold">{{ data_get($snapshot, 'identity.official_number', '—') }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Judul</dt><dd class="text-right font-semibold">{{ data_get($snapshot, 'identity.title', '—') }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Versi</dt><dd class="text-right font-semibold">{{ data_get($snapshot, 'version_number', '—') }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Status</dt><dd class="text-right font-semibold">Disetujui</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Tanggal persetujuan</dt><dd class="text-right font-semibold">{{ filled(data_get($snapshot, 'identity.approved_at')) ? \Carbon\Carbon::parse(data_get($snapshot, 'identity.approved_at'))->format('d/m/Y H:i') : '—' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Tanggal terbit</dt><dd class="text-right font-semibold">{{ filled(data_get($snapshot, 'published_at')) ? \Carbon\Carbon::parse(data_get($snapshot, 'published_at'))->format('d/m/Y H:i') : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Checksum SHA-256</dt><dd class="mt-1 break-all rounded-xl bg-slate-50 p-3 font-mono text-xs">{{ $record->version->checksum_sha256 }}</dd></div>
                </dl>
                <p class="mt-6 text-xs text-slate-500">Halaman ini hanya menampilkan metadata minimum. Rincian keuangan, lampiran, dan file PDF tidak tersedia secara publik.</p>
            @else
                <div class="mt-10 text-center">
                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-red-100 text-2xl text-red-700">!</div>
                    <h1 class="mt-5 text-2xl font-bold">Dokumen tidak dapat diverifikasi</h1>
                    <p class="mt-2 text-sm text-slate-500">Token tidak ditemukan, sudah dicabut, atau tidak lagi aktif.</p>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
