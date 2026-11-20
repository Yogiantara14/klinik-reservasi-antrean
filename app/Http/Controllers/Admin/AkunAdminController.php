<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAkunAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AkunAdminController extends Controller
{
    public function index(): View
    {
        $akunAdmin = User::query()
            ->where('role', 'admin')
            ->orderBy('username')
            ->paginate(10);

        return view('admin.akun-admin.index', compact('akunAdmin'));
    }

    public function create(): View
    {
        return view('admin.akun-admin.create');
    }

    public function store(SaveAkunAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        User::create([
            'username' => $data['username'],
            'password_hash' => Hash::make($data['password']),
            'role' => 'admin',
        ]);

        return redirect()->route('admin.akun-admin.index')->with('success', 'Akun Admin berhasil ditambahkan.');
    }

    public function edit(User $akunAdmin): View
    {
        abort_unless($akunAdmin->role === 'admin', 404);

        return view('admin.akun-admin.edit', compact('akunAdmin'));
    }

    public function update(SaveAkunAdminRequest $request, User $akunAdmin): RedirectResponse
    {
        abort_unless($akunAdmin->role === 'admin', 404);

        $akunAdmin->update(['password_hash' => Hash::make($request->validated('password'))]);

        return redirect()->route('admin.akun-admin.index')->with('success', 'Kata sandi akun Admin berhasil diubah.');
    }

    public function destroy(User $akunAdmin): RedirectResponse
    {
        abort_unless($akunAdmin->role === 'admin', 404);

        $hasilPenghapusan = DB::transaction(function () use ($akunAdmin): string {
            $akunAdminAktif = User::query()
                ->where('role', 'admin')
                ->lockForUpdate()
                ->get(['id_user']);

            if ($akunAdminAktif->count() <= 1) {
                return 'terakhir';
            }

            if ($akunAdmin->is(auth()->user())) {
                return 'diri_sendiri';
            }

            $akunAdmin->delete();

            return 'berhasil';
        });

        if ($hasilPenghapusan === 'terakhir') {
            return redirect()->route('admin.akun-admin.index')
                ->with('error', 'Akun Admin terakhir tidak dapat dihapus.');
        }

        if ($hasilPenghapusan === 'diri_sendiri') {
            return redirect()->route('admin.akun-admin.index')
                ->with('error', 'Akun Admin yang sedang digunakan tidak dapat dihapus.');
        }

        return redirect()->route('admin.akun-admin.index')->with('success', 'Akun Admin berhasil dihapus.');
    }
}
