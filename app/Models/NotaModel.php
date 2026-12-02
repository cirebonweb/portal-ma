<?php

namespace App\Models;

use CodeIgniter\Model;

/** Pembacaan snapshot, termasuk master nonaktif dan pecahan legacy. */
class NotaModel extends Model
{
    protected $table = 'dp_nota';
    protected $returnType = 'object';

    public function salesByDay(\DateTimeImmutable $start): array
    {
        return $this->db->table($this->table)->select('tgl_nota,status_nota,COUNT(*) AS nota_count,SUM(total) AS nominal')
            ->where('tgl_nota >=', $start->format('Y-m-d'))->where('tgl_nota <', $start->modify('+1 month')->format('Y-m-d'))
            ->groupBy(['tgl_nota', 'status_nota'])->get()->getResultArray();
    }

    public function tabel()
    {
        return $this->db->table('dp_nota a')->select('a.*, b.nama AS konsumen')
            ->join('konsumen b', 'b.id=a.konsumen_id', 'left');
    }

    public function detail(int $id, bool $hpp): ?array
    {
        $header = $this->tabel()->select('b.whatsapp')->where('a.id', $id)->get()->getRowArray();
        if (!$header) return null;
        $fields = 'i.id,i.urutan_item,i.kode,i.produk_id,i.finishing_id,i.tema,i.finishing_custom,i.lebar,i.panjang,i.luas,i.qty,i.target_selesai,i.kategori_snapshot,i.rumus_snapshot,i.harga,i.promo_nominal,i.jumlah,i.alokasi_diskon,i.jumlah_bersih,i.harga_min,i.status_cetak,i.qty_diambil,i.status_barang,i.keterangan_legacy,p.nama AS produk,f.nama AS finishing';
        if ($hpp) $fields .= ',i.hpp_satuan,i.hpp_total';
        $items = $this->db->table('dp_nota_isi i')->select($fields)->join('dp_produk p', 'p.id=i.produk_id', 'left')
            ->join('dp_finishing f', 'f.id=i.finishing_id', 'left')->where('i.nota_id', $id)->orderBy('i.urutan_item')->get()->getResultArray();
        return ['header' => $header, 'items' => $items];
    }
}