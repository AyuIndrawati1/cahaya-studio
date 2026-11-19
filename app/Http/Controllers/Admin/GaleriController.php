<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class GaleriController extends Controller
{
    const MASA_AKTIF_HARI = 7;   // galeri bisa dibuka selama 7 hari
    const MASA_SIMPAN_HARI = 30; // foto dihapus 30 hari setelah masa aktif habis

    public function index()
    {
        $daftar = Galeri::with(['reservasi.pelanggan', 'reservasi.paket', 'reservasi.fotografer', 'foto'])
            ->withCount('foto')
            ->latest('updated_at')
            ->get();

        return view('admin.galeri', compact('daftar'));
    }

    // Kirim galeri ke akun pelanggan (PIN dibuat & tampil di menu Pesanan Saya pelanggan)
    public function kirim(Galeri $galeri)
    {
        if ($galeri->foto()->count() === 0) {
            return back()->with('gagal', 'Galeri belum berisi foto.');
        }
        if (! in_array($galeri->status_pengerjaan, ['Siap Dikirim', 'Terkirim'])) {
            return back()->with('gagal', 'Fotografer belum menandai galeri ini siap dikirim.');
        }

        $pin = (string) random_int(100000, 999999);
        $kirimPertama = $galeri->status_pengerjaan !== 'Terkirim';

        $data = [
            'pin_hash'          => Hash::make($pin),            // untuk mengecek PIN
            'pin_terenkripsi'   => Crypt::encryptString($pin),  // untuk ditampilkan di akun pelanggan
            'status_pengerjaan' => 'Terkirim',
            'percobaan_gagal'   => 0,
            'terkunci_sampai'   => null,
        ];

        // Masa aktif hanya diatur saat pertama kali dikirim
        if ($kirimPertama || ! $galeri->aktif_sampai) {
            $aktif = now()->addDays(self::MASA_AKTIF_HARI);
            $data['aktif_sampai'] = $aktif;
            $data['hapus_pada']   = $aktif->copy()->addDays(self::MASA_SIMPAN_HARI);
        }

        $galeri->update($data);

        return redirect()->route('admin.galeri.akses', $galeri)
            ->with('sukses', $kirimPertama
                ? 'Galeri berhasil dikirim ke akun pelanggan. PIN tampil di menu Pesanan Saya milik pelanggan.'
                : 'PIN baru berhasil dibuat. PIN lama tidak berlaku lagi.');
    }

    // Halaman info galeri + pemberitahuan WhatsApp (tanpa PIN)
    public function akses(Galeri $galeri)
    {
        $galeri->load('reservasi.pelanggan', 'reservasi.paket');
        $akses = $galeri->status_pengerjaan === 'Terkirim' ? $this->pesanWhatsApp($galeri) : null;

        return view('admin.galeri-akses', compact('galeri', 'akses'));
    }

    // Tambah masa aktif 7 hari
    public function perpanjang(Galeri $galeri)
    {
        if ($galeri->status_pengerjaan !== 'Terkirim') {
            return back()->with('gagal', 'Galeri belum dikirim ke pelanggan.');
        }

        $dasar = $galeri->masihAktif() ? $galeri->aktif_sampai : now();
        $aktif = $dasar->copy()->addDays(self::MASA_AKTIF_HARI);

        $galeri->update([
            'aktif_sampai' => $aktif,
            'hapus_pada'   => $aktif->copy()->addDays(self::MASA_SIMPAN_HARI),
        ]);

        return back()->with('sukses', 'Masa aktif galeri '.$galeri->reservasi->kode_reservasi
            .' diperpanjang sampai '.$aktif->translatedFormat('d F Y H:i').'.');
    }

    // Pemberitahuan singkat: hasil foto siap, buka di akun (PIN TIDAK dikirim lewat WhatsApp)
    private function pesanWhatsApp(Galeri $galeri): array
    {
        $r     = $galeri->reservasi;
        $nomor = preg_replace('/\D/', '', $r->pelanggan->no_wa ?? '');
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        $tautan = route('pesanan.index');
        $sampai = optional($galeri->aktif_sampai)->translatedFormat('d F Y H:i');
        $teks = "Halo {$r->pelanggan->nama}, hasil foto sesi {$r->kode_reservasi} di Cahaya Studio sudah siap.\n\n"
            ."Silakan login ke akunmu, buka menu Pesanan Saya, lalu klik Lihat Hasil Foto:\n{$tautan}\n\n"
            ."PIN galeri tersedia di akunmu. Galeri aktif sampai {$sampai} WIB. Terima kasih.";

        return [
            'kode'   => $r->kode_reservasi,
            'nama'   => $r->pelanggan->nama,
            'no_wa'  => $r->pelanggan->no_wa,
            'sampai' => $sampai,
            'tautan' => $tautan,
            'teks'   => $teks,
            'wa'     => $nomor ? 'https://wa.me/'.$nomor.'?text='.rawurlencode($teks) : null,
        ];
    }
}
