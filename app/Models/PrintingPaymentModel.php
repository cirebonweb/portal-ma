<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class PrintingPaymentModel extends Model
{
    protected $table = 'dp_nota_bayar';

    public function history(): BaseBuilder
    {
        return $this->db->table('dp_nota_bayar b')
            ->select('b.id,b.nota_id,b.urutan,b.tgl_bayar,b.shift,b.metode_bayar,b.uang_terima,b.uang_kembali,b.uang_bayar,b.created_at,b.is_legacy,n.no_nota,k.nama AS konsumen,u.username AS petugas,l.status_bayar')
            ->select('b.bukti_bayar IS NOT NULL AS has_proof', false)
            ->join('dp_nota n', 'n.id=b.nota_id')->join('konsumen k', 'k.id=n.konsumen_id')
            ->join('users u', 'u.id=b.user_id', 'left')->join('dp_laporan_isi l', 'l.nota_bayar_id=b.id', 'left');
    }
}