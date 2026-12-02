<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pendapatan - GOR Arena Nusantara</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 2px solid #064E3B; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #064E3B; margin: 0; }
        .subtitle { font-size: 11px; color: #64748b; margin-top: 3px; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .summary-table td { border: 1px solid #e2e8f0; padding: 10px; background: #f8fafc; width: 33.33%; }
        .summary-label { font-size: 10px; color: #64748b; text-transform: uppercase; }
        .summary-val { font-size: 14px; font-weight: bold; color: #0f172a; margin-top: 4px; }
        h3 { font-size: 12px; color: #064E3B; margin: 16px 0 8px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #064E3B; color: #ffffff; text-align: left; padding: 7px 8px; font-size: 10px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; font-size: 10px; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right; }
        .capitalize { text-transform: capitalize; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">GOR Arena Nusantara — Rekap Pendapatan</p>
        <p class="subtitle">
            Periode: {{ \Carbon\Carbon::parse($start)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($end)->translatedFormat('d M Y') }}
            &bull; Dicetak: {{ \Carbon\Carbon::now()->translatedFormat('d M Y H:i') }}
        </p>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total Pendapatan</div>
                <div class="summary-val">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Total Transaksi (Dibayar &amp; Selesai)</div>
                <div class="summary-val">{{ $totalTransaksi }} Transaksi</div>
            </td>
            <td>
                <div class="summary-label">Rata-rata per Transaksi</div>
                <div class="summary-val">Rp {{ number_format($rataRataTransaksi, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <h3>Ringkasan Pendapatan per Lapangan</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Lapangan</th>
                <th>Jenis</th>
                <th class="text-right">Transaksi</th>
                <th class="text-right">Total Jam</th>
                <th class="text-right">Total Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pendapatanPerLapangan as $row)
                <tr>
                    <td>{{ $row['nama'] }}</td>
                    <td class="capitalize">{{ $row['jenis'] }}</td>
                    <td class="text-right">{{ $row['jumlah_transaksi'] }}</td>
                    <td class="text-right">{{ $row['total_jam'] }} jam</td>
                    <td class="text-right">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center; color:#64748b;">Tidak ada data pendapatan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h3>Rincian Transaksi</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal &amp; Jam</th>
                <th>Lapangan</th>
                <th>Penyewa</th>
                <th>Status</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bookings as $b)
                <tr>
                    <td>{{ $b->kode_booking }}</td>
                    <td>{{ \Carbon\Carbon::parse($b->tanggal)->translatedFormat('d M Y') }} ({{ substr($b->jam_mulai, 0, 5) }}-{{ substr($b->jam_selesai, 0, 5) }})</td>
                    <td>{{ optional($b->lapangan)->nama ?? '-' }}</td>
                    <td>{{ optional($b->penyewa)->nama ?? '-' }}</td>
                    <td class="capitalize">{{ $b->status }}</td>
                    <td class="text-right">Rp {{ number_format((int) $b->total_biaya, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#64748b;">Belum ada transaksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>