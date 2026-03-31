<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class KategoriController extends Controller
{
    // Get all kategori
    public function index()
    {
        try {
            $kategoris = Kategori::all()->map(function ($kategori) {
                return [
                    'id' => $kategori->id_kategori,
                    'kategori' => $kategori->nama_kategori,
                    'gambar' => $kategori->gambar ? asset('storage/' . $kategori->gambar) : null,
                    'created_at' => $kategori->created_at,
                    'updated_at' => $kategori->updated_at,
                ];
            });
            return response()->json($kategoris);
        } catch (\Exception $e) {
            Log::error('Error fetching kategoris: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Create new kategori
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kategori' => 'required|string|max:255',
            'gambar'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // 2MB sesuai limit Vue
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $data = ['nama_kategori' => $request->kategori];

            // Penanganan Gambar Bawaan Laravel
            if ($request->hasFile('gambar')) {
                // Gambar akan otomatis disimpan di storage/app/public/kategori
                $path = $request->file('gambar')->store('kategori', 'public');
                $data['gambar'] = $path;
            }

            $kategori = Kategori::create($data);

            return response()->json([
                'message'  => 'Kategori berhasil ditambahkan',
                'kategori' => [
                    'id'       => $kategori->id_kategori,
                    'kategori' => $kategori->nama_kategori,
                    'gambar'   => $kategori->gambar ? asset('storage/' . $kategori->gambar) : null,
                ]
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating kategori: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menambahkan kategori',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Get single kategori
    public function show($id)
    {
        try {
            $kategori = Kategori::where('id_kategori', $id)->firstOrFail();
            return response()->json([
                'id' => $kategori->id_kategori,
                'kategori' => $kategori->nama_kategori,
                'gambar' => $kategori->gambar ? asset('storage/' . $kategori->gambar) : null,
                'created_at' => $kategori->created_at,
                'updated_at' => $kategori->updated_at,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching kategori: ' . $e->getMessage());
            return response()->json([
                'message' => 'Kategori tidak ditemukan',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    // Update kategori
    public function update(Request $request, $id)
    {
        try {
            $kategori = Kategori::where('id_kategori', $id)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'kategori' => 'required|string|max:255',
                'gambar'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $data = ['nama_kategori' => $request->kategori];

            // Penanganan Update Gambar Bawaan Laravel
            if ($request->hasFile('gambar')) {
                // Hapus gambar lama jika ada
                if ($kategori->gambar && Storage::disk('public')->exists($kategori->gambar)) {
                    Storage::disk('public')->delete($kategori->gambar);
                }

                // Simpan gambar baru
                $path = $request->file('gambar')->store('kategori', 'public');
                $data['gambar'] = $path;
            }

            $kategori->update($data);

            return response()->json([
                'message'  => 'Kategori berhasil diupdate',
                'kategori' => [
                    'id'       => $kategori->id_kategori,
                    'kategori' => $kategori->nama_kategori,
                    'gambar'   => $kategori->gambar ? asset('storage/' . $kategori->gambar) : null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating kategori: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal update kategori',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // Delete kategori
    public function destroy($id)
    {
        try {
            $kategori = Kategori::where('id_kategori', $id)->firstOrFail();

            // Hapus gambar dari storage saat kategori dihapus
            if ($kategori->gambar && Storage::disk('public')->exists($kategori->gambar)) {
                Storage::disk('public')->delete($kategori->gambar);
            }

            $kategori->delete();

            return response()->json([
                'message' => 'Kategori berhasil dihapus'
            ]); 
        } catch (\Exception $e) {
            Log::error('Error deleting kategori: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menghapus kategori',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}