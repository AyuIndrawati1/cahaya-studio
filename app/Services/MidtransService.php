<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    // Metode yang bisa dipilih pelanggan di halaman Pembayaran
    const METODE = [
        'qris'    => ['nama' => 'QRIS',            'kanal' => ['other_qris']],
        'va'      => ['nama' => 'Virtual Account', 'kanal' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel']],
        'ewallet' => ['nama' => 'E-Wallet',        'kanal' => ['gopay', 'shopeepay']],
    ];

    // Jumlah yang ditagih online: total penuh
    public static function jumlahTagihan(Reservasi $reservasi): int
    {
        return (int) $reservasi->total_harga;
    }

    // Membuat (atau memakai ulang) token jendela pembayaran Snap untuk metode yang dipilih
    public function buatToken(Reservasi $reservasi, string $metode = 'qris'): string
    {
        $pilihan = self::METODE[$metode] ?? self::METODE['qris'];

        // Pakai ulang token yang masih menunggu untuk metode yang sama, agar tidak membuat transaksi ganda
        $lama = $reservasi->pembayaran()
            ->where('kanal', 'online')->where('status', 'Menunggu')
            ->where('metode', $pilihan['nama'])
            ->whereNotNull('snap_token')->latest()->first();
        if ($lama) {
            return $lama->snap_token;
        }

        $reservasi->loadMissing(['pelanggan', 'paket']);
        $orderId   = $reservasi->kode_reservasi . '-' . now()->format('His');
        $jumlah    = self::jumlahTagihan($reservasi);
        $sisaMenit = max(1, (int) ceil(now()->diffInSeconds($reservasi->batas_bayar, false) / 60));
        $namaItem  = $reservasi->paket->nama_paket . ' (' . $reservasi->kode_reservasi . ')';

        $token = Snap::getSnapToken([
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $jumlah],
            'item_details' => [[
                'id'       => 'RSV-' . $reservasi->id,
                'price'    => $jumlah,
                'quantity' => 1,
                'name'     => substr($namaItem, 0, 50),
            ]],
            'customer_details' => [
                'first_name' => $reservasi->pelanggan->nama,
                'email'      => $reservasi->pelanggan->email,
                'phone'      => $reservasi->pelanggan->no_wa,
            ],
            // Hanya metode yang dipilih pelanggan (QRIS / Virtual Account / E-Wallet)
            'enabled_payments' => $pilihan['kanal'],
            // Batas waktu di Midtrans mengikuti sisa batas bayar
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit'       => 'minute',
                'duration'   => $sisaMenit,
            ],
        ]);

        Pembayaran::create([
            'reservasi_id' => $reservasi->id,
            'kanal'        => 'online',
            'order_id'     => $orderId,
            'snap_token'   => $token,
            'metode'       => $pilihan['nama'],
            'jumlah'       => $jumlah,
            'status'       => 'Menunggu',
        ]);

        return $token;
    }

    // Bertanya langsung ke Midtrans: transaksi ini sudah dibayar atau belum?
    public function cekStatus(Pembayaran $pembayaran): void
    {
        try {
            $hasil = (array) Transaction::status($pembayaran->order_id);
        } catch (\Exception $e) {
            return; // transaksi belum dibuat di Midtrans (pelanggan belum memilih metode)
        }

        $this->terapkanStatus($pembayaran, $hasil);
    }

    // Memeriksa keaslian notifikasi dari Midtrans (NFR 7)
    public function notifikasiAsli(array $data): bool
    {
        $kunci = array_filter([config('services.midtrans.signature_key'), config('services.midtrans.server_key')]);

        foreach ($kunci as $k) {
            $hitung = hash('sha512', ($data['order_id'] ?? '') . ($data['status_code'] ?? '') . ($data['gross_amount'] ?? '') . $k);
            if (hash_equals($hitung, $data['signature_key'] ?? '')) {
                return true;
            }
        }

        return false;
    }

    // Menyimpan status dari Midtrans ke tabel pembayaran & reservasi
    public function terapkanStatus(Pembayaran $pembayaran, array $data): void
    {
        $status = $data['transaction_status'] ?? null;
        $fraud  = $data['fraud_status'] ?? 'accept';

        $statusBaru = match (true) {
            $status === 'settlement',
            $status === 'capture' && $fraud === 'accept'   => 'Berhasil',
            $status === 'pending'                          => 'Menunggu',
            $status === 'expire'                           => 'Kedaluwarsa',
            in_array($status, ['deny', 'cancel', 'failure']) => 'Gagal',
            default                                        => $pembayaran->status,
        };

        $pembayaran->update([
            'status'       => $statusBaru,
            'metode'       => $this->namaMetode($data) ?? $pembayaran->metode,
            'dibayar_pada' => $statusBaru === 'Berhasil' ? ($pembayaran->dibayar_pada ?? now()) : $pembayaran->dibayar_pada,
        ]);

        // Pembayaran berhasil -> reservasi otomatis Terkonfirmasi
        if ($statusBaru === 'Berhasil') {
            $pembayaran->reservasi()->where('status', 'Menunggu Pembayaran')->update(['status' => 'Terkonfirmasi']);
        }
    }

    private function namaMetode(array $data): ?string
    {
        return match ($data['payment_type'] ?? null) {
            'qris'          => 'QRIS',
            'bank_transfer' => 'Virtual Account ' . strtoupper($data['va_numbers'][0]->bank ?? $data['va_numbers'][0]['bank'] ?? ($data['permata_va_number'] ?? null ? 'Permata' : '')),
            'echannel'      => 'Virtual Account Mandiri',
            'gopay'         => 'GoPay',
            'shopeepay'     => 'ShopeePay',
            default         => null,
        };
    }
}