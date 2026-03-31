<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        try {
            $start = $request->start ?? date('Y-m-d', strtotime('-30 days'));
            $end = $request->end ?? date('Y-m-d');

            $transaksi = Transaksi::with('admin')
                ->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
                ->orderBy('created_at', 'desc')
                ->get();

            $summary = [
                'transaksi'     => $transaksi->count(),
                'omzet'         => $transaksi->sum('total_harga'),
                'produk_terjual'=> 0,
                'kasir_aktif'   => $transaksi->groupBy('fid_admin')->count(),
            ];
            $detail = [];
            foreach ($transaksi as $trx) {
                $trs_detail = json_decode($trx->detail, true);
                if (!$trs_detail) continue;

                if (isset($trs_detail[0])) { // Array
                    foreach ($trs_detail as $item) {
                        $detail[] = [
                            'id'      => $trx->id_transaksi,
                            'tanggal' => $trx->created_at->format('d/m/Y H:i'),
                            'kasir'   => $trx->admin ? $trx->admin->username : '-',
                            'produk'  => $item['nama_produk'] ?? $item['produk'] ?? '',
                            'jumlah'  => $item['qty'] ?? $item['jumlah'] ?? 0,
                            'total'   => $item['subtotal'] ?? 0,
                        ];
                        $summary['produk_terjual'] += (int) ($item['qty'] ?? $item['jumlah'] ?? 0);
                    }
                } else { // Object/single
                    $detail[] = [
                        'id'      => $trx->id_transaksi,
                        'tanggal' => $trx->created_at->format('d/m/Y H:i'),
                        'kasir'   => $trx->admin ? $trx->admin->username : '-',
                        'produk'  => $trs_detail['nama_produk'] ?? $trs_detail['produk'] ?? '',
                        'jumlah'  => $trs_detail['qty'] ?? $trs_detail['jumlah'] ?? 0,
                        'total'   => $trs_detail['subtotal'] ?? 0,
                    ];
                    $summary['produk_terjual'] += (int) ($trs_detail['qty'] ?? $trs_detail['jumlah'] ?? 0);
                }
            }

            return response()->json([
                'summary' => $summary,
                'detail' => $detail
            ]);
        } catch (\Exception $e) {
            Log::error('Error laporan: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function export(Request $request)
    {
        try {
            $start = $request->start ?? date('Y-m-d', strtotime('-30 days'));
            $end = $request->end ?? date('Y-m-d');

            $transaksi = Transaksi::with('admin')
                ->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
                ->orderBy('created_at', 'desc')
                ->get();

            $rows = [];
            foreach ($transaksi as $trx) {
                $trs_detail = json_decode($trx->detail, true);
                if (!$trs_detail) continue;

                if (isset($trs_detail[0])) {
                    foreach($trs_detail as $item) {
                        $rows[] = [
                            $trx->created_at->format('d/m/Y H:i'),
                            $trx->admin ? $trx->admin->username : '-',
                            $item['nama_produk'] ?? $item['produk'] ?? '',
                            $item['qty'] ?? $item['jumlah'] ?? 0,
                            $item['subtotal'] ?? 0
                        ];
                    }
                } else {
                    $rows[] = [
                        $trx->created_at->format('d/m/Y H:i'),
                        $trx->admin ? $trx->admin->username : '-',
                        $trs_detail['nama_produk'] ?? $trs_detail['produk'] ?? '',
                        $trs_detail['qty'] ?? $trs_detail['jumlah'] ?? 0,
                        $trs_detail['subtotal'] ?? 0
                    ];
                }
            }

            $filename = "laporan_{$start}_to_{$end}.csv";
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function() use ($rows) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Tanggal', 'Kasir', 'Produk', 'Jumlah', 'Total']);
                foreach ($rows as $row) {
                    fputcsv($file, $row);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            Log::error('Error export laporan: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
