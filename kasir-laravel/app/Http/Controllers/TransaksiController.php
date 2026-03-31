<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Ambil admin_id dari request (dikirim dari frontend)
            $adminId = $request->query('admin_id');
            
            // Query builder dengan kondisi filter
            $query = Transaksi::with(['admin', 'produk'])
                ->orderBy('created_at', 'desc');
            
            // Filter berdasarkan admin_id jika ada
            if ($adminId) {
                $query->where('fid_admin', $adminId);
            }
            
            $transaksis = $query->get()
                ->map(function ($transaksi) {
                    return [
                        'id'                  => $transaksi->transaction_number ?? $transaksi->id_transaksi,
                        'id_numeric'          => $transaksi->id_transaksi,
                        'transaction_number'  => $transaksi->transaction_number,
                        'tanggal_pembelian'   => $transaksi->tanggal_pembelian,
                        'total_harga'         => $transaksi->total_harga,
                        'total_keuntungan'    => $transaksi->total_keuntungan,
                        'admin_id'            => $transaksi->fid_admin,
                        'admin_nama'          => $transaksi->admin ? $transaksi->admin->username : null,
                        'produk_id'           => $transaksi->fid_produk,
                        'produk_nama'         => $transaksi->produk ? $transaksi->produk->nama_produk : null,
                        'customer_nama'       => $transaksi->customer_nama,
                        'customer_phone'      => $transaksi->customer_phone,
                        'customer_email'      => $transaksi->customer_email,
                        'detail'              => $transaksi->detail,
                        'created_at'          => $transaksi->created_at,
                        'updated_at'          => $transaksi->updated_at,
                    ];
                });

            return response()->json($transaksis);
        } catch (\Exception $e) {
            Log::error('Error fetching transaksi: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admin_id'              => 'required|exists:admin,id',
            'total_harga'           => 'required|numeric|min:0',
            'items'                 => 'required|array|min:1',
            'items.*.produk_id'     => 'required|exists:produk,id_produk',
            'items.*.nama_produk'   => 'required|string',
            'items.*.qty'           => 'required|integer|min:1',
            'items.*.harga'         => 'required|numeric|min:0',
            'items.*.subtotal'      => 'required|numeric|min:0',
            'items.*.ketersediaan'  => 'nullable|string',
            'items.*.estimasi'      => 'nullable|string',
            'customer_nama'         => 'nullable|string|max:255',
            'customer_phone'        => 'nullable|string|max:50',
            'customer_email'        => 'nullable|email|max:255',
        ]);

        if ($validator->fails()) {
            Log::error('Validation failed: ' . json_encode($validator->errors()));
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            // cek apakah ada item PO
            $hasPO = false;
            foreach ($request->items as $item) {
                $produkPOCheck = Produk::where('id_produk', $item['produk_id'])->first();
                if ($produkPOCheck && $produkPOCheck->estimasi === '7_hari_kerja') {
                    $hasPO = true;
                    break;
                }
            }

            // validasi data customer untuk PO
            if ($hasPO && (empty($request->customer_nama) || empty($request->customer_phone))) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Nama dan nomor telepon customer wajib diisi untuk pesanan PO.',
                ], 422);
            }

            // generate nomor transaksi
            $fourDigit       = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            $randomString    = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4));
            $transactionNumber = $fourDigit . '-' . $randomString;

            $totalKeuntungan = 0;
            $detailItems     = [];

            // proses setiap item + kurangi stok
            foreach ($request->items as $item) {
                $produk = Produk::where('id_produk', $item['produk_id'])->first();

                if (!$produk) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Produk tidak ditemukan: ' . $item['produk_id']
                    ], 404);
                }

                // VALIDASI stok untuk semua produk
                if ($produk->stok < $item['qty']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => "Stok tidak mencukupi untuk {$produk->nama_produk}. Sisa: {$produk->stok}"
                    ], 400);
                }

                // KURANGI stok untuk semua produk
                $produk->stok -= $item['qty'];
                $produk->save();

                // hitung keuntungan
                $keuntunganPerItem = ($produk->harga_jual - ($produk->modal ?? 0)) * $item['qty'];
                $totalKeuntungan  += $keuntunganPerItem;

                // tipe order (ready / PO)
                $tipeOrder = $produk->estimasi === '7_hari_kerja' ? 'PO_7_hari' : 'ready_stock';

                $detailItems[] = [
                    'produk_id'    => $item['produk_id'],
                    'nama_produk'  => $item['nama_produk'],
                    'qty'          => $item['qty'],
                    'harga'        => $item['harga'],
                    'subtotal'     => $item['subtotal'],
                    'ketersediaan' => $produk->ketersediaan,
                    'estimasi'     => $produk->estimasi,
                    'tipe_order'   => $tipeOrder,
                ];
            }

            // simpan transaksi
            $transaksi = Transaksi::create([
                'transaction_number' => $transactionNumber,
                'tanggal_pembelian'  => now()->toDateString(),
                'total_harga'        => $request->total_harga,
                'fid_admin'          => $request->admin_id,
                'fid_produk'         => $request->items[0]['produk_id'],
                'fid_member'         => null,
                'detail'             => json_encode($detailItems),
                'total_keuntungan'   => $totalKeuntungan,
                'customer_nama'      => $request->customer_nama,
                'customer_phone'     => $request->customer_phone,
                'customer_email'     => $request->customer_email,
            ]);

            DB::commit();

            Log::info('Transaksi berhasil: ' . $transactionNumber);

            return response()->json([
                'success'   => true,
                'message'   => 'Transaksi berhasil',
                'transaksi' => [
                    'id'                 => $transactionNumber,
                    'transaction_number' => $transactionNumber,
                    'id_numeric'         => $transaksi->id_transaksi,
                    'total_harga'        => $request->total_harga,
                    'total_keuntungan'   => $totalKeuntungan,
                    'tanggal'            => now()->toDateTimeString(),
                    'items'              => $detailItems,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating transaksi: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses transaksi',
                'error'   => $e->getMessage(),
                'line'    => $e->getLine(),
                'file'    => basename($e->getFile())
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $transaksi = Transaksi::with(['admin', 'produk'])
                ->where('transaction_number', $id)
                ->orWhere('id_transaksi', $id)
                ->firstOrFail();

            return response()->json([
                'id'                  => $transaksi->transaction_number ?? $transaksi->id_transaksi,
                'id_numeric'          => $transaksi->id_transaksi,
                'transaction_number'  => $transaksi->transaction_number,
                'tanggal_pembelian'   => $transaksi->tanggal_pembelian,
                'total_harga'         => $transaksi->total_harga,
                'total_keuntungan'    => $transaksi->total_keuntungan,
                'admin_id'            => $transaksi->fid_admin,
                'admin_nama'          => $transaksi->admin ? $transaksi->admin->username : null,
                'produk_id'           => $transaksi->fid_produk,
                'produk_nama'         => $transaksi->produk ? $transaksi->produk->nama_produk : null,
                'customer_nama'       => $transaksi->customer_nama,
                'customer_phone'      => $transaksi->customer_phone,
                'customer_email'      => $transaksi->customer_email,
                'detail'              => $transaksi->detail,
                'created_at'          => $transaksi->created_at,
                'updated_at'          => $transaksi->updated_at,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching transaksi: ' . $e->getMessage());
            return response()->json([
                'message' => 'Transaksi tidak ditemukan',
                'error'   => $e->getMessage()
            ], 404);
        }
    }

    public function destroy($id)
    {
        try {
            $transaksi = Transaksi::where('transaction_number', $id)
                ->orWhere('id_transaksi', $id)
                ->firstOrFail();

            $transaksi->delete();

            return response()->json([
                'message' => 'Transaksi berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting transaksi: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal hapus transaksi',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function stats(Request $request)
    {
        try {
            // Ambil admin_id dari request untuk filter
            $adminId = $request->query('admin_id');
            
            // Query builder dengan filter
            $query = Transaksi::query();
            if ($adminId) {
                $query->where('fid_admin', $adminId);
            }
            
            $totalTransaksi     = (clone $query)->count();
            $totalPendapatan    = (clone $query)->sum('total_harga');
            $totalKeuntungan    = (clone $query)->sum('total_keuntungan');
            
            // Transaksi hari ini
            $queryToday = Transaksi::whereDate('tanggal_pembelian', today());
            if ($adminId) {
                $queryToday->where('fid_admin', $adminId);
            }
            $transaksiHariIni   = $queryToday->count();
            $pendapatanHariIni  = $queryToday->sum('total_harga');

            return response()->json([
                'total_transaksi'     => $totalTransaksi,
                'total_pendapatan'    => $totalPendapatan,
                'total_keuntungan'    => $totalKeuntungan,
                'transaksi_hari_ini'  => $transaksiHariIni,
                'pendapatan_hari_ini' => $pendapatanHariIni,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching stats: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function byDateRange(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'admin_id'   => 'nullable|exists:admin,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $adminId = $request->query('admin_id');
            
            $query = Transaksi::with(['admin', 'produk'])
                ->whereBetween('tanggal_pembelian', [$request->start_date, $request->end_date])
                ->orderBy('created_at', 'desc');
            
            // Filter berdasarkan admin_id jika ada
            if ($adminId) {
                $query->where('fid_admin', $adminId);
            }
            
            $transaksis = $query->get()
                ->map(function ($transaksi) {
                    return [
                        'id'                  => $transaksi->transaction_number ?? $transaksi->id_transaksi,
                        'transaction_number'  => $transaksi->transaction_number,
                        'tanggal_pembelian'   => $transaksi->tanggal_pembelian,
                        'total_harga'         => $transaksi->total_harga,
                        'total_keuntungan'    => $transaksi->total_keuntungan,
                        'admin_nama'          => $transaksi->admin ? $transaksi->admin->username : null,
                        'produk_nama'         => $transaksi->produk ? $transaksi->produk->nama_produk : null,
                        'customer_nama'       => $transaksi->customer_nama,
                        'customer_phone'      => $transaksi->customer_phone,
                        'customer_email'      => $transaksi->customer_email,
                        'detail'              => $transaksi->detail,
                    ];
                });

            $totalPendapatan = $transaksis->sum('total_harga');
            $totalKeuntungan = $transaksis->sum('total_keuntungan');

            return response()->json([
                'transaksis' => $transaksis,
                'summary'    => [
                    'total_transaksi'  => $transaksis->count(),
                    'total_pendapatan' => $totalPendapatan,
                    'total_keuntungan' => $totalKeuntungan,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching transaksi by date range: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
