<?php

namespace App\Http\Controllers;

use App\Models\Paket;

class PaketController extends Controller
{
    public function index()
    {
        $paket = Paket::aktif()->orderBy('harga')->get();
        return view('pelanggan.paket', compact('paket'));
    }
}