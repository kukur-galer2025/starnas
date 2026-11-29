<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pembayaran STARNAS ASASI 2026</title>
    <style>
        @page { margin: 1.3cm 1cm 1.4cm 1cm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.6pt; color: #1f2937; }

        .kop { width: 100%; border-collapse: collapse; border-bottom: 3px solid #047857; margin-bottom: 10px; }
        .kop td { vertical-align: middle; padding: 0 0 8px 0; }
        .kop .logo img { height: 46px; }
        .kop h1 { margin: 0; font-size: 13pt; color: #064e3b; }
        .kop .sub { margin-top: 2px; font-size: 8pt; color: #475569; }
        .kop .info { text-align: right; font-size: 7.5pt; color: #475569; line-height: 1.5; }

        /* Ringkasan per status */
        table.ringkas { border-collapse: collapse; margin-bottom: 12px; }
        table.ringkas td, table.ringkas th { border: 1px solid #cbd5e1; padding: 4px 10px; }
        table.ringkas th { background: #047857; color: #fff; font-size: 7.5pt; text-align: center; }
        table.ringkas td.angka { text-align: center; }
        table.ringkas td.uang { text-align: right; white-space: nowrap; }
        table.ringkas tr.utama td { background: #ecfdf5; font-weight: bold; color: #065f46; }
        table.ringkas tr.semua td { background: #f1f5f9; font-weight: bold; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data th { background: #047857; color: #fff; font-size: 7pt; text-transform: uppercase; letter-spacing: .2px;
            padding: 5px 4px; border: 1px solid #047857; text-align: left; }
        table.data td { border: 1px solid #e2e8f0; padding: 4px; vertical-align: top; }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        table.data tr { page-break-inside: avoid; }
        .c { text-align: center !important; }
        .r { text-align: right !important; white-space: nowrap; }
        .kecil { color: #64748b; font-size: 6.6pt; }
        .st { font-weight: bold; }
        .st-verified { color: #15803d; }
        .st-pending { color: #b45309; }
        .st-rejected { color: #b91c1c; }

        table.data tfoot td { font-weight: bold; padding: 6px 4px; border: 1px solid #cbd5e1; }
        table.data tfoot tr.verif td { background: #ecfdf5; color: #065f46; }
        table.data tfoot tr.semua td { background: #f1f5f9; }

        .kaki { position: fixed; bottom: -0.9cm; left: 0; right: 0; font-size: 6.8pt; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="kaki">Dokumen rahasia &mdash; dibuat otomatis oleh Sistem Administrasi STARNAS ASASI &amp; ICoABCD 2026</div>

    <table class="kop">
        <tr>
            <td class="logo" style="width: 60px;">@if($logoUrl)<img src="{{ $logoUrl }}" alt="Logo">@endif</td>
            <td>
                <h1>DATA PEMBAYARAN PESERTA</h1>
                <div class="sub">STARNAS ASASI &amp; ICoABCD 2026 &middot; 1&ndash;2 Desember 2026, Yogyakarta</div>
            </td>
            <td class="info">
                @foreach($info as $baris){{ $baris }}<br>@endforeach
                {{ $payments->count() }} data pembayaran
            </td>
        </tr>
    </table>

    <table class="ringkas">
        <tr><th>Ringkasan</th><th>Jumlah</th><th>Total Nominal</th></tr>
        @foreach(['verified', 'pending', 'rejected'] as $kode)
            @php $label = \App\Models\Pembayaran::STATUS[$kode]; @endphp
            <tr class="{{ $kode === 'verified' ? 'utama' : '' }}">
                <td>{{ $kode === 'verified' ? 'Terverifikasi (uang masuk)' : ($kode === 'pending' ? 'Menunggu verifikasi' : $label) }}</td>
                <td class="angka">{{ $ringkasan[$label]['jumlah'] }}</td>
                <td class="uang">Rp {{ number_format($ringkasan[$label]['total'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="semua">
            <td>Total semua</td>
            <td class="angka">{{ $ringkasan['Semua']['jumlah'] }}</td>
            <td class="uang">Rp {{ number_format($ringkasan['Semua']['total'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="c" style="width: 3%;">No</th>
                <th style="width: 8%;">Tgl Upload</th>
                <th style="width: 19%;">Peserta</th>
                <th style="width: 13%;">Institusi</th>
                <th style="width: 13%;">Kategori</th>
                <th style="width: 21%;">Abstrak</th>
                <th class="r" style="width: 9%;">Nominal</th>
                <th style="width: 7%;">Status</th>
                <th style="width: 7%;">Tgl Verifikasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $i => $p)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $p->created_at?->format('d/m/Y') }}<br><span class="kecil">{{ $p->created_at?->format('H:i') }}</span></td>
                    <td>
                        <strong>{{ $p->user->nama_lengkap ?? '-' }}</strong><br>
                        <span class="kecil">{{ $p->user->email ?? '' }}@if($p->user?->nomor_handphone)<br>{{ $p->user->nomor_handphone }}@endif</span>
                    </td>
                    <td>{{ $p->user->institusi ?? '-' }}</td>
                    <td>
                        {{ $p->labelKategori() }}
                        @if($p->nomor_anggota_asasi)<br><span class="kecil">No. anggota: {{ $p->nomor_anggota_asasi }}</span>@endif
                    </td>
                    <td>
                        @if($p->abstrak)
                            <span class="kecil">{{ \App\Support\Verifikasi::idNaskah($p->abstrak->id) }}</span><br>{{ \Illuminate\Support\Str::limit($p->abstrak->judul_abstrak, 110) }}
                        @else
                            <span class="kecil">{{ $p->isPemakalah() ? '(tidak terkait abstrak)' : '-' }}</span>
                        @endif
                    </td>
                    <td class="r">Rp {{ number_format($p->nominal, 0, ',', '.') }}</td>
                    <td><span class="st st-{{ $p->status }}">{{ $p->labelStatus() }}</span></td>
                    <td>{{ $p->status === 'verified' ? $p->updated_at?->format('d/m/Y') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="c" style="padding: 18px;">Tidak ada data pembayaran.</td></tr>
            @endforelse
        </tbody>
        @if($payments->count())
            <tfoot>
                <tr class="verif">
                    <td colspan="6" class="r">TOTAL TERVERIFIKASI (uang masuk) &mdash; {{ $ringkasan['Terverifikasi']['jumlah'] }} data</td>
                    <td class="r">Rp {{ number_format($ringkasan['Terverifikasi']['total'], 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                </tr>
                <tr class="semua">
                    <td colspan="6" class="r">TOTAL SEMUA STATUS &mdash; {{ $ringkasan['Semua']['jumlah'] }} data</td>
                    <td class="r">Rp {{ number_format($ringkasan['Semua']['total'], 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- Nomor halaman --}}
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $pdf->page_text($pdf->get_width() - 110, $pdf->get_height() - 28, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.58, 0.64, 0.72]);
        }
    </script>
</body>
</html>
