{{-- // HALAMAN CETAK / SIMPAN PDF LAPORAN REKAP ABSENSI // --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekap Absensi</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px; font-size: 12px; }
        .header { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 4px 0 0; color: #4b5563; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .no-print { margin-bottom: 16px; }
        .btn { padding: 8px 14px; background: #0f172a; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .footer { margin-top: 32px; display: flex; justify-content: flex-end; }
        .sign { text-align: center; width: 220px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    {{-- // TOMBOL CETAK (HILANG SAAT PRINT) // --}}
    <div class="no-print">
        <button class="btn" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    {{-- // KOP LAPORAN ABSENSI // --}}
    <div class="header">
        <h1>Laporan Rekapitulasi Absensi Online</h1>
        <p>Kategori: {{ $categoryLabel }}</p>
        <p>Periode: {{ \Carbon\Carbon::parse($filters['start_date'])->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($filters['end_date'])->translatedFormat('d F Y') }}</p>
    </div>

    {{-- // RINGKASAN TOTAL // --}}
    <div class="meta">
        <div>Total Kehadiran: <strong>{{ $summary['total'] }}</strong> &bull; Tepat Waktu: <strong>{{ $summary['on_time'] }}</strong> &bull; Terlambat: <strong>{{ $summary['late'] }}</strong></div>
        <div>Dicetak: {{ now()->translatedFormat('d F Y H:i') }}</div>
    </div>

    {{-- // TABEL DATA REKAP // --}}
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Pegawai</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $row->date->format('d/m/Y') }}</td>
                    <td>{{ $row->user?->name }}</td>
                    <td>{{ $row->user?->categoryLabel() }}</td>
                    <td>{{ $row->location?->name ?? '-' }}</td>
                    <td>{{ $row->check_in_at?->format('H:i') ?? '-' }} ({{ $row->check_in_distance ?? '-' }}m)</td>
                    <td>{{ $row->check_out_at?->format('H:i') ?? '-' }}</td>
                    <td>
                        {{ $row->checkInStatusLabel() }}
                        @if($row->late_minutes > 0) ({{ $row->late_minutes }} mnt) @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding: 18px;">Tidak ada data absensi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- // AREA TANDA TANGAN // --}}
    <div class="footer">
        <div class="sign">
            <div>{{ now()->translatedFormat('d F Y') }}</div>
            <div style="margin-top: 4px;">Mengetahui, Admin</div>
            <div style="margin-top: 64px; font-weight: bold;">( _______________________ )</div>
        </div>
    </div>
</body>
</html>
