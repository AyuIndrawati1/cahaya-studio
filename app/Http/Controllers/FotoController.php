<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    // Foto hanya bisa dilihat admin, fotografer yang bertugas,
    // atau fotografer mana pun jika sesinya "Foto sendiri" (tanpa fotografer)
    public function lihat(Request $request, Foto $foto)
    {
        $user      = $request->user();
        $reservasi = $foto->galeri->reservasi;

        $bolehLihat = $user->isAdmin()
            || (int) $reservasi->fotografer_id === (int) $user->id
            || (is_null($reservasi->fotografer_id) && $user->isFotografer());

        abort_unless($bolehLihat, 403);
        abort_unless(Storage::disk('local')->exists($foto->path), 404);

        return Storage::disk('local')->response($foto->path);
    }
}
