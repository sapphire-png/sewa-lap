<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Audit Log - GOR Arena Nusantara</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 20px; }
        .header { border-bottom: 2px solid #064E3B; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #064E3B; margin: 0; }
        .subtitle { font-size: 10px; color: #64748b; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #064E3B; color: #ffffff; text-align: left; padding: 6px 7px; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 6px 7px; font-size: 9px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .capitalize { text-transform: capitalize; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">GOR Arena Nusantara — Riwayat Audit Log</p>
        <p class="subtitle">
            Kategori: <span class="capitalize">{{ $kategori }}</span>
            &bull; Ditampilkan: {{ $logs->count() }} catatan
            &bull; Dicetak: {{ \Carbon\Carbon::now()->translatedFormat('d M Y H:i') }}
        </p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Aktor</th>
                <th>Peran</th>
                <th>Aksi</th>
                <th>Kode Booking</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->waktu ? \Carbon\Carbon::parse($log->waktu)->format('Y-m-d H:i:s') : '-' }}</td>
                    <td>{{ optional($log->user)->nama ?? 'Sistem' }}</td>
                    <td class="capitalize">{{ optional($log->user)->role ?? '-' }}</td>
                    <td>{{ $log->aksi }}</td>
                    <td>{{ optional($log->booking)->kode_booking ?? '-' }}</td>
                    <td>{{ $log->keterangan }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#64748b;">Belum ada catatan audit log.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>