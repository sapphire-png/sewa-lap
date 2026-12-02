<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nama' => 'Budi Santoso',
                'username' => 'admin',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'no_hp' => '081234567801',
            ],
            [
                'nama' => 'Andi Pratama',
                'username' => 'petugas',
                'password' => Hash::make('petugas123'),
                'role' => 'petugas',
                'no_hp' => '081234567802',
            ],
            [
                'nama' => 'Fajar Alamsyah',
                'username' => 'penyewa1',
                'password' => Hash::make('penyewa123'),
                'role' => 'penyewa',
                'no_hp' => '081234567803',
            ],
            [
                'nama' => 'Maya Wulandari',
                'username' => 'penyewa2',
                'password' => Hash::make('penyewa123'),
                'role' => 'penyewa',
                'no_hp' => '081234567804',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['username' => $user['username']],
                $user
            );
        }

        $jenisList = [
            'sepak bola',
            'mini soccer',
            'futsal',
            'voli',
            'tennis',
            'padel',
            'badminton',
        ];

        $jenisIds = [];
        foreach ($jenisList as $namaJenis) {
            $existing = DB::table('jenis_lapangan')->where('nama', $namaJenis)->first();
            if ($existing) {
                $jenisIds[$namaJenis] = $existing->id;
            } else {
                $jenisIds[$namaJenis] = DB::table('jenis_lapangan')->insertGetId([
                    'nama' => $namaJenis,
                ]);
            }
        }

        $lapanganList = [
            [
                'nama' => 'Futsal A',
                'jenis_id' => $jenisIds['futsal'],
                'gambar' => 'lapangan/futsal-a.jpg',
                'jam_buka' => '08:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '18:00:00',
                'status' => 'aktif',
                'tarif' => [
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 0, 'harga_per_jam' => 120000],
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 1, 'harga_per_jam' => 150000],
                    ['tipe_hari' => 'weekend', 'pakai_lampu' => 1, 'harga_per_jam' => 180000],
                ],
            ],
            [
                'nama' => 'Badminton 01',
                'jenis_id' => $jenisIds['badminton'],
                'gambar' => 'lapangan/badminton-01.jpg',
                'jam_buka' => '07:00:00',
                'jam_tutup' => '23:00:00',
                'jam_mulai_lampu' => '18:00:00',
                'status' => 'aktif',
                'tarif' => [
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 0, 'harga_per_jam' => 50000],
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 1, 'harga_per_jam' => 65000],
                    ['tipe_hari' => 'weekend', 'pakai_lampu' => 1, 'harga_per_jam' => 75000],
                ],
            ],
            [
                'nama' => 'Mini Soccer Arena',
                'jenis_id' => $jenisIds['mini soccer'],
                'gambar' => 'lapangan/minisoccer-a.jpg',
                'jam_buka' => '08:00:00',
                'jam_tutup' => '24:00:00',
                'jam_mulai_lampu' => '18:00:00',
                'status' => 'aktif',
                'tarif' => [
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 0, 'harga_per_jam' => 350000],
                    ['tipe_hari' => 'weekday', 'pakai_lampu' => 1, 'harga_per_jam' => 450000],
                    ['tipe_hari' => 'weekend', 'pakai_lampu' => 1, 'harga_per_jam' => 550000],
                ],
            ],
        ];

        foreach ($lapanganList as $item) {
            $tarifRows = $item['tarif'];
            unset($item['tarif']);

            $existingLapangan = DB::table('lapangan')->where('nama', $item['nama'])->first();
            if ($existingLapangan) {
                $lapanganId = $existingLapangan->id;
                DB::table('lapangan')->where('id', $lapanganId)->update($item);
            } else {
                $lapanganId = DB::table('lapangan')->insertGetId($item);
            }

            foreach ($tarifRows as $t) {
                $t['lapangan_id'] = $lapanganId;
                DB::table('tarif')->updateOrInsert(
                    [
                        'lapangan_id' => $lapanganId,
                        'tipe_hari' => $t['tipe_hari'],
                        'pakai_lampu' => $t['pakai_lampu'],
                    ],
                    $t
                );
            }
        }
    }
}