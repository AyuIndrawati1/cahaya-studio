<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GajiBulanan;
use App\Models\Paket;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GajiController extends Controller
{
    // Periode bulan yang dipilih, contoh: 2026-11
    private function periode(?string $bulan): array
    {
        $bulan = $bulan && preg_match('/^\d{4}-\d{2}$/', $bulan) ? $bulan : now()->format('Y-m');
        $awal  = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();

        return [$bulan, $awal, $awal->copy()->endOfMonth()];
    }

    public function index(Request $request)
    {
        $fiturAktif = Pengaturan::aktif('fitur_gaji');

        if (! $fiturAktif) {
            return view('admin.gaji', ['fiturAktif' => false]);
        }

        Reservasi::catatGajiTertinggal();
        [$bulan, $awal, $akhir] = $this->periode($request->bulan);

        $detail = Reservasi::with(['fotografer', 'paket'])
            ->where('status', 'Selesai')
            ->whereNotNull('fotografer_id')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get();

        $daftarFotografer = User::where('peran', 'Fotografer')->orderBy('nama')->get();
        $bulanan = GajiBulanan::where('periode', $bulan)->get()->keyBy('fotografer_id');

        // Rekap per fotografer (yang aktif atau punya sesi di bulan ini)
        $rekap = $daftarFotografer
            ->filter(fn ($f) => $f->aktif || $detail->where('fotografer_id', $f->id)->isNotEmpty())
            ->map(function (User $f) use ($detail, $bulanan) {
                $sesi  = $detail->where('fotografer_id', $f->id);
                $skema = $f->skemaGaji();

                if ($skema === 'bulanan') {
                    $catatan = $bulanan->get($f->id);
                    $total   = $catatan ? (float) $catatan->jumlah : (float) $f->nilai_gaji;
                    $dibayar = $catatan?->dibayar_pada ? $total : 0;
                } else {
                    $total   = (float) $sesi->sum('gaji');
                    $dibayar = (float) $sesi->whereNotNull('gaji_dibayar_pada')->sum('gaji');
                }

                return [
                    'id'      => $f->id,
                    'nama'    => $f->nama,
                    'skema'   => $skema,
                    'label'   => $f->labelSkemaGaji(),
                    'sesi'    => $sesi->count(),
                    'total'   => $total,
                    'dibayar' => $dibayar,
                    'belum'   => max(0, $total - $dibayar),
                ];
            })->values();

        $daftarPaket = Paket::orderByDesc('aktif')->orderBy('nama_paket')->get();

        return view('admin.gaji', compact('fiturAktif', 'bulan', 'awal', 'rekap', 'detail', 'daftarPaket', 'daftarFotografer'));
    }

    // Tandai gaji fotografer pada satu bulan sudah dibayar
    public function bayar(Request $request)
    {
        $data = $request->validate([
            'fotografer_id' => 'required|exists:pengguna,id',
            'bulan'         => 'required|date_format:Y-m',
        ]);

        [$bulan, $awal, $akhir] = $this->periode($data['bulan']);
        $fotografer = User::findOrFail($data['fotografer_id']);

        if ($fotografer->skemaGaji() === 'bulanan') {
            GajiBulanan::updateOrCreate(
                ['fotografer_id' => $fotografer->id, 'periode' => $bulan],
                ['jumlah' => $fotografer->nilai_gaji, 'dibayar_pada' => now()]
            );
        } else {
            Reservasi::where('fotografer_id', $fotografer->id)
                ->where('status', 'Selesai')
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->whereNull('gaji_dibayar_pada')
                ->where('gaji', '>', 0)
                ->update(['gaji_dibayar_pada' => now()]);
        }

        return back()->with('sukses', "Gaji {$fotografer->nama} periode {$awal->translatedFormat('F Y')} ditandai sudah dibayar.");
    }

    // Gaji per sesi untuk tiap paket (dipakai fotografer dengan cara "Per sesi menurut paket")
    public function aturTarif(Request $request)
    {
        $request->validate([
            'gaji'   => 'required|array',
            'gaji.*' => 'nullable|integer|min:0',
        ], [
            'gaji.*.integer' => 'Gaji harus berupa angka.',
            'gaji.*.min'     => 'Gaji tidak boleh minus.',
        ]);

        foreach ($request->gaji as $paketId => $nilai) {
            Paket::whereKey($paketId)->update(['gaji_fotografer' => (int) $nilai]);
        }

        $this->hitungUlangBelumDibayar();

        return back()->with('sukses', 'Gaji per paket berhasil disimpan.');
    }

    // Cara gaji tiap fotografer
    public function aturSkema(Request $request)
    {
        $request->validate([
            'skema'   => 'required|array',
            'skema.*' => ['required', Rule::in(array_keys(User::SKEMA_GAJI))],
            'nilai'   => 'array',
            'nilai.*' => 'nullable|numeric|min:0',
        ], [
            'skema.*.in'  => 'Cara gaji tidak dikenal.',
            'nilai.*.min' => 'Angka gaji tidak boleh minus.',
        ]);

        foreach ($request->skema as $id => $skema) {
            $nilai = (float) ($request->nilai[$id] ?? 0);

            if ($skema === 'persen' && $nilai > 100) {
                return back()->withErrors(['nilai' => 'Persentase gaji maksimal 100%.'])->withInput();
            }

            User::where('peran', 'Fotografer')->whereKey($id)->update([
                'skema_gaji' => $skema,
                'nilai_gaji' => in_array($skema, ['persen', 'bulanan']) ? $nilai : 0,
            ]);
        }

        $this->hitungUlangBelumDibayar();

        return back()->with('sukses', 'Cara gaji fotografer berhasil disimpan.');
    }

    // Saklar aktif / nonaktif fitur gaji
    public function ubahFitur(Request $request)
    {
        $aktif = $request->boolean('aktif');
        Pengaturan::simpan('fitur_gaji', $aktif ? 1 : 0);

        return redirect()->route('admin.gaji.index')
            ->with('sukses', $aktif ? 'Fitur gaji fotografer diaktifkan.' : 'Fitur gaji fotografer dinonaktifkan.');
    }

    // Sesi yang gajinya belum dibayar dihitung ulang mengikuti pengaturan terbaru
    private function hitungUlangBelumDibayar(): void
    {
        Reservasi::with(['paket', 'fotografer'])
            ->where('status', 'Selesai')
            ->whereNotNull('fotografer_id')
            ->whereNull('gaji_dibayar_pada')
            ->get()
            ->each(function (Reservasi $r) {
                $r->gaji = $r->fotografer?->gajiSesi($r) ?? 0;
                $r->saveQuietly();
            });
    }
}
