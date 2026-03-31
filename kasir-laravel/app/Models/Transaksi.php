<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'transaction_number',
        'tanggal_pembelian',
        'total_harga',
        'fid_admin',
        'fid_produk',
        'fid_member',
        'detail',
        'total_keuntungan',
        'customer_nama',  
        'customer_phone', 
        'customer_email',   
    ];

    protected $casts = [
        'total_harga'       => 'decimal:2',
        'total_keuntungan'  => 'decimal:2',
        'tanggal_pembelian' => 'date',
        'detail'            => 'array',  
    ];

    // Relasi ke admin (kasir)
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'fid_admin', 'id');
    }

    // Relasi ke produk utamanya (jika ada)
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'fid_produk', 'id_produk');
    }
}
