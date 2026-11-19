<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalOperasional;
use App\Models\Reservasi;
use App\Models\TanggalLibur;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    // Halaman Jadwal Operasional (kalender + pop up jam buka & tanggal libur)
    public function index()
    {
        $jadwal = JadwalOperasional::orderBy('id')->get();
        $libur  = TanggalLibur::whereDate('tanggal', '>=', today())->orderBy('tanggal')->get();

        // Jam operasional -> jam kerja di kalender (Minggu = 0, Senin = 1, ...)
        $nomorHari = ['Minggu' => 0, 'Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
        $jamKerja = $jadwal->where('libur', false)->map(fn ($j) => [
            'daysOfWeek' => [$nomorHari[$j->hari]],
            'startTime'  => substr($j->jam_buka, 0, 5),
            'endTime'    => substr($j->jam_tutup, 0, 5),
        ])->values();

        $jamAwal  = substr($jadwal->min('jam_buka') ?? '07:00', 0, 5);
        $jamAkhir = substr($jadwal->max('jam_tutup') ?? '21:00', 0, 5);

        return view('admin.jadwal', compact('jadwal', 'libur', 'jamKerja', 'jamAwal', 'jamAkhir'));
    }

    // Data reservasi & tanggal libur untuk kalender
    public function data(Request $request)
    {
        $request->validate(['start' => 'required|date', 'end' => 'required|date']);
        $dari   = substr($request->start, 0, 10);
        $sampai = substr($request->end, 0, 10);

        $warna = [
            'Terkonfirmasi'       => ['#0d6efd', '#ffffff'],
            'Menunggu Pembayaran' => ['#ffc107', '#000000'],
            'Selesai'             => ['#198754', '#ffffff'],
        ];

        $reservasi = Reservasi::with(['pelanggan', 'paket', 'fotografer'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->where('status', '!=', 'Dibatalkan')
            ->get()
            ->map(fn ($r) => [
                'id'              => $r->id,
                'title'           => "{$r->kode_reservasi} · {$r->paket->nama_paket}",
                'start'           => $r->tanggal->toDateString() . 'T' . $r->jam_mulai,
                'end'             => $r->tanggal->toDateString() . 'T' . $r->jam_selesai,
                'backgroundColor' => $warna[$r->status][0] ?? '#6c757d',
                'borderColor'     => $warna[$r->status][0] ?? '#6c757d',
                'textColor'       => $warna[$r->status][1] ?? '#ffffff',
                'url'             => route('admin.reservasi.detail', $r),
                'extendedProps'   => [
                    'kode'       => $r->kode_reservasi,
                    'pelanggan'  => $r->pelanggan->nama,
                    'fotografer' => $r->fotografer->nama ?? 'Belum ditugaskan',
                    'status'     => $r->status,
                ],
            ]);

        $libur = TanggalLibur::whereBetween('tanggal', [$dari, $sampai])->get()->map(fn ($l) => [
            'start'           => $l->tanggal->toDateString(),
            'allDay'          => true,
            'display'         => 'background',
            'backgroundColor' => '#f8d7da',
            'title'           => 'Libur: ' . ($l->keterangan ?? ''),
        ]);

        return response()->json($reservasi->concat($libur)->values());
    }

    // Cari reservasi berdasarkan kode
    public function cari(Request $request)
    {
        $r = Reservasi::where('kode_reservasi', strtoupper(trim($request->kode ?? '')))->first();

        if (! $r) {
            return response()->json(['pesan' => 'Kode reservasi tidak ditemukan.'], 404);
        }

        return response()->json([
            'id'      => $r->id,
            'tanggal' => $r->tanggal->toDateString(),
            'jam'     => substr($r->jam_mulai, 0, 5),
            'status'  => $r->status,
        ]);
    }

    // Simpan jam buka/tutup 7 hari sekaligus
    public function perbaruiJadwal(Request $request)
    {
        $request->validate([
            'jadwal'             => 'required|array',
            'jadwal.*.jam_buka'  => 'required|date_format:H:i',
            'jadwal.*.jam_tutup' => 'required|date_format:H:i',
        ], [
            'jadwal.*.jam_buka.required'  => 'Jam buka wajib diisi.',
            'jadwal.*.jam_tutup.required' => 'Jam tutup wajib diisi.',
            'jadwal.*.date_format'        => 'Format jam tidak valid.',
        ]);

        foreach ($request->jadwal as $id => $j) {
            $hari = JadwalOperasional::find($id);
            if (! $hari) continue;

            if (empty($j['libur']) && $j['jam_tutup'] <= $j['jam_buka']) {
                return back()->withInput()->with('bukaPopup', 'popupJam')
                    ->withErrors(['jadwal' => "Jam tutup hari {$hari->hari} harus setelah jam buka."]);
            }
        }

        foreach ($request->jadwal as $id => $j) {
            JadwalOperasional::where('id', $id)->update([
                'jam_buka'  => $j['jam_buka'],
                'jam_tutup' => $j['jam_tutup'],
                'libur'     => ! empty($j['libur']),
            ]);
        }

        return back()->with('sukses', 'Jam operasional berhasil disimpan.');
    }

    public function simpanLibur(Request $request)
    {
        $validator = validator($request->all(), [
            'tanggal'    => 'required|date|after_or_equal:today|unique:tanggal_libur,tanggal',
            'keterangan' => 'nullable|string|max:100',
        ], [
            'tanggal.required'       => 'Tanggal libur wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal libur tidak boleh tanggal yang sudah lewat.',
            'tanggal.unique'         => 'Tanggal ini sudah tercatat sebagai hari libur.',
        ]);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator)->with('bukaPopup', 'popupLibur');
        }

        TanggalLibur::create($request->only('tanggal', 'keterangan'));

        return back()->with('sukses', 'Tanggal libur berhasil ditambahkan.')->with('bukaPopup', 'popupLibur');
    }

    public function hapusLibur(TanggalLibur $tanggalLibur)
    {
        $tanggalLibur->delete();

        return back()->with('sukses', 'Tanggal libur dihapus.')->with('bukaPopup', 'popupLibur');
    }
}