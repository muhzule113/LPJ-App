<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #17202E; font-size: 10px; line-height: 1.45; }
        .header { border-bottom: 3px solid {{ $snapshot['organization']['primary_color'] ?? '#078BD2' }}; padding-bottom: 10px; margin-bottom: 18px; }
        .logo { max-width: 90px; max-height: 58px; object-fit: contain; float: left; margin-right: 12px; }
        .brand { color: {{ $snapshot['organization']['primary_color'] ?? '#078BD2' }}; font-size: 18px; font-weight: bold; }
        .muted { color: #64748b; }
        .title { font-size: 20px; font-weight: bold; margin: 4px 0 0; }
        .section { margin: 16px 0; }
        .section h2 { font-size: 13px; border-bottom: 1px solid #CBD5E1; padding-bottom: 5px; color: #0756C9; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #CBD5E1; padding: 5px; vertical-align: top; }
        .grid th { background: #F1F5F9; text-align: left; }
        .right { text-align: right; }
        .watermark { position: fixed; top: 45%; left: 25%; font-size: 54px; color: rgba(195, 54, 54, .12); transform: rotate(-25deg); }
        .qr { float: right; width: 100px; }
        .small { font-size: 8px; }
        .approval { margin-top: 30px; width: 100%; border-collapse: collapse; }
        .approval td { width: 33%; text-align: center; vertical-align: top; padding: 8px; }
        .avoid { page-break-inside: avoid; }
    </style>
</head>
<body>
    @if (($snapshot['identity']['status'] ?? '') !== 'approved')
        <div class="watermark">DRAFT</div>
    @endif

    @php($verification = collect($snapshot['approval'] ?? [])->firstWhere('type', 'verification'))
    @php($approval = collect($snapshot['approval'] ?? [])->firstWhere('type', 'approval'))
    <div class="header">
        @if ($logoDataUri)
            <img class="logo" src="{{ $logoDataUri }}" alt="Logo instansi">
        @endif
        <div class="brand">{{ $snapshot['organization']['name'] ?? 'Instansi' }}</div>
        <div class="muted">{{ $snapshot['organization']['address'] ?? '' }} · {{ $snapshot['organization']['phone'] ?? '' }}</div>
        <div class="title">LAPORAN PERTANGGUNGJAWABAN KEGIATAN</div>
        <div class="muted">{{ $snapshot['identity']['official_number'] ?: $snapshot['identity']['draft_number'] }}</div>
    </div>

    <table class="grid">
        <tr>
            <th width="22%">Judul kegiatan</th><td>{{ $snapshot['identity']['title'] }}</td>
            <th width="22%">Unit</th><td>{{ $snapshot['unit']['name'] }}</td>
        </tr>
        <tr>
            <th>Program/kegiatan</th><td>{{ $snapshot['activity']['program'] ?? '—' }} {{ isset($snapshot['activity']['name']) ? '· '.$snapshot['activity']['name'] : '' }}</td>
            <th>Periode</th><td>{{ $snapshot['identity']['starts_at'] }} – {{ $snapshot['identity']['ends_at'] }}</td>
        </tr>
        <tr>
            <th>PIC</th><td>{{ $snapshot['people']['responsible'] }}</td>
            <th>Versi</th><td>{{ $snapshot['version_number'] }}</td>
        </tr>
    </table>

    @foreach ($snapshot['sections'] ?? [] as $section)
        @php($sectionValue = $section['value'] ?? null)
        <div class="section avoid">
            <h2>{{ $section['title'] }}</h2>
            @if (is_string($sectionValue))
                {!! $sectionValue ?: '<span class="muted">Belum diisi.</span>' !!}
            @elseif (is_scalar($sectionValue))
                {{ $sectionValue }}
            @else
                {{ json_encode($sectionValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
            @endif
        </div>
    @endforeach

    <div class="section avoid">
        <h2>Anggaran vs Realisasi</h2>
        <table class="grid">
            <tr><th>Kategori</th><th>Uraian</th><th>Volume</th><th class="right">Harga</th><th class="right">Subtotal</th></tr>
            @foreach ($snapshot['budget'] ?? [] as $item)
                <tr>
                    <td>{{ $item['category'] }}</td><td>{{ $item['description'] }}</td><td>{{ $item['volume'] }} {{ $item['unit'] }}</td>
                    <td class="right">{{ \App\Domain\Support\MoneyFormatter::rupiah($item['unit_price']) }}</td>
                    <td class="right">{{ \App\Domain\Support\MoneyFormatter::rupiah($item['subtotal']) }}</td>
                </tr>
            @endforeach
            <tr><th colspan="4" class="right">Total anggaran</th><th class="right">{{ \App\Domain\Support\MoneyFormatter::rupiah($snapshot['financial_totals']['budget']) }}</th></tr>
        </table>
    </div>

    <div class="section avoid">
        <h2>Transaksi</h2>
        <table class="grid">
            <tr><th>Tanggal</th><th>No. bukti</th><th>Penerima</th><th>Uraian</th><th class="right">Netto</th></tr>
            @foreach ($snapshot['transactions'] ?? [] as $transaction)
                <tr>
                    <td>{{ $transaction['date'] }}</td><td>{{ $transaction['receipt_number'] ?: '—' }}</td><td>{{ $transaction['payee'] }}</td><td>{{ $transaction['description'] }}</td>
                    <td class="right">{{ \App\Domain\Support\MoneyFormatter::rupiah($transaction['net']) }}</td>
                </tr>
            @endforeach
            <tr><th colspan="4" class="right">Total realisasi</th><th class="right">{{ \App\Domain\Support\MoneyFormatter::rupiah($snapshot['financial_totals']['realization']) }}</th></tr>
        </table>
    </div>

    <div class="section avoid">
        <h2>Lampiran</h2>
        <ul>
            @foreach ($snapshot['attachments'] ?? [] as $attachment)
                <li>{{ $attachment['title'] }} — {{ $attachment['file_name'] }}</li>
            @endforeach
            @foreach ($snapshot['documentations'] ?? [] as $documentation)
                <li>Dokumentasi: {{ $documentation['caption'] }} — {{ $documentation['file_name'] }}</li>
            @endforeach
        </ul>
    </div>

    <table class="approval">
        <tr>
            <td>Pembuat LPJ<br><br><br><strong>{{ $snapshot['people']['creator'] }}</strong></td>
            <td>Verifikator<br><br><br><strong>{{ $verification['acted_by'] ?? 'Belum dicatat' }}</strong><br><span class="small">{{ $verification['acted_at'] ?? '' }}</span></td>
            <td>Approver<br><br><br><strong>{{ $approval['acted_by'] ?? 'Belum dicatat' }}</strong><br><span class="small">{{ $approval['acted_at'] ?? '' }}</span></td>
        </tr>
    </table>

    @if (! empty($snapshot['verification_qr_svg']))
        <div style="margin-top: 12px">
            <div class="qr">{!! $snapshot['verification_qr_svg'] !!}</div>
            <p class="small">Checksum: {{ $checksum ?? 'tercantum pada metadata versi' }}<br>Versi {{ $snapshot['version_number'] }} · {{ $snapshot['published_at'] }}</p>
        </div>
    @else
        <p class="small muted">Dokumen draft — belum memiliki QR verifikasi resmi. Checksum snapshot: {{ $checksum ?? '—' }}</p>
    @endif

    @if (! empty($snapshot['organization']['document_footer']))
        <p class="small muted">{{ $snapshot['organization']['document_footer'] }}</p>
    @endif
</body>
</html>
