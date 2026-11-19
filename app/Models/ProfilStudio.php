<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilStudio extends Model
{
    protected $table = 'profil_studio';
    protected $guarded = ['id'];

    // Mengambil satu-satunya baris profil studio
    public static function ambilProfil(): ?self
    {
        return static::first();
    }

    // Daftar fasilitas (satu baris satu fasilitas)
    public function daftarFasilitas(): array
    {
        return collect(preg_split('/\r?\n/', (string) $this->fasilitas))
            ->map(fn ($b) => trim($b))->filter()->values()->all();
    }

    // Nomor WhatsApp format internasional: 0812... -> 62812...
    public function nomorWa(): ?string
    {
        $no = preg_replace('/\D/', '', (string) $this->no_kontak);
        if ($no === '') {
            return null;
        }

        return str_starts_with($no, '0') ? '62'.substr($no, 1) : $no;
    }

    public function linkWa(string $pesan = ''): ?string
    {
        $no = $this->nomorWa();

        return $no ? 'https://wa.me/'.$no.($pesan !== '' ? '?text='.rawurlencode($pesan) : '') : null;
    }

    // Instagram / TikTok boleh diisi nama akun (@cahayastudio) atau link lengkap
    public function linkInstagram(): ?string
    {
        return $this->linkSosmed($this->instagram, 'https://instagram.com/');
    }

    public function linkTiktok(): ?string
    {
        return $this->linkSosmed($this->tiktok, 'https://www.tiktok.com/@');
    }

    private function linkSosmed(?string $isi, string $awalan): ?string
    {
        $isi = trim((string) $isi);
        if ($isi === '') {
            return null;
        }

        return str_starts_with($isi, 'http') ? $isi : $awalan.ltrim($isi, '@');
    }

    // Alamat peta untuk ditampilkan di halaman (iframe)
    public function petaSematan(): ?string
    {
        $peta = trim((string) $this->peta);

        // Kode <iframe ...> dari Google Maps -> ambil isi src-nya
        if (preg_match('/src=["\']([^"\']+)["\']/', $peta, $cocok)) {
            return html_entity_decode($cocok[1]);
        }
        // Link sematan langsung
        if (str_contains($peta, 'google.com/maps/embed')) {
            return $peta;
        }
        // Selain itu: tampilkan peta berdasarkan nama + alamat studio
        $cari = trim($this->nama_studio.' '.$this->alamat);

        return $cari ? 'https://maps.google.com/maps?q='.rawurlencode($cari).'&output=embed' : null;
    }

    // Link untuk tombol "Buka di Google Maps"
    public function linkPeta(): ?string
    {
        $peta = trim((string) $this->peta);
        if (str_starts_with($peta, 'http') && ! str_contains($peta, '/embed')) {
            return $peta;
        }
        $cari = $this->alamat ?: $this->nama_studio;

        return $cari ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($cari) : null;
    }
}
