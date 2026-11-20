<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home');
    }

    public function dashboard(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'pasien' => redirect()->route('pasien.reservasi-saya'),
            'dokter' => redirect()->route('dokter.jadwal-saya'),
        };
    }

    public function adminDashboard(): View
    {
        return view('pages.dashboard', ['role' => 'admin', 'title' => 'Dashboard']);
    }

    public function reservasiSaya(): View
    {
        return view('pages.dashboard', ['role' => 'pasien', 'title' => 'Reservasi Saya']);
    }

    public function jadwalSaya(): View
    {
        return view('pages.dashboard', ['role' => 'dokter', 'title' => 'Jadwal Saya']);
    }
}
