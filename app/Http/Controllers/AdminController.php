<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminController extends Controller
{
    public function lapangan(Request $request)
    {
        $jenisList = JenisLapangan::withCount('lapangans')->orderBy('nama')->get();

        $query = Lapangan::with(['jenis', 'tarifs'])->orderBy('id');

        if ($request->filled('jenis_id') && $request->jenis_id !== 'semua') {
            $query->where('jenis_id', $request->jenis_id);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhereHas('jenis', fn ($jq) => $jq->where('nama', 'like', "%{$search}%"));
            });
        }

        $lapangans = $query->get();

        $selectedId = $request->get('selected');
        $selectedLapangan = null;

        if ($selectedId) {
            $selectedLapangan = Lapangan::with(['jenis', 'tarifs'])->find($selectedId);
        }

        if (!$selectedLapangan) {
            $selectedLapangan = $lapangans->first() ?? Lapangan::with(['jenis', 'tarifs'])->first();
        }

        $tarifMap = [
            'weekday_non_lampu' => 0,
            'weekday_lampu' => 0,
            'weekend_non_lampu' => 0,
            'weekend_lampu' => 0,
        ];

        if ($selectedLapangan) {
            foreach ($selectedLapangan->tarifs as $t) {
                if ($t->tipe_hari === 'weekday' && (int) $t->pakai_lampu === 0) {
                    $tarifMap['weekday_non_lampu'] = (int) $t->harga_per_jam;
                } elseif ($t->tipe_hari === 'weekday' && (int) $t->pakai_lampu === 1) {
                    $tarifMap['weekday_lampu'] = (int) $t->harga_per_jam;
                } elseif ($t->tipe_hari === 'weekend' && (int) $t->pakai_lampu === 0) {
                    $tarifMap['weekend_non_lampu'] = (int) $t->harga_per_jam;
                } elseif ($t->tipe_hari === 'weekend' && (int) $t->pakai_lampu === 1) {
                    $tarifMap['weekend_lampu'] = (int) $t->harga_per_jam;
                }
            }
        }
        $totalSemuaLapangan = Lapangan::count();

        return view('admin.lapangan', compact(
            'jenisList',
            'lapangans',
            'selectedLapangan',
            'tarifMap',
            'totalSemuaLapangan'
        ));
    }

    public function storeJenis(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', 'unique:jenis_lapangan,nama'],
        ], [
            'nama.required' => 'Nama jenis lapangan wajib diisi.',
            'nama.unique' => 'Jenis lapangan tersebut sudah ada.',
        ]);

        $jenis = JenisLapangan::create([
            'nama' => strtolower(trim($validated['nama'])),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Menambah jenis lapangan: {$jenis->nama}",
            'waktu' => now(),
        ]);

        return redirect()->route('admin.lapangan')->with('success', 'Jenis lapangan berhasil ditambahkan.');
    }

    public function storeLapangan(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'jenis_id' => ['required', 'exists:jenis_lapangan,id'],
            'status' => ['required', 'in:aktif,perawatan,nonaktif'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i'],
            'jam_mulai_lampu' => ['required', 'date_format:H:i'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tarif_weekday_non_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekday_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekend_non_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekend_lampu' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $gambarPath = null;
            if ($request->hasFile('gambar')) {
                $gambarPath = $request->file('gambar')->store('lapangan', 'public');
            }

            $lapangan = Lapangan::create([
                'nama' => $validated['nama'],
                'jenis_id' => $validated['jenis_id'],
                'gambar' => $gambarPath,
                'jam_buka' => $validated['jam_buka'] . ':00',
                'jam_tutup' => $validated['jam_tutup'] . ':00',
                'jam_mulai_lampu' => $validated['jam_mulai_lampu'] . ':00',
                'status' => $validated['status'],
            ]);

            $this->syncTarif($lapangan->id, $validated);

            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'kelola_data',
                'booking_id' => null,
                'keterangan' => "Menambah lapangan baru: {$lapangan->nama}",
                'waktu' => now(),
            ]);
        });

        return redirect()->route('admin.lapangan')->with('success', 'Lapangan baru & tarif berhasil disimpan.');
    }

    public function updateLapangan(Request $request, $id)
    {
        $lapangan = Lapangan::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'jenis_id' => ['required', 'exists:jenis_lapangan,id'],
            'status' => ['required', 'in:aktif,perawatan,nonaktif'],
            'jam_buka' => ['nullable', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'date_format:H:i'],
            'jam_mulai_lampu' => ['nullable', 'date_format:H:i'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tarif_weekday_non_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekday_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekend_non_lampu' => ['required', 'integer', 'min:0'],
            'tarif_weekend_lampu' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $validated, $lapangan) {
            $gambarPath = $lapangan->gambar;
            if ($request->hasFile('gambar')) {
                if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                    Storage::disk('public')->delete($gambarPath);
                }
                $gambarPath = $request->file('gambar')->store('lapangan', 'public');
            }

            $lapangan->update([
                'nama' => $validated['nama'],
                'jenis_id' => $validated['jenis_id'],
                'gambar' => $gambarPath,
                'jam_buka' => !empty($validated['jam_buka']) ? $validated['jam_buka'] . ':00' : $lapangan->jam_buka,
                'jam_tutup' => !empty($validated['jam_tutup']) ? $validated['jam_tutup'] . ':00' : $lapangan->jam_tutup,
                'jam_mulai_lampu' => !empty($validated['jam_mulai_lampu']) ? $validated['jam_mulai_lampu'] . ':00' : $lapangan->jam_mulai_lampu,
                'status' => $validated['status'],
            ]);

            $this->syncTarif($lapangan->id, $validated);

            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'kelola_data',
                'booking_id' => null,
                'keterangan' => "Memperbarui data & tarif lapangan: {$lapangan->nama}",
                'waktu' => now(),
            ]);
        });

        return redirect()->route('admin.lapangan', ['selected' => $lapangan->id])
            ->with('success', 'Perubahan lapangan & tarif berhasil disimpan.');
    }

        private function syncTarif(int $lapanganId, array $validated): void
    {
        $rows = [
            [
                'tipe_hari' => 'weekday',
                'pakai_lampu' => 0,
                'harga_per_jam' => (int) $validated['tarif_weekday_non_lampu'],
            ],
            [
                'tipe_hari' => 'weekday',
                'pakai_lampu' => 1,
                'harga_per_jam' => (int) $validated['tarif_weekday_lampu'],
            ],
            [
                'tipe_hari' => 'weekend',
                'pakai_lampu' => 0,
                'harga_per_jam' => (int) $validated['tarif_weekend_non_lampu'],
            ],
            [
                'tipe_hari' => 'weekend',
                'pakai_lampu' => 1,
                'harga_per_jam' => (int) $validated['tarif_weekend_lampu'],
            ],
        ];

        foreach ($rows as $row) {
            Tarif::updateOrInsert(
                [
                    'lapangan_id' => $lapanganId,
                    'tipe_hari' => $row['tipe_hari'],
                    'pakai_lampu' => $row['pakai_lampu'],
                ],
                [
                    'harga_per_jam' => $row['harga_per_jam'],
                ]
            );
        }
    }

    public function users(Request $request)
    {
        $counts = [
            'semua' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'petugas' => User::where('role', 'petugas')->count(),
            'penyewa' => User::where('role', 'penyewa')->count(),
        ];

        $query = User::orderBy('id');

        $activeRole = $request->get('role', 'semua');
        if (in_array($activeRole, ['admin', 'petugas', 'penyewa'], true)) {
            $query->where('role', $activeRole);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $users = $query->get();

        return view('admin.users', compact('users', 'counts', 'activeRole'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'no_hp' => ['required', 'string', 'max:15'],
            'role' => ['required', 'in:admin,petugas,penyewa'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau underscore (_).',
            'username.unique' => 'Username sudah digunakan.',
            'no_hp.required' => 'Nomor telepon wajib diisi.',
            'role.required' => 'Peran user wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'no_hp' => $validated['no_hp'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Menambah user baru: {$user->nama} (@{$user->username}, role: {$user->role})",
            'waktu' => now(),
        ]);

        return redirect()->route('admin.users', ['role' => $request->get('filter_role', 'semua')])
            ->with('success', 'Akun user berhasil ditambahkan.');
    }

    public function updateUser(Request $request, $id)
    {
        $targetUser = User::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,' . $targetUser->id],
            'no_hp' => ['required', 'string', 'max:15'],
            'role' => ['required', 'in:admin,petugas,penyewa'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'no_hp.required' => 'Nomor telepon wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $updateData = [
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'no_hp' => $validated['no_hp'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $targetUser->update($updateData);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Mengubah data user: {$targetUser->nama} (@{$targetUser->username}, role: {$targetUser->role})",
            'waktu' => now(),
        ]);

        return redirect()->route('admin.users', ['role' => $request->get('filter_role', 'semua')])
            ->with('success', 'Data user berhasil diperbarui.');
    }

    private function resolveRekapRange(Request $request): array
    {
        $periode = $request->get('periode', 'bulan_ini');
        $now = Carbon::now();

        if ($request->filled('dari') && $request->filled('sampai')) {
            $start = Carbon::parse($request->dari)->startOfDay();
            $end = Carbon::parse($request->sampai)->endOfDay();
            $periode = 'custom';
        } else {
            switch ($periode) {
                case '7_hari':
                    $start = $now->copy()->subDays(6)->startOfDay();
                    $end = $now->copy()->endOfDay();
                    break;
                case 'triwulan':
                    $start = $now->copy()->subMonths(3)->startOfDay();
                    $end = $now->copy()->endOfDay();
                    break;
                case 'bulan_ini':
                default:
                    $periode = 'bulan_ini';
                    $start = $now->copy()->startOfMonth();
                    $end = $now->copy()->endOfMonth();
                    break;
            }
        }

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end, $periode];
    }

    public function rekap(Request $request)
    {
        [$start, $end, $periode] = $this->resolveRekapRange($request);

        $lunasStatuses = ['dibayar', 'selesai'];

        $bookings = Booking::with(['penyewa', 'lapangan.jenis'])
            ->whereIn('status', $lunasStatuses)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->orderByDesc('id')
            ->get();

        $totalPendapatan = (int) $bookings->sum('total_biaya');
        $totalTransaksi = $bookings->count();
        $rataRataTransaksi = $totalTransaksi > 0 ? (int) round($totalPendapatan / $totalTransaksi) : 0;

        $daysDiff = max(1, $start->diffInDays($end) + 1);
        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($daysDiff - 1)->startOfDay();

        $prevPendapatan = (int) Booking::whereIn('status', $lunasStatuses)
            ->whereBetween('tanggal', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->sum('total_biaya');

        $persenPerubahan = null;
        if ($prevPendapatan > 0) {
            $persenPerubahan = round((($totalPendapatan - $prevPendapatan) / $prevPendapatan) * 100, 1);
        } elseif ($totalPendapatan > 0) {
            $persenPerubahan = 100.0;
        }

        // Pendapatan per jenis lapangan
        $jenisList = JenisLapangan::withCount('lapangans')->orderBy('nama')->get();
        $pendapatanPerJenis = $jenisList->map(function ($jenis) use ($bookings) {
            $nominal = (int) $bookings->filter(function ($b) use ($jenis) {
                return optional($b->lapangan)->jenis_id === $jenis->id;
            })->sum('total_biaya');

            return [
                'nama' => $jenis->nama,
                'jumlah_lapangan' => $jenis->lapangans_count,
                'total' => $nominal,
            ];
        })->filter(fn ($item) => $item['total'] > 0 || $item['jumlah_lapangan'] > 0)->values();

        // Pendapatan per lapangan
        $allLapangans = Lapangan::with('jenis')->orderBy('id')->get();
        $pendapatanPerLapangan = $allLapangans->map(function ($lap) use ($bookings) {
            $lapBookings = $bookings->where('lapangan_id', $lap->id);
            return [
                'nama' => $lap->nama,
                'jenis' => optional($lap->jenis)->nama ?? '-',
                'jumlah_transaksi' => $lapBookings->count(),
                'total_jam' => (int) $lapBookings->sum('durasi_jam'),
                'total' => (int) $lapBookings->sum('total_biaya'),
            ];
        })->sortByDesc('total')->values();

        return view('admin.rekap', compact(
            'bookings',
            'totalPendapatan',
            'totalTransaksi',
            'rataRataTransaksi',
            'persenPerubahan',
            'pendapatanPerJenis',
            'pendapatanPerLapangan',
            'start',
            'end',
            'periode'
        ));
    }

    private function buildAuditQuery(Request $request)
    {
        $query = AuditLog::with(['user', 'booking.lapangan'])
            ->orderByDesc('waktu')
            ->orderByDesc('id');

        $kategori = $request->get('kategori', 'semua');

        if ($kategori === 'lapangan') {
            $query->whereNull('booking_id')
                ->where(function ($q) {
                    $q->where('keterangan', 'like', '%lapangan%')
                      ->orWhere('keterangan', 'like', '%tarif%')
                      ->orWhere('keterangan', 'like', '%jenis%')
                      ->orWhere('keterangan', 'like', '%foto%');
                });
        } elseif ($kategori === 'booking') {
            $query->where(function ($q) {
                $q->whereNotNull('booking_id')
                  ->orWhere('keterangan', 'like', '%booking%');
            });
        } elseif ($kategori === 'user') {
            $query->whereNull('booking_id')
                ->where('keterangan', 'like', '%user%');
        } elseif ($kategori === 'autentikasi') {
            $query->whereNull('booking_id')
                ->where(function ($q) {
                    $q->where('keterangan', 'like', '%login%')
                      ->orWhere('keterangan', 'like', '%logout%')
                      ->orWhere('keterangan', 'like', '%masuk%')
                      ->orWhere('keterangan', 'like', '%keluar%');
                });
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('keterangan', 'like', "%{$search}%")
                  ->orWhere('aksi', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                  })
                  ->orWhereHas('booking', function ($bq) use ($search) {
                      $bq->where('kode_booking', 'like', "%{$search}%");
                  });
            });
        }

        return [$query, $kategori];
    }

    public function auditLog(Request $request)
    {
        [$query, $kategori] = $this->buildAuditQuery($request);

        $logs = $query->paginate(30)->withQueryString();
        $totalSemua = AuditLog::count();

        return view('admin.audit', compact('logs', 'kategori', 'totalSemua'));
    }

    public function updateJenis(Request $request, $id)
    {
        $jenis = JenisLapangan::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', 'unique:jenis_lapangan,nama,' . $jenis->id],
        ], [
            'nama.required' => 'Nama jenis lapangan wajib diisi.',
            'nama.unique' => 'Nama jenis lapangan tersebut sudah digunakan.',
        ]);

        $lama = $jenis->nama;
        $baru = strtolower(trim($validated['nama']));

        $jenis->update(['nama' => $baru]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Mengubah jenis lapangan dari '{$lama}' menjadi '{$baru}'",
            'waktu' => now(),
        ]);

        return redirect()->route('admin.lapangan')->with('success', 'Jenis lapangan berhasil diperbarui.');
    }

    public function deleteJenis($id)
    {
        $jenis = JenisLapangan::withCount('lapangans')->findOrFail($id);

        if ($jenis->lapangans_count > 0) {
            return redirect()->route('admin.lapangan')->withErrors([
                'jenis' => "Jenis '{$jenis->nama}' tidak dapat dihapus karena masih dipakai oleh {$jenis->lapangans_count} lapangan.",
            ]);
        }

        $nama = $jenis->nama;
        $jenis->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Menghapus jenis lapangan: {$nama}",
            'waktu' => now(),
        ]);

        return redirect()->route('admin.lapangan')->with('success', 'Jenis lapangan berhasil dihapus.');
    }

    public function exportRekapPdf(Request $request)
    {
        [$start, $end, $periode] = $this->resolveRekapRange($request);
        $lunasStatuses = ['dibayar', 'selesai'];

        $bookings = Booking::with(['penyewa', 'lapangan.jenis'])
            ->whereIn('status', $lunasStatuses)
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->orderByDesc('id')
            ->get();

        $totalPendapatan = (int) $bookings->sum('total_biaya');
        $totalTransaksi = $bookings->count();
        $rataRataTransaksi = $totalTransaksi > 0 ? (int) round($totalPendapatan / $totalTransaksi) : 0;

        $allLapangans = Lapangan::with('jenis')->orderBy('id')->get();
        $pendapatanPerLapangan = $allLapangans->map(function ($lap) use ($bookings) {
            $lapBookings = $bookings->where('lapangan_id', $lap->id);

            return [
                'nama' => $lap->nama,
                'jenis' => optional($lap->jenis)->nama ?? '-',
                'jumlah_transaksi' => $lapBookings->count(),
                'total_jam' => (int) $lapBookings->sum('durasi_jam'),
                'total' => (int) $lapBookings->sum('total_biaya'),
            ];
        })->sortByDesc('total')->values();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Mengekspor rekap pendapatan PDF ({$start->toDateString()} s/d {$end->toDateString()})",
            'waktu' => now(),
        ]);

        $filename = 'rekap-pendapatan-' . $start->format('Ymd') . '-' . $end->format('Ymd') . '.pdf';

        $pdf = Pdf::loadView('admin.pdf.rekap', compact(
            'bookings',
            'totalPendapatan',
            'totalTransaksi',
            'rataRataTransaksi',
            'pendapatanPerLapangan',
            'start',
            'end',
            'periode'
        ))->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function exportAuditPdf(Request $request)
    {
        [$query, $kategori] = $this->buildAuditQuery($request);
        $logs = $query->limit(500)->get();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => null,
            'keterangan' => "Mengekspor audit log PDF (kategori: {$kategori})",
            'waktu' => now(),
        ]);

        $filename = 'audit-log-' . Carbon::now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('admin.pdf.audit', compact(
            'logs',
            'kategori'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }
}