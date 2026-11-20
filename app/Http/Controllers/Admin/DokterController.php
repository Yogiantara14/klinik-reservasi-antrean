<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDokterRequest;
use App\Models\Dokter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DokterController extends Controller
{
    public function index(): View
    {
        $dokter = Dokter::query()
            ->with(['user', 'jadwalPraktik'])
            ->orderBy('nama_dokter')
            ->paginate(10);

        return view('admin.dokter.index', compact('dokter'));
    }

    public function create(): View
    {
        return view('admin.dokter.create');
    }

    public function store(SaveDokterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'role' => 'dokter',
            ]);

            Dokter::create([
                'id_user' => $user->id_user,
                'nama_dokter' => $data['nama_dokter'],
                'spesialisasi' => $data['spesialisasi'],
            ]);
        });

        return redirect()->route('admin.dokter.index')->with('success', 'Data dokter dan akun berhasil ditambahkan.');
    }

    public function edit(Dokter $dokter): View
    {
        $dokter->load('user');

        return view('admin.dokter.edit', compact('dokter'));
    }

    public function update(SaveDokterRequest $request, Dokter $dokter): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $dokter): void {
            $dokter->update([
                'nama_dokter' => $data['nama_dokter'],
                'spesialisasi' => $data['spesialisasi'],
            ]);
            $dokter->user->update(['username' => $data['username']]);

            if (filled($data['password'] ?? null)) {
                $dokter->user->update(['password_hash' => Hash::make($data['password'])]);
            }
        });

        return redirect()->route('admin.dokter.index')->with('success', 'Data dokter dan akun berhasil diperbarui.');
    }

    public function destroy(Dokter $dokter): RedirectResponse
    {
        if ($dokter->jadwalPraktik()->exists()) {
            return redirect()->route('admin.dokter.index')
                ->with('error', 'Dokter tidak dapat dihapus karena masih memiliki jadwal praktik.');
        }

        DB::transaction(function () use ($dokter): void {
            $user = $dokter->user;
            $dokter->delete();
            $user->delete();
        });

        return redirect()->route('admin.dokter.index')->with('success', 'Data dokter dan akun berhasil dihapus.');
    }
}
