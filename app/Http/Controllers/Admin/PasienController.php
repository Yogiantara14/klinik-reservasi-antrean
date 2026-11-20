<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePasienRequest;
use App\Models\Pasien;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasienController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $pasien = Pasien::query()
            ->with('user')
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nama_lengkap', 'like', '%'.$search.'%')
                    ->orWhere('nik', 'like', '%'.$search.'%');
            }))
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pasien.index', compact('pasien'));
    }

    public function create(): View
    {
        $pasienDenganNik = old('nik')
            ? Pasien::query()->where('nik', old('nik'))->first()
            : null;

        return view('admin.pasien.create', compact('pasienDenganNik'));
    }

    public function store(SavePasienRequest $request): RedirectResponse
    {
        Pasien::create($request->validated());

        return redirect()->route('admin.pasien.index')->with('success', 'Data pasien berhasil ditambahkan.');
    }

    public function edit(Pasien $pasien): View
    {
        $pasien->load('user');

        return view('admin.pasien.edit', compact('pasien'));
    }

    public function update(SavePasienRequest $request, Pasien $pasien): RedirectResponse
    {
        $pasien->update($request->validated());

        return redirect()->route('admin.pasien.index')->with('success', 'Data pasien berhasil diperbarui.');
    }
}
