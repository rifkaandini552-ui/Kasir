<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProdukController extends Controller
{
    public function index()
    {
        try {
            $produks = Produk::with('kategori')->get()->map(function ($produk) {
                return [
                    'id' => $produk->id_produk,
                    'nama_produk' => $produk->nama_produk,
                    'stok' => $produk->stok,
                    'modal' => $produk->modal,
                    'harga_jual' => $produk->harga_jual,
                    'harga' => $produk->harga_jual,
                    'keuntungan' => $produk->keuntungan,
                    'fid_kategori' => $produk->fid_kategori,
                    'kategori_id' => $produk->fid_kategori,
                    'kategori_nama' => $produk->kategori ? $produk->kategori->nama_kategori : null,
                    'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                    'deskripsi' => $produk->deskripsi,
                    'ketersediaan' => $produk->ketersediaan,
                    'estimasi' => $produk->estimasi,
                    'barcode' => $produk->barcode,
                ];
            });

            return response()->json($produks);
        } catch (\Exception $e) {
            Log::error('Error fetching produks: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_produk' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'fid_kategori' => 'required|exists:kategori,id_kategori',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', 
            'modal' => 'nullable|numeric|min:0',
            'deskripsi' => 'nullable|string',
            'ketersediaan' => 'nullable|string',
            'estimasi' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Data langsung diambil dari request, barcode akan diurus otomatis oleh Model
            $data = [
                'nama_produk' => $request->nama_produk,
                'fid_kategori' => $request->fid_kategori,
                'stok' => $request->stok,
                'harga_jual' => $request->harga_jual,
                'modal' => $request->modal ?? 0,
                'deskripsi' => $request->deskripsi ?? null,
                'ketersediaan' => $request->ketersediaan ?? 'Tersedia',
                'estimasi' => $request->estimasi ?? null,
            ];

            // Calculate profit
            if ($request->modal && $request->harga_jual) {
                $data['keuntungan'] = $request->harga_jual - $request->modal;
            } else {
                $data['keuntungan'] = $request->harga_jual;
            }

            // Penanganan Gambar Bawaan Laravel
            if ($request->hasFile('gambar')) {
                // Otomatis tersimpan di storage/app/public/produk
                $path = $request->file('gambar')->store('produk', 'public');
                $data['gambar'] = $path;
            }

            $produk = Produk::create($data);

            return response()->json([
                'message' => 'Produk berhasil ditambahkan',
                'produk' => [
                    'id' => $produk->id_produk,
                    'barcode' => $produk->barcode, // Ini akan terisi otomatis dari Model!
                    'nama_produk' => $produk->nama_produk,
                    'stok' => $produk->stok,
                    'harga_jual' => $produk->harga_jual,
                    'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                ]
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating produk: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menambahkan produk',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $produk = Produk::with('kategori')->where('id_produk', $id)->firstOrFail();

            return response()->json([
                'id' => $produk->id_produk,
                'nama_produk' => $produk->nama_produk,
                'stok' => $produk->stok,
                'modal' => $produk->modal,
                'harga_jual' => $produk->harga_jual,
                'keuntungan' => $produk->keuntungan,
                'fid_kategori' => $produk->fid_kategori,
                'kategori_id' => $produk->fid_kategori,
                'kategori_nama' => $produk->kategori ? $produk->kategori->nama_kategori : null,
                'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                'deskripsi' => $produk->deskripsi,
                'ketersediaan' => $produk->ketersediaan,
                'estimasi' => $produk->estimasi,
                'barcode' => $produk->barcode,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching produk: ' . $e->getMessage());
            return response()->json([
                'message' => 'Produk tidak ditemukan',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $produk = Produk::where('id_produk', $id)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'nama_produk' => 'required|string|max:255',
                'stok' => 'required|integer|min:0',
                'harga_jual' => 'required|numeric|min:0',
                'fid_kategori' => 'required|exists:kategori,id_kategori',
                'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'modal' => 'nullable|numeric|min:0',
                'deskripsi' => 'nullable|string',
                'ketersediaan' => 'nullable|string',
                'estimasi' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Set data dengan default value
            $data = [
                'nama_produk' => $request->nama_produk,
                'fid_kategori' => $request->fid_kategori,
                'stok' => $request->stok,
                'harga_jual' => $request->harga_jual,
                'modal' => $request->modal ?? $produk->modal ?? 0,
                'deskripsi' => $request->deskripsi ?? $produk->deskripsi ?? null,
                'ketersediaan' => $request->ketersediaan ?? $produk->ketersediaan ?? 'Tersedia',
                'estimasi' => $request->estimasi ?? $produk->estimasi ?? null,
            ];

            // Calculate profit
            if ($data['modal'] && $request->harga_jual) {
                $data['keuntungan'] = $request->harga_jual - $data['modal'];
            } else {
                $data['keuntungan'] = $request->harga_jual;
            }

            // Penanganan Update Gambar Bawaan Laravel
            if ($request->hasFile('gambar')) {
                // Hapus gambar lama jika ada menggunakan Storage Laravel
                if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
                    Storage::disk('public')->delete($produk->gambar);
                }

                // Simpan gambar baru
                $path = $request->file('gambar')->store('produk', 'public');
                $data['gambar'] = $path;
            }

            $produk->update($data);

            return response()->json([
                'message' => 'Produk berhasil diupdate',
                'produk' => [
                    'id' => $produk->id_produk,
                    'nama_produk' => $produk->nama_produk,
                    'stok' => $produk->stok,
                    'modal' => $produk->modal,
                    'harga_jual' => $produk->harga_jual,
                    'keuntungan' => $produk->keuntungan,
                    'kategori_id' => $produk->fid_kategori,
                    'kategori_nama' => $produk->kategori ? $produk->kategori->nama_kategori : null,
                    'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating produk: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal update produk',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $produk = Produk::where('id_produk', $id)->firstOrFail();

            // Delete image menggunakan Storage Laravel
            if ($produk->gambar && Storage::disk('public')->exists($produk->gambar)) {
                Storage::disk('public')->delete($produk->gambar);
            }

            $produk->delete();

            return response()->json([
                'message' => 'Produk berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting produk: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menghapus produk',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function findByBarcode($barcode)
    {
        try {
            $produk = Produk::with('kategori')
                ->where('barcode', $barcode)
                ->first();

            if (!$produk) {
                return response()->json([
                    'message' => 'Produk dengan barcode tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'id_produk'     => $produk->id_produk,
                'id'            => $produk->id_produk,
                'barcode'       => $produk->barcode,
                'nama_produk'   => $produk->nama_produk,
                'harga_jual'    => $produk->harga_jual,
                'harga'         => $produk->harga_jual,
                'stok'          => $produk->stok,
                'fid_kategori'  => $produk->fid_kategori,
                'kategori_nama' => $produk->kategori ? $produk->kategori->nama_kategori : null,
                'gambar'        => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                'ketersediaan'  => $produk->ketersediaan,
                'estimasi'      => $produk->estimasi,
            ]);
        } catch (\Exception $e) {
            Log::error('Error finding produk by barcode: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error mencari produk',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}