<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TipeKamar;
use App\Models\TipeKamarFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TipeKamarController extends Controller
{
    // Menampilkan daftar tipe kamar.
    public function index(): View
    {
        $tipeKamars = TipeKamar::orderBy('id_tipe_kamar', 'asc')->get();

        return view('admin.tipe_kamars.index', compact('tipeKamars'));
    }

    // Menampilkan form tambah tipe kamar.
    public function create(): View
    {
        return view('admin.tipe_kamars.create');
    }

    // Menyimpan tipe kamar baru.
    public function store(Request $request): RedirectResponse
    {
        // Validasi Input
        $validatedData = $request->validate([
            'nama_tipe_kamar' => ['required', 'string', 'max:255', Rule::unique('tipe_kamars', 'nama_tipe_kamar')],
            'harga_per_malam' => ['required', 'numeric', 'min:0'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        // Logika Upload Gambar
        if ($request->hasFile('foto')) {
            $image = $request->file('foto');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('img'), $imageName);

            // Menyimpan path ke array data yang akan disimpan ke DB
            $validatedData['foto_url'] = '/img/' . $imageName;
        }

        // Menghapus key foto karena kita menyimpan foto_url di database
        unset($validatedData['foto'], $validatedData['fotos']);

        // Menyimpan ke Database
        $tipeKamar = TipeKamar::create($validatedData);

        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $index => $galleryImage) {
                $name = time() . '_' . $index . '_' . $galleryImage->getClientOriginalName();
                $galleryImage->move(public_path('img'), $name);
                $tipeKamar->fotos()->create([
                    'foto_url' => '/img/' . $name,
                    'urutan' => $index,
                ]);
            }
        }

        return redirect()->route('admin.tipe_kamars.index')
            ->with('success', 'Tipe kamar berhasil ditambahkan!');
    }

    // Menampilkan form edit tipe kamar.
    public function edit(TipeKamar $tipeKamar): View
    {
        return view('admin.tipe_kamars.edit', compact('tipeKamar'));
    }

    // Memperbarui tipe kamar.
    public function update(Request $request, TipeKamar $tipeKamar): RedirectResponse
    {
        // Validasi Input
        $validatedData = $request->validate([
            'nama_tipe_kamar' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tipe_kamars', 'nama_tipe_kamar')->ignore($tipeKamar->id_tipe_kamar, 'id_tipe_kamar')
            ],
            'harga_per_malam' => ['required', 'numeric', 'min:0'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        // Logika Upload Gambar (Update)
        if ($request->hasFile('foto')) {
            // Menghapus foto lama jika ada dan file fisiknya eksis
            if ($tipeKamar->foto_url && File::exists(public_path($tipeKamar->foto_url))) {
                File::delete(public_path($tipeKamar->foto_url));
            }

            // Upload foto baru
            $image = $request->file('foto');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('img'), $imageName);

            $validatedData['foto_url'] = '/img/' . $imageName;
        }

        // Menghapus key foto dari array validated agar tidak error saat update (karena kolom foto tidak ada di DB)
        unset($validatedData['foto'], $validatedData['fotos']);

        // Update Database
        $tipeKamar->update($validatedData);

        if ($request->hasFile('fotos')) {
            $startOrder = (int) $tipeKamar->fotos()->max('urutan') + 1;
            foreach ($request->file('fotos') as $index => $galleryImage) {
                $name = time() . '_' . ($startOrder + $index) . '_' . $galleryImage->getClientOriginalName();
                $galleryImage->move(public_path('img'), $name);
                $tipeKamar->fotos()->create([
                    'foto_url' => '/img/' . $name,
                    'urutan' => $startOrder + $index,
                ]);
            }
        }

        return redirect()->route('admin.tipe_kamars.index')
            ->with('success', 'Tipe kamar berhasil diperbarui!');
    }

    // Menghapus tipe kamar.
    public function destroy(TipeKamar $tipeKamar): RedirectResponse
    {
        // Cek Relasi: Apakah tipe kamar ini sedang digunakan oleh data kamar?
        if ($tipeKamar->kamars()->count() > 0) {
            return redirect()->route('admin.tipe_kamars.index')
                ->with('error', 'Tidak dapat menghapus tipe kamar karena masih ada kamar yang terkait.');
        }

        // Menghapus file foto fisik jika ada
        if ($tipeKamar->foto_url && File::exists(public_path($tipeKamar->foto_url))) {
            File::delete(public_path($tipeKamar->foto_url));
        }

        // Menghapus data dari database
        $tipeKamar->delete();

        return redirect()->route('admin.tipe_kamars.index')
            ->with('success', 'Tipe kamar berhasil dihapus!');
    }

    // Menghapus satu foto galeri milik tipe kamar.
    public function destroyFoto(TipeKamarFoto $foto): RedirectResponse
    {
        if ($foto->foto_url && File::exists(public_path($foto->foto_url))) {
            File::delete(public_path($foto->foto_url));
        }

        $foto->delete();

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }
}
