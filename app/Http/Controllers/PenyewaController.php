<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenyewaController extends Controller
{
    private const STATUS_MENUNGGU = 'pending';
    private const STATUS_DIBAYAR = 'dibayar';
    private const STATUS_SELESAI = 'selesai';
    private const STATUS_BATAL = 'dibatalkan';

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

            $bookings = Booking::where('lapangan_id', $selectedLapangan->id)
                ->whereDate('tanggal', $tanggal)
                ->whereNotIn('status', [self::STATUS_BATAL, 'dibatalkan'])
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

                $isTerisi = $bookings->contains(function ($b) use ($slotStart, $slotEnd) {
                    $bStart = substr((string) $b->jam_mulai, 0, 8);
                    $bEnd = substr((string) $b->jam_selesai, 0, 8);
                    return $bStart < $slotEnd && $bEnd > $slotStart;
                });

                if ($isTerisi) {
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
                    'terisi' => $isTerisi,
                    'tidak_tersedia' => $selectedLapangan->status !== 'aktif',
                ];
            }
        }

        return view('penyewa.jadwal', compact(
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

    public function createBooking(Request $request)
    {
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
                ->whereNotIn('status', [self::STATUS_BATAL, 'dibatalkan'])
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

        return view('penyewa.create_booking', compact(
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
            'lapangan_id' => ['required', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['required', 'integer', 'min:0', 'max:23'],
        ], [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'tanggal.required' => 'Tanggal main wajib diisi.',
            'slots.required' => 'Pilih minimal satu slot jam kosong.',
        ]);

        $jamDipilih = collect($validated['slots'])
            ->map(fn ($j) => (int) $j)
            ->sort()
            ->values();

        for ($i = 1; $i < $jamDipilih->count(); $i++) {
            if ($jamDipilih[$i] !== $jamDipilih[$i - 1] + 1) {
                return back()->withInput()->withErrors([
                    'slots' => 'Slot jam yang dipilih harus berurutan (misal: 08:00-09:00 dan 09:00-10:00).',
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

        $booking = DB::transaction(function () use ($lapangan, $tanggalStr, $jamMulaiStr, $jamSelesaiStr, $durasiJam, $totalBiaya) {
            $kode = 'BK-' . Carbon::now()->format('ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

            $created = Booking::create([
                'kode_booking' => $kode,
                'user_id' => Auth::id(),
                'dibuat_oleh' => null,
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
                'keterangan' => "Penyewa membuat booking {$created->kode_booking} untuk {$lapangan->nama} ({$tanggalStr} " . substr($jamMulaiStr, 0, 5) . "-" . substr($jamSelesaiStr, 0, 5) . ")",
                'waktu' => now(),
            ]);

            return $created;
        });

        return redirect()->route('penyewa.riwayat')
            ->with('success', "Booking {$booking->kode_booking} berhasil dibuat dengan status menunggu pembayaran.");
    }

    public function riwayat(Request $request)
    {
        $userId = Auth::id();
        $allMine = Booking::where('user_id', $userId);

        $counts = [
            'semua' => (clone $allMine)->count(),
            'terjadwal' => (clone $allMine)->whereIn('status', [self::STATUS_MENUNGGU, self::STATUS_DIBAYAR])->count(),
            'selesai' => (clone $allMine)->where('status', self::STATUS_SELESAI)->count(),
            'batal' => (clone $allMine)->where('status', self::STATUS_BATAL)->count(),
        ];

        $tab = $request->get('status', 'semua');

        $query = Booking::with(['lapangan.jenis', 'user'])
            ->where('user_id', $userId)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->orderByDesc('id');

        if ($tab === 'terjadwal') {
            $query->whereIn('status', [self::STATUS_MENUNGGU, self::STATUS_DIBAYAR]);
        } elseif ($tab === 'selesai') {
            $query->where('status', self::STATUS_SELESAI);
        } elseif ($tab === 'batal') {
            $query->where('status', self::STATUS_BATAL);
        }

        $bookings = $query->limit(50)->get();
        $todayStr = Carbon::today()->toDateString();

        return view('penyewa.riwayat', compact('bookings', 'counts', 'tab', 'todayStr'));
    }

    public function batalBooking($id)
    {
        $booking = Booking::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($booking->status !== self::STATUS_MENUNGGU) {
            return back()->withErrors([
                'status' => 'Booking hanya dapat dibatalkan selama statusnya masih menunggu pembayaran.',
            ]);
        }

        $todayStr = Carbon::today()->toDateString();
        if (Carbon::parse($booking->tanggal)->toDateString() < $todayStr) {
            return back()->withErrors([
                'status' => 'Booking pada tanggal yang sudah lewat tidak dapat dibatalkan.',
            ]);
        }

        $booking->update([
            'status' => self::STATUS_BATAL,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'kelola_data',
            'booking_id' => $booking->id,
            'keterangan' => "Penyewa membatalkan booking {$booking->kode_booking}",
            'waktu' => now(),
        ]);

        return back()->with('success', "Booking {$booking->kode_booking} berhasil dibatalkan.");
    }

    public function buktiBooking($id)
    {
        $booking = Booking::with(['lapangan.jenis', 'user'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('booking.bukti', [
            'booking' => $booking,
            'backUrl' => route('penyewa.riwayat'),
        ]);
    }
}