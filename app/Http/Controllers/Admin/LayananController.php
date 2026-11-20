<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveLayananRequest;
use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function index(Request $request): View
    {
        $layanan = Layanan::query()
            ->when($request->string('search')->trim()->value(), fn ($query, $search) => $query
                ->where('nama_layanan', 'like', '%'.$search.'%'))
            ->orderBy('nama_layanan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.layanan.index', compact('layanan'));
    }

    public function create(): View
    {
        return view('admin.layanan.create');
    }

    public function store(SaveLayananRequest $request): RedirectResponse
    {
        Layanan::create($request->validated());

        return redirect()->route('admin.layanan.index')->with('success', 'Data layanan berhasil ditambahkan.');
    }

    public function edit(Layanan $layanan): View
    {
        return view('admin.layanan.edit', compact('layanan'));
    }

    public function update(SaveLayananRequest $request, Layanan $layanan): RedirectResponse
    {
        $layanan->update($request->validated());

        return redirect()->route('admin.layanan.index')->with('success', 'Data layanan berhasil diperbarui.');
    }

    public function destroy(Layanan $layanan): RedirectResponse
    {
        if ($layanan->jadwalPraktik()->exists() || $layanan->reservasi()->exists()) {
            return redirect()->route('admin.layanan.index')
                ->with('error', 'Layanan tidak dapat dihapus karena sudah digunakan pada jadwal praktik atau reservasi.');
        }

        $layanan->delete();

        return redirect()->route('admin.layanan.index')->with('success', 'Data layanan berhasil dihapus.');
    }
}
