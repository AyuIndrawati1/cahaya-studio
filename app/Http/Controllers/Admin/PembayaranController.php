<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->bulan) ? $request->bulan : now()->format('Y-m');
        $awal  = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        // Pembayaran pada bulan terpilih (pakai waktu bayar, atau waktu dibuat jika belum dibayar)
        $dasar = Pembayaran::query()
            ->where(function ($q) use ($awal, $akhir) {
                $q->whereBetween('dibayar_pada', [$awal, $akhir])
                  ->orWhere(function ($q2) use ($awal, $akhir) {
                      $q2->whereNull('dibayar_pada')->whereBetween('created_at', [$awal, $akhir]);
                  });
            });

        // Ringkasan (hanya yang berhasil)
        $berhasil  = (clone $dasar)->where('status', 'Berhasil');
        $ringkasan = [
            'total'  => (clone $berhasil)->sum('jumlah'),
            'online' => (clone $berhasil)->where('kanal', 'online')->sum('jumlah'),
            'kasir'  => (clone $berhasil)->where('kanal', 'kasir')->sum('jumlah'),
            'jumlah' => (clone $berhasil)->count(),
        ];

        // Daftar dengan saringan
        $daftar = (clone $dasar)
            ->with(['reservasi.pelanggan', 'reservasi.paket', 'admin'])
            ->when($request->filled('kanal'), fn ($q) => $q->where('kanal', $request->kanal))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%'.$request->cari.'%';
                $q->whereHas('reservasi', fn ($r) => $r->where('kode_reservasi', 'like', $cari)
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', $cari)));
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $daftarStatus = Pembayaran::select('status')->distinct()->pluck('status');

        return view('admin.pembayaran', compact('bulan', 'awal', 'ringkasan', 'daftar', 'daftarStatus'));
    }
}