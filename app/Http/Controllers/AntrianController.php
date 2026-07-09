<?php

namespace App\Http\Controllers;

use App\Models\RiwayatAntrian;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AntrianController extends Controller
{
    // 1. Menampilkan Halaman Dashboard Staf (Berdasarkan Bagian: A, B, atau C)
    public function dashboard($bagian)
    {
        $bagian = strtoupper($bagian);
        return view('dashboard', compact('bagian'));
    }

    // 2. Menampilkan Halaman Monitor Publik
    public function monitor()
    {
        return view('monitor');
    }

   // 3. Endpoint AJAX untuk Layar Monitor & Dashboard
    public function getMonitorData()
    {
        $hariIni = Carbon::today()->toDateString();

        $panggilanAktif = RiwayatAntrian::where('tanggal', $hariIni)
            ->where('status', 'dipanggil')
            ->get()
            ->keyBy('bagian');

        $dilewati = RiwayatAntrian::where('tanggal', $hariIni)
            ->where('status', 'dilewati')
            ->orderBy('updated_at', 'asc')
            ->get();

        // [BARU] Menghitung jumlah antrian yang berstatus 'menunggu' per bagian
        $menunggu = RiwayatAntrian::where('tanggal', $hariIni)
            ->where('status', 'menunggu')
            ->selectRaw('bagian, count(*) as total')
            ->groupBy('bagian')
            ->pluck('total', 'bagian');

        return response()->json([
            'aktif' => $panggilanAktif,
            'dilewati' => $dilewati,
            'menunggu' => $menunggu // Mengirim data jumlah menunggu ke frontend
        ]);
    }

    // [BARU] Endpoint: Menambahkan antrian ke daftar tunggu
    public function tambahAntrian($bagian)
    {
        $bagian = strtoupper($bagian);
        $hariIni = Carbon::today()->toDateString();

        // Cari angka tertinggi pada hari ini khusus untuk bagian tersebut
        $antrianTerakhir = RiwayatAntrian::where('tanggal', $hariIni)
            ->where('bagian', $bagian)
            ->max('nomor_antrian');

        $nomorBaru = $antrianTerakhir ? $antrianTerakhir + 1 : 1;

        // Simpan dengan status 'menunggu'
        RiwayatAntrian::create([
            'bagian' => $bagian,
            'nomor_antrian' => $nomorBaru,
            'status' => 'menunggu',
            'tanggal' => $hariIni
        ]);

        return response()->json(['success' => true]);
    }

    // 4. Endpoint: Staf memanggil nomor selanjutnya
    public function panggilSelanjutnya($bagian)
    {
        $bagian = strtoupper($bagian);
        $hariIni = Carbon::today()->toDateString();

        // Cari antrian yang berstatus 'menunggu' yang paling lama (nomor terkecil)
        $antrianMenunggu = RiwayatAntrian::where('tanggal', $hariIni)
            ->where('bagian', $bagian)
            ->where('status', 'menunggu')
            ->orderBy('nomor_antrian', 'asc')
            ->first();

        // Jika tidak ada yang menunggu, batalkan perintah
        if (!$antrianMenunggu) {
            return response()->json(['success' => false, 'message' => 'Tidak ada antrian menunggu']);
        }

        // Jika ada, selesaikan antrian yang sedang tampil saat ini
        RiwayatAntrian::where('tanggal', $hariIni)
            ->where('bagian', $bagian)
            ->where('status', 'dipanggil')
            ->update(['status' => 'selesai']);

        // Ubah status antrian yang menunggu tadi menjadi 'dipanggil'
        $antrianMenunggu->update(['status' => 'dipanggil']);

        return response()->json(['success' => true, 'data' => $antrianMenunggu]);
    }
    // 5. Endpoint: Staf melewati (skip) nomor yang sedang dipanggil
    public function lewatiAntrian($id)
    {
        $antrian = RiwayatAntrian::findOrFail($id);
        $antrian->update(['status' => 'dilewati']);
        
        return response()->json(['success' => true]);
    }

    // 6. Endpoint: Staf memanggil ulang nomor dari daftar skip
    public function panggilUlang($id)
    {
        $antrian = RiwayatAntrian::findOrFail($id);
        $hariIni = Carbon::today()->toDateString();

        // A. Selesaikan antrian yang saat ini sedang aktif di layar bagian tersebut
        RiwayatAntrian::where('tanggal', $hariIni)
            ->where('bagian', $antrian->bagian)
            ->where('status', 'dipanggil')
            ->update(['status' => 'selesai']);

        // B. Kembalikan status antrian yang di-skip menjadi 'dipanggil'
        $antrian->update(['status' => 'dipanggil']);
        
        return response()->json(['success' => true, 'data' => $antrian]);
    }
}