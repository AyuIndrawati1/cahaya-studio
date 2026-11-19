<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    // Pelanggan hanya boleh membuka reservasi miliknya sendiri
    private function pastikanMilikSendiri(Request $request, Reservasi $reservasi): void
    {
        abort_unless($reservasi->pelanggan?->pengguna_id === $request->user()->id, 403, 'Ini bukan reservasi Anda.');
    }

    private function sudahLewatBatas(Reservasi $reservasi): bool
    {
        return $reservasi->status === 'Menunggu Pembayaran'
            && $reservasi->batas_bayar
            && now()->gt($reservasi->batas_bayar);
    }

    // Rincian lengkap pesanan (dipakai halaman Pembayaran & Bukti Bayar)
    private function muatRincian(Reservasi $reservasi): Reservasi
    {
        return $reservasi->load(['paket', 'pelanggan', 'ruang', 'fotografer', 'item.paket', 'tema.tema', 'addon.addon', 'pembayaran']);
    }

    // Halaman Pembayaran
    public function show(Request $request, Reservasi $reservasi, MidtransService $midtrans)
    {
        $this->pastikanMilikSendiri($request, $reservasi);

        // Sinkronkan status terbaru dari Midtrans
        if ($reservasi->status === 'Menunggu Pembayaran') {
            $reservasi->pembayaran()->where('kanal', 'online')->where('status', 'Menunggu')->get()
                ->each(fn ($p) => $midtrans->cekStatus($p));
            $reservasi->refresh();
        }

        return view('pelanggan.pembayaran', [
            'r'           => $this->muatRincian($reservasi),
            'tagihan'     => MidtransService::jumlahTagihan($reservasi),
            'metode'      => MidtransService::METODE,
            'kedaluwarsa' => $this->sudahLewatBatas($reservasi),
            'clientKey'   => config('services.midtrans.client_key'),
            'snapUrl'     => config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);
    }

    // Dipanggil tombol "Bayar": minta token jendela pembayaran untuk metode yang dipilih
    public function token(Request $request, Reservasi $reservasi, MidtransService $midtrans)
    {
        $this->pastikanMilikSendiri($request, $reservasi);
        $request->validate(['metode' => 'required|in:'.implode(',', array_keys(MidtransService::METODE))], [
            'metode.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        if ($reservasi->status !== 'Menunggu Pembayaran' || $this->sudahLewatBatas($reservasi)) {
            return response()->json(['pesan' => 'Reservasi ini tidak bisa dibayar lagi.'], 422);
        }

        try {
            return response()->json(['token' => $midtrans->buatToken($reservasi, $request->metode)]);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['pesan' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 500);
        }
    }

    // Dipanggil setelah jendela Midtrans ditutup: cek status ke Midtrans
    public function cek(Request $request, Reservasi $reservasi, MidtransService $midtrans)
    {
        $this->pastikanMilikSendiri($request, $reservasi);

        $reservasi->pembayaran()->where('kanal', 'online')->where('status', 'Menunggu')->get()
            ->each(fn ($p) => $midtrans->cekStatus($p));
        $reservasi->refresh();

        return redirect()->route('bayar.show', $reservasi)->with('sukses',
            $reservasi->status === 'Terkonfirmasi'
                ? 'Pembayaran berhasil! Reservasi kamu sudah terkonfirmasi.'
                : 'Pembayaran belum diterima. Jika sudah membayar, tunggu sebentar lalu muat ulang halaman.');
    }

    // Pelanggan membatalkan pesanan yang belum dibayar (dari pop up di halaman Pembayaran)
    public function batal(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilikSendiri($request, $reservasi);

        if ($reservasi->status !== 'Menunggu Pembayaran') {
            return redirect()->route('bayar.show', $reservasi)
                ->with('gagal', 'Pesanan ini sudah tidak bisa dibatalkan.');
        }

        if ($reservasi->pembayaran()->where('status', 'Berhasil')->exists()) {
            return redirect()->route('bayar.show', $reservasi)
                ->with('gagal', 'Pesanan ini sudah dibayar, sehingga tidak bisa dibatalkan dari sini. Hubungi admin untuk jadwal ulang.');
        }

        // Jadwal langsung dilepas, sehingga bisa dipesan pelanggan lain
        $reservasi->forceFill(['status' => 'Dibatalkan', 'dibatalkan_pada' => now()])->save();

        return redirect()->route('pesanan.index')
            ->with('sukses', "Pesanan {$reservasi->kode_reservasi} dibatalkan. Jadwalnya sudah dibuka kembali.");
    }

    // Bukti pembayaran (e-invoice) yang bisa dicetak / disimpan sebagai PDF
    public function invoice(Request $request, Reservasi $reservasi)
    {
        $this->pastikanMilikSendiri($request, $reservasi);

        $r = $this->muatRincian($reservasi);
        $berhasil = $r->pembayaran->where('status', 'Berhasil')->sortBy('dibayar_pada');

        if ($berhasil->isEmpty()) {
            return redirect()->route('bayar.show', $reservasi)->with('gagal', 'Bukti bayar tersedia setelah pembayaran berhasil.');
        }

        return view('pelanggan.invoice', [
            'r'        => $r,
            'berhasil' => $berhasil,
            'dibayar'  => (float) $berhasil->sum('jumlah'),
            'studio'   => \App\Models\ProfilStudio::ambilProfil(),
        ]);
    }

    // Notifikasi otomatis dari Midtrans (dipakai saat sistem sudah online)
    public function notifikasi(Request $request, MidtransService $midtrans)
    {
        $data = $request->all();

        if (! $midtrans->notifikasiAsli($data)) {
            return response()->json(['pesan' => 'Tanda tangan tidak valid.'], 403);
        }

        $pembayaran = Pembayaran::where('order_id', $data['order_id'] ?? '')->first();
        if (! $pembayaran) {
            return response()->json(['pesan' => 'Transaksi tidak ditemukan.'], 404);
        }

        $midtrans->terapkanStatus($pembayaran, $data);

        return response()->json(['pesan' => 'OK']);
    }
}
