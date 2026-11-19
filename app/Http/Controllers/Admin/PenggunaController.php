<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DaftarTunggu;
use App\Models\LiburFotografer;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $semua = User::query()
            ->with(['libur' => fn ($q) => $q->whereDate('tanggal', '>=', today())->orderBy('tanggal')])
            ->when($request->cari, fn ($q, $cari) =>
                $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")->orWhere('email', 'like', "%$cari%")))
            ->orderBy('nama')
            ->get();

        return view('admin.pengguna', [
            'admin'      => $semua->where('peran', 'Admin'),
            'fotografer' => $semua->where('peran', 'Fotografer'),
            'pelanggan'  => $semua->where('peran', 'Pelanggan'),
            'tab'        => $request->get('tab', 'admin'),
        ]);
    }

    private function pesan(): array
    {
        return [
            'nama.required'     => 'Nama wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email ini sudah dipakai akun lain.',
            'no_wa.regex'       => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'password.required' => 'Password wajib diisi untuk akun baru.',
            'password.min'      => 'Password minimal 8 karakter.',
            'peran.in'          => 'Peran harus Admin atau Fotografer.',
        ];
    }

    // Kembali ke tab sesuai peran akun
    private function kembali(string $peran, string $pesan)
    {
        return redirect()->route('admin.pengguna.index', ['tab' => strtolower($peran)])->with('sukses', $pesan);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'email'    => 'required|email|max:100|unique:pengguna,email',
            'no_wa'    => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => 'required|min:8',
            'peran'    => 'required|in:Admin,Fotografer',
        ], $this->pesan());

        $data['aktif'] = true;
        User::create($data);

        return $this->kembali($data['peran'], 'Akun berhasil ditambahkan.');
    }

    public function perbarui(Request $request, User $pengguna)
    {
        abort_if($pengguna->isPelanggan(), 403, 'Data akun pelanggan diubah sendiri oleh pelanggan.');

        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'email'    => ['required', 'email', 'max:100', Rule::unique('pengguna', 'email')->ignore($pengguna->id)],
            'no_wa'    => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => 'nullable|min:8',
            'peran'    => 'required|in:Admin,Fotografer',
        ], $this->pesan());

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Admin tidak boleh menurunkan perannya sendiri
        if ($pengguna->id === $request->user()->id) {
            $data['peran'] = 'Admin';
        }

        $pengguna->update($data);

        return $this->kembali($data['peran'], 'Akun berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, User $pengguna)
    {
        if ($pengguna->id === $request->user()->id) {
            return back()->withErrors(['akun' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }

        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        return back()->with('sukses', $pengguna->aktif
            ? "Akun {$pengguna->nama} diaktifkan kembali."
            : "Akun {$pengguna->nama} dinonaktifkan dan tidak bisa masuk ke sistem.");
    }

    // Hapus akun: hanya untuk akun yang belum punya riwayat (agar pesanan & laporan tidak rusak)
    public function hapus(Request $request, User $pengguna)
    {
        if ($pengguna->id === $request->user()->id) {
            return back()->withErrors(['akun' => 'Anda tidak bisa menghapus akun sendiri.']);
        }

        if ($pengguna->isAdmin() && User::where('peran', 'Admin')->count() <= 1) {
            return back()->withErrors(['akun' => 'Admin terakhir tidak bisa dihapus. Harus ada minimal 1 admin.']);
        }

        // Cek riwayat sesuai peran
        $pelanggan = $pengguna->isPelanggan() ? Pelanggan::where('pengguna_id', $pengguna->id)->first() : null;
        $riwayat = match ($pengguna->peran) {
            'Pelanggan'  => $pelanggan && Reservasi::where('pelanggan_id', $pelanggan->id)->exists()
                ? 'sudah pernah memesan' : null,
            'Fotografer' => Reservasi::where('fotografer_id', $pengguna->id)->exists()
                ? 'sudah pernah ditugaskan pada reservasi' : null,
            'Admin'      => Pembayaran::where('admin_id', $pengguna->id)->exists()
                ? 'sudah pernah mencatat pembayaran' : null,
            default      => null,
        };

        if ($riwayat) {
            return back()->withErrors([
                'akun' => "Akun {$pengguna->nama} {$riwayat}, sehingga tidak bisa dihapus agar data pesanan dan laporan tetap utuh. Gunakan tombol Nonaktifkan.",
            ]);
        }

        $nama  = $pengguna->nama;
        $peran = $pengguna->peran;

        DB::transaction(function () use ($pengguna, $pelanggan) {
            if ($pelanggan) {
                DaftarTunggu::where('pelanggan_id', $pelanggan->id)->delete();
                $pelanggan->delete();
            }
            $pengguna->libur()->delete();
            $pengguna->delete();
        });

        return $this->kembali($peran, "Akun {$nama} berhasil dihapus.");
    }

    // ===== Libur fotografer =====
    public function simpanLibur(Request $request, User $pengguna)
    {
        abort_unless($pengguna->isFotografer(), 404);

        $validator = validator($request->all(), [
            'tanggal'    => [
                'required', 'date', 'after_or_equal:today',
                Rule::unique('libur_fotografer', 'tanggal')->where('fotografer_id', $pengguna->id),
            ],
            'keterangan' => 'nullable|string|max:100',
        ], [
            'tanggal.required'       => 'Tanggal libur wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal libur tidak boleh yang sudah lewat.',
            'tanggal.unique'         => 'Tanggal ini sudah tercatat sebagai libur fotografer ini.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator, 'libur')->with('bukaPopup', 'libur-' . $pengguna->id);
        }

        // Fotografer yang sudah punya tugas di tanggal itu tidak bisa diliburkan
        $tugas = Reservasi::where('fotografer_id', $pengguna->id)
            ->whereDate('tanggal', $request->tanggal)
            ->where('status', '!=', 'Dibatalkan')
            ->pluck('kode_reservasi');

        if ($tugas->isNotEmpty()) {
            return back()->with('bukaPopup', 'libur-' . $pengguna->id)->withErrors([
                'tanggal' => "{$pengguna->nama} sudah bertugas di {$tugas->implode(', ')} pada tanggal itu. Ganti fotografer reservasi tersebut dulu.",
            ], 'libur');
        }

        $pengguna->libur()->create($request->only('tanggal', 'keterangan'));

        return back()->with('sukses', "Libur {$pengguna->nama} berhasil dicatat.")
            ->with('bukaPopup', 'libur-' . $pengguna->id);
    }

    public function hapusLibur(LiburFotografer $libur)
    {
        $id = $libur->fotografer_id;
        $libur->delete();

        return back()->with('sukses', 'Tanggal libur dihapus.')->with('bukaPopup', 'libur-' . $id);
    }
}