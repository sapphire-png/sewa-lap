<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PetugasController extends Controller
{
    private const STATUS_MENUNGGU = 'pending';
    private const STATUS_DIBAYAR = 'dibayar';
    private const STATUS_SELESAI = 'selesai';
    private const STATUS_BATAL = 'dibatalkan';

    public function jadwal(Request $request)
    {
        $lapangans = Lapangan::with(['jenis', 'tarifs'])->orderBy('id')->get();

        $selectedLapangan = null;
        if ($request->filled('lapangan_id')) {
            $selectedLapangan = $lapangans->firstWhere('id', (int) $request->lapangan_id);
        }
        if (!$selectedLapangan) {
            $selectedLapangan = $lapangans->firstWhere('status', 'aktif') ?? $lapangans->first();
        }

        $tanggalStr = $request->get('tanggal', Carbon::today()->toDateString());
        try {
            $tanggal = Carbon::parse($tanggalStr)->toDateString();
        } catch (\Throwable $e) {
            $tanggal = Carbon::today()->toDateString();
        }

        $isWeekend = in_array(Carbon::parse($tanggal)->dayOfWeekIso, [6, 7], true);
        $tipeHari = $isWeekend ? 'weekend' : 'weekday';

        $slots = [];
        $kosongCount = 0;
        $terisiCount = 0;
        $minTarif = 0;
        $maxTarif = 0;

        if ($selectedLapangan) {
            $jamBuka = (int) substr($selectedLapangan->jam_buka ?? '07:00:00', 0, 2);
            $jamTutup = (int) substr($selectedLapangan->jam_tutup ?? '23:00:00', 0, 2);
            $jamMulaiLampu = (int) substr($selectedLapangan->jam_mulai_lampu ?? '17:00:00', 0, 2);

            $bookings = Booking::with('penyewa')
                ->where('lapangan_id', $selectedLapangan->id)
                ->whereDate('tanggal', $tanggal)
                ->whereNotIn('status', [self::STATUS_BATAL])
                ->get();

            $tarifs = $selectedLapangan->tarifs;
            $minTarif = (int) ($tarifs->min('harga_per_jam') ?? 0);
            $maxTarif = (int) ($tarifs->max('harga_per_jam') ?? 0);

            for ($jam = $jamBuka; $jam < $jamTutup; $jam++) {
                $slotStart = sprintf('%02d:00:00', $jam);
                $slotEnd = sprintf('%02d:00:00', $jam + 1);
                $labelJam = sprintf('%02d:00 - %02d:00', $jam, $jam + 1);

                $pakaiLampu = $jam >= $jamMulaiLampu ? 1 : 0;
                $labelTarif = $isWeekend
                    ? ($pakaiLampu === 1 ? 'Weekend Malam' : 'Weekend Siang')
                    : ($pakaiLampu === 1 ? 'Prime Time' : 'Reguler');

                $tarifRow = $tarifs->first(function ($t) use ($tipeHari, $pakaiLampu) {
                    return $t->tipe_hari === $tipeHari && (int) $t->pakai_lampu === $pakaiLampu;
                });

                if (!$tarifRow) {
                    $tarifRow = $tarifs->firstWhere('tipe_hari', $tipeHari) ?? $tarifs->first();
                }

                $hargaSlot = (int) ($tarifRow->harga_per_jam ?? 0);

                $matchedBooking = $bookings->first(function ($b) use ($slotStart, $slotEnd) {
                    $bStart = substr((string) $b->jam_mulai, 0, 8);
                    $bEnd = substr((string) $b->jam_selesai, 0, 8);
                    return $bStart < $slotEnd && $bEnd > $slotStart;
                });

                if ($matchedBooking) {
                    $terisiCount++;
                } elseif ($selectedLapangan->status === 'aktif') {
                    $kosongCount++;
                }

                $slots[] = [
                    'jam_mulai' => sprintf('%02d:00', $jam),
                    'jam_selesai' => sprintf('%02d:00', $jam + 1),
                    'label_jam' => $labelJam,
                    'label_tarif' => $labelTarif,
                    'harga' => $hargaSlot,
                    'terisi' => !is_null($matchedBooking),
                    'tidak_tersedia' => $selectedLapangan->status !== 'aktif',
                    'booking' => $matchedBooking,
                ];
            }
        }

        return view('petugas.jadwal', compact(
            'lapangans',
            'selectedLapangan',
            'tanggal',
            'slots',
            'kosongCount',
            'terisiCount',
            'minTarif',
            'maxTarif'
        ));
    }

    public function daftarBooking(Request $request)
    {
        $counts = [
            'semua' => Booking::count(),
            'menunggu' => Booking::where('status', self::STATUS_MENUNGGU)->count(),
            'lunas' => Booking::where('status', self::STATUS_DIBAYAR)->count(),
            'selesai' => Booking::where('status', self::STATUS_SELESAI)->count(),
            'batal' => Booking::where('status', self::STATUS_BATAL)->count(),
        ];

        $tab = $request->get('status', 'semua');

        $query = Booking::with(['penyewa', 'lapangan.jenis'])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->orderByDesc('id');

        if ($tab === 'menunggu') {
            $query->where('status', self::STATUS_MENUNGGU);
        } elseif ($tab === 'lunas') {
            $query->where('status', self::STATUS_DIBAYAR);
        } elseif ($tab === 'selesai') {
            $query->where('status', self::STATUS_SELESAI);
        } elseif ($tab === 'batal') {
            $query->where('status', self::STATUS_BATAL);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('kode_booking', 'like', "%{$search}%")
                  ->orWhereHas('penyewa', function ($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                  })
                  ->orWhereHas('lapangan', function ($lq) use ($search) {
                      $lq->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        $bookings = $query->limit(50)->get();

        return view('petugas.booking', compact('bookings', 'counts', 'tab'));
    }

    public function konfirmasiBayar($id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== self::STATUS_MENUNGGU) {
            return back()->withErrors(['status' => 'Hanya booking berstatus pending yang dapat dikonfirmasi pembayarannya.']);
        }

        $booking->update([
            'status' => self::STATUS_DIBAYAR,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => $booking->id,
            'keterangan' => "Petugas mengonfirmasi pembayaran booking {$booking->kode_booking} (Rp " . number_format((int) $booking->total_biaya, 0, ',', '.') . ")",
            'waktu' => now(),
        ]);

        return back()->with('success', "Pembayaran booking {$booking->kode_booking} berhasil dikonfirmasi (Lunas).");
    }

    public function tandaiSelesai($id)
    {
        $booking = Booking::findOrFail($id);

        if (!in_array($booking->status, [self::STATUS_DIBAYAR, self::STATUS_MENUNGGU], true)) {
            return back()->withErrors(['status' => 'Booking tidak dapat ditandai selesai pada status saat ini.']);
        }

        $booking->update([
            'status' => self::STATUS_SELESAI,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => $booking->id,
            'keterangan' => "Petugas menandai booking {$booking->kode_booking} selesai",
            'waktu' => now(),
        ]);

        return back()->with('success', "Booking {$booking->kode_booking} ditandai selesai.");
    }

    public function batalBooking($id)
    {
        $booking = Booking::findOrFail($id);

        if (in_array($booking->status, [self::STATUS_SELESAI, self::STATUS_BATAL], true)) {
            return back()->withErrors(['status' => 'Booking yang sudah selesai atau dibatalkan tidak dapat diubah.']);
        }

        $booking->update([
            'status' => self::STATUS_BATAL,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => $booking->id,
            'keterangan' => "Petugas membatalkan booking {$booking->kode_booking}",
            'waktu' => now(),
        ]);

        return back()->with('success', "Booking {$booking->kode_booking} berhasil dibatalkan.");
    }

    private function hitungBiayaSlot(Lapangan $lapangan, string $tanggal, int $jamMulai, int $jamSelesai): int
    {
        $isWeekend = in_array(Carbon::parse($tanggal)->dayOfWeekIso, [6, 7], true);
        $tipeHari = $isWeekend ? 'weekend' : 'weekday';
        $jamMulaiLampu = (int) substr($lapangan->jam_mulai_lampu ?? '17:00:00', 0, 2);

        $tarifs = $lapangan->tarifs;
        $total = 0;

        for ($jam = $jamMulai; $jam < $jamSelesai; $jam++) {
            $pakaiLampu = $jam >= $jamMulaiLampu ? 1 : 0;

            $tarifRow = $tarifs->first(function ($t) use ($tipeHari, $pakaiLampu) {
                return $t->tipe_hari === $tipeHari && (int) $t->pakai_lampu === $pakaiLampu;
            });

            if (!$tarifRow) {
                $tarifRow = $tarifs->firstWhere('tipe_hari', $tipeHari) ?? $tarifs->first();
            }

            $total += (int) ($tarifRow->harga_per_jam ?? 0);
        }

        return $total;
    }

    public function createBooking(Request $request)
    {
        $penyewas = User::where('role', 'penyewa')->orderBy('nama')->get();
        $lapangans = Lapangan::with(['jenis', 'tarifs'])->where('status', 'aktif')->orderBy('id')->get();

        $selectedLapangan = null;
        if ($request->filled('lapangan_id')) {
            $selectedLapangan = $lapangans->firstWhere('id', (int) $request->lapangan_id);
        }
        if (!$selectedLapangan) {
            $selectedLapangan = $lapangans->first();
        }

        $tanggalStr = $request->get('tanggal', Carbon::today()->toDateString());
        try {
            $tanggal = Carbon::parse($tanggalStr)->toDateString();
        } catch (\Throwable $e) {
            $tanggal = Carbon::today()->toDateString();
        }

        $slotData = [];
        if ($selectedLapangan) {
            $jamBuka = (int) substr($selectedLapangan->jam_buka ?? '07:00:00', 0, 2);
            $jamTutup = (int) substr($selectedLapangan->jam_tutup ?? '23:00:00', 0, 2);

            $bookings = Booking::where('lapangan_id', $selectedLapangan->id)
                ->whereDate('tanggal', $tanggal)
                ->whereNotIn('status', [self::STATUS_BATAL])
                ->get();

            for ($jam = $jamBuka; $jam < $jamTutup; $jam++) {
                $slotStart = sprintf('%02d:00:00', $jam);
                $slotEnd = sprintf('%02d:00:00', $jam + 1);

                $terisi = $bookings->contains(function ($b) use ($slotStart, $slotEnd) {
                    $bStart = substr((string) $b->jam_mulai, 0, 8);
                    $bEnd = substr((string) $b->jam_selesai, 0, 8);
                    return $bStart < $slotEnd && $bEnd > $slotStart;
                });

                $hargaJam = $this->hitungBiayaSlot($selectedLapangan, $tanggal, $jam, $jam + 1);

                $slotData[] = [
                    'jam' => $jam,
                    'jam_mulai' => sprintf('%02d:00', $jam),
                    'jam_selesai' => sprintf('%02d:00', $jam + 1),
                    'label' => sprintf('%02d:00 - %02d:00', $jam, $jam + 1),
                    'harga' => $hargaJam,
                    'terisi' => $terisi,
                ];
            }
        }

        $preselectedJam = $request->get('jam_mulai');

        return view('petugas.create_booking', compact(
            'penyewas',
            'lapangans',
            'selectedLapangan',
            'tanggal',
            'slotData',
            'preselectedJam'
        ));
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'penyewa_id' => ['required', 'exists:users,id'],
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['required', 'integer', 'min:0', 'max:23'],
        ], [
            'penyewa_id.required' => 'Pilih akun penyewa terdaftar terlebih dahulu.',
            'penyewa_id.exists' => 'Akun penyewa tidak ditemukan.',
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'tanggal.required' => 'Tanggal main wajib diisi.',
            'slots.required' => 'Pilih minimal satu slot jam kosong.',
        ]);

        $penyewaId = (int) $validated['penyewa_id'];

        $jamDipilih = collect($validated['slots'])
            ->map(fn ($j) => (int) $j)
            ->sort()
            ->values();

        for ($i = 1; $i < $jamDipilih->count(); $i++) {
            if ($jamDipilih[$i] !== $jamDipilih[$i - 1] + 1) {
                return back()->withInput()->withErrors([
                    'slots' => 'Slot jam yang dipilih harus berurutan (misal: 11:00-12:00 dan 12:00-13:00).',
                ]);
            }
        }

        $jamMulaiInt = $jamDipilih->first();
        $jamSelesaiInt = $jamDipilih->last() + 1;
        $durasiJam = $jamSelesaiInt - $jamMulaiInt;

        $jamMulaiStr = sprintf('%02d:00:00', $jamMulaiInt);
        $jamSelesaiStr = sprintf('%02d:00:00', $jamSelesaiInt);
        $tanggalStr = Carbon::parse($validated['tanggal'])->toDateString();

        $lapangan = Lapangan::with('tarifs')->findOrFail($validated['lapangan_id']);

        if ($lapangan->status !== 'aktif') {
            return back()->withInput()->withErrors([
                'lapangan_id' => 'Lapangan sedang tidak aktif untuk dibooking.',
            ]);
        }

        $bentrok = Booking::where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', $tanggalStr)
            ->whereNotIn('status', [self::STATUS_BATAL])
            ->where('jam_mulai', '<', $jamSelesaiStr)
            ->where('jam_selesai', '>', $jamMulaiStr)
            ->exists();

        if ($bentrok) {
            return back()->withInput()->withErrors([
                'slots' => 'Salah satu atau seluruh slot jam yang dipilih sudah terisi pada tanggal tersebut.',
            ]);
        }

        $totalBiaya = $this->hitungBiayaSlot($lapangan, $tanggalStr, $jamMulaiInt, $jamSelesaiInt);

        $booking = DB::transaction(function () use ($penyewaId, $lapangan, $tanggalStr, $jamMulaiStr, $jamSelesaiStr, $durasiJam, $totalBiaya) {
            $kode = 'BK-' . Carbon::now()->format('ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

            $created = Booking::create([
                'kode_booking' => $kode,
                'user_id' => $penyewaId,
                'dibuat_oleh' => Auth::id(),
                'lapangan_id' => $lapangan->id,
                'tanggal' => $tanggalStr,
                'jam_mulai' => $jamMulaiStr,
                'jam_selesai' => $jamSelesaiStr,
                'durasi_jam' => $durasiJam,
                'total_biaya' => $totalBiaya,
                'status' => self::STATUS_MENUNGGU,
            ]);

            AuditLog::create([
                'user_id' => Auth::id(),
                'aksi' => 'kelola_data',
                'booking_id' => $created->id,
                'keterangan' => "Petugas membuat booking {$created->kode_booking} untuk {$lapangan->nama} ({$tanggalStr} " . substr($jamMulaiStr, 0, 5) . "-" . substr($jamSelesaiStr, 0, 5) . ")",
                'waktu' => now(),
            ]);

            return $created;
        });

        return redirect()->route('petugas.booking.bukti', $booking->id)
            ->with('success', "Booking {$booking->kode_booking} berhasil dibuat.");
    }

    public function buktiBooking($id)
    {
        $booking = Booking::with(['penyewa', 'lapangan.jenis'])->findOrFail($id);
        return view('booking.bukti', [
            'booking' => $booking,
            'backUrl' => route('petugas.booking.index'),
        ]);
    }
}
