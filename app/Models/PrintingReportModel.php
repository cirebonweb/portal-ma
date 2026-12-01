<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class PrintingReportModel extends Model
{
    protected $table = 'dp_laporan';

    public function revision(array $header, array $details, array $refunds, mixed $lastLog): string
    {
        $normalize = static function (array $row, array $exclude): array {
            $row = array_diff_key($row, array_fill_keys($exclude, true));
            ksort($row);
            return array_map(static fn ($value) => $value === null ? null : (string) $value, $row);
        };
        return hash('sha256', json_encode([
            $normalize($header, ['petugas_serah', 'petugas_terima', 'petugas_tahu', 'petugas_kunci']),
            array_map(static fn ($row) => $normalize($row, ['no_nota', 'nama_master']), $details),
            array_map(static fn ($row) => $normalize($row, ['no_nota']), $refunds),
            (string) ($lastLog ?? '0'),
        ], JSON_THROW_ON_ERROR));
    }

    public function currentRevision(array $header): string
    {
        $id = (int) $header['id'];
        $last = $this->db->table('dp_laporan_log')->selectMax('id')->where('laporan_id', $id)->get()->getRow()->id;
        return $this->revision($header, $this->details($id), $this->refunds($id), $last);
    }

    public function headers(): BaseBuilder
    {
        return $this->db->table('dp_laporan l')->select('l.*,s.username AS petugas_serah,t.username AS petugas_terima,k.username AS petugas_tahu,x.username AS petugas_kunci')
            ->join('users s', 's.id=l.user_serah', 'left')->join('users t', 't.id=l.user_terima', 'left')
            ->join('users k', 'k.id=l.user_tahu', 'left')->join('users x', 'x.id=l.terkunci_oleh', 'left');
    }

    public function details(int $id): array
    {
        return $this->db->table('dp_laporan_isi i')->select('i.*,n.no_nota,k.nama AS nama_master,b.uang_terima,b.uang_kembali,b.uang_bayar,b.bukti_bayar,b.urutan,b.metode_bayar AS metode_pembayaran')
            ->join('dp_nota_bayar b', 'b.id=i.nota_bayar_id', 'left')
            ->join('dp_nota n', 'n.id=i.nota_id', 'left')->join('konsumen k', 'k.id=n.konsumen_id', 'left')
            ->where('i.laporan_id', $id)->orderBy('i.id')->get()->getResultArray();
    }

    public function gross(int $id): array
    {
        return $this->db->table('dp_laporan_isi')->select('metode_bayar,SUM(pemasukan) AS total')
            ->where('laporan_id', $id)->groupBy('metode_bayar')->get()->getResultArray();
    }

    public function refunds(int $id): array
    {
        return $this->db->table('dp_nota_refund r')->select('r.*,n.no_nota')
            ->join('dp_nota n', 'n.id=r.nota_id')->where('r.laporan_id', $id)->orderBy('r.id')->get()->getResultArray();
    }

    public function logs(?int $id = null): BaseBuilder
    {
        $builder = $this->db->table('dp_laporan_log g')->select('g.*,l.tanggal,l.shift,u.username')
            ->join('dp_laporan l', 'l.id=g.laporan_id')->join('users u', 'u.id=g.user_id', 'left');
        return $id === null ? $builder : $builder->where('g.laporan_id', $id);
    }
}