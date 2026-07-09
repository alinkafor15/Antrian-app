<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function dashboard()
    {
        $dipanggil = Queue::where('status', 'dipanggil')->latest('dipanggil_pada')->first();
        $dilewati = Queue::where('status', 'dilewati')->orderBy('updated_at')->get();

        return view('dashboard', compact('dipanggil', 'dilewati'));
    }

    public function display()
    {
        return view('display');
    }

    public function status()
    {
        $dipanggil = Queue::where('status', 'dipanggil')->latest('dipanggil_pada')->first();

        return response()->json([
            'id' => $dipanggil->id ?? null,
            'nomor' => $dipanggil->nomor ?? null,
            'loket' => $dipanggil->loket ?? null,
        ]);
    }

    public function tambah()
    {
        $terakhir = Queue::latest('id')->first();
        $angka = $terakhir ? ((int) substr($terakhir->nomor, 1)) + 1 : 1;
        $nomorBaru = 'A' . str_pad($angka, 3, '0', STR_PAD_LEFT);

        Queue::create(['nomor' => $nomorBaru]);

        return redirect('/dashboard');
    }

    public function panggil(Request $request, Queue $queue)
    {
        $queue->update([
            'status' => 'dipanggil',
            'loket' => $request->input('loket', 1),
            'dipanggil_pada' => now(),
        ]);

        return redirect('/dashboard');
    }

    public function lewati(Queue $queue)
    {
        $queue->update(['status' => 'dilewati']);
        return redirect('/dashboard');
    }

    public function selesai(Queue $queue)
    {
        $queue->update(['status' => 'selesai']);
        return redirect('/dashboard');
    }
}