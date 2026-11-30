<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RakController extends Controller
{
    public function index()
    {
        $rak = Rak::orderBy('nama_rak')->get();

        // Jumlah jenis barang dan total stok per rak
        $stok = Barang::selectRaw('lokasi, COUNT(*) as jenis, COALESCE(SUM(stok), 0) as unit')
            ->whereNotNull('lokasi')
            ->groupBy('lokasi')
            ->get()
            ->keyBy('lokasi');

        return view('rak.index', compact('rak', 'stok'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_rak'   => ['required', 'string', 'max:50', 'unique:rak,nama_rak'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'nama_rak.max'      => 'Nama rak maksimal 50 karakter.',
            'nama_rak.unique'   => 'Nama rak sudah terdaftar, gunakan nama lain.',
            'keterangan.max'    => 'Keterangan maksimal 255 karakter.',
        ]);

        $data['nama_rak'] = trim($data['nama_rak']);
        Rak::create($data);

        return redirect()->route('rak.index')->with('success', "Rak {$data['nama_rak']} berhasil ditambahkan.");
    }

    public function update(Request $request, Rak $rak)
    {
        $data = $request->validate([
            'nama_rak'   => ['required', 'string', 'max:50', Rule::unique('rak', 'nama_rak')->ignore($rak->id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'nama_rak.max'      => 'Nama rak maksimal 50 karakter.',
            'nama_rak.unique'   => 'Nama rak sudah dipakai rak lain.',
            'keterangan.max'    => 'Keterangan maksimal 255 karakter.',
        ]);

        $data['nama_rak'] = trim($data['nama_rak']);

        DB::transaction(function () use ($rak, $data) {
            $lama = $rak->nama_rak;
            $rak->update($data);

            // Nama rak berubah: lokasi di data barang ikut disesuaikan
            if ($lama !== $data['nama_rak']) {
                Barang::where('lokasi', $lama)->update(['lokasi' => $data['nama_rak']]);
            }
        });

        return redirect()->route('rak.index')->with('success', "Rak {$data['nama_rak']} berhasil diperbarui.");
    }

    public function destroy(Rak $rak)
    {
        if (Barang::where('lokasi', $rak->nama_rak)->exists()) {
            return redirect()->route('rak.index')
                ->with('error', "Rak {$rak->nama_rak} masih dipakai barang dan tidak bisa dihapus.");
        }

        $rak->delete();

        return redirect()->route('rak.index')->with('success', "Rak {$rak->nama_rak} berhasil dihapus.");
    }
}
