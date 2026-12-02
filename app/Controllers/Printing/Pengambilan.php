<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingPickupService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class Pengambilan extends BaseController
{
    public function index(): string
    {
        $q = $this->request->getGet('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $page = $this->request->getGet('page');
        $page = is_string($page) && ctype_digit($page) ? min(10000, max(1, (int) $page)) : 1;
        $b = $this->db->table('dp_nota n')->select('n.id,n.no_nota,k.nama AS konsumen,i.kode,i.tema')->select('i.qty - i.qty_diambil AS sisa', false)
            ->join('dp_nota_isi i', 'i.nota_id=n.id')->join('konsumen k', 'k.id=n.konsumen_id')
            ->whereIn('n.status_nota', [0, 1, 2])->where('i.kategori_snapshot', 0)->where('i.status_cetak', 4)
            ->whereIn('i.status_barang', [0, 2])->where('i.qty > i.qty_diambil', null, false);
        if ($q !== '') $b->groupStart()->like('n.no_nota', $q)->orLike('k.nama', $q)->orLike('i.tema', $q)->groupEnd();
        $rows = $b->orderBy('n.id', 'DESC')->orderBy('i.id')->get(51, ($page - 1) * 50)->getResultArray();
        $lookup = $q === '' ? [] : $this->db->table('dp_nota n')->select('n.id,n.no_nota,k.nama AS konsumen')
            ->join('konsumen k', 'k.id=n.konsumen_id')->like('n.no_nota', $q, 'after')->orderBy('n.no_nota')->get(20)->getResultArray();
        return view('printing/pengambilan/index', ['pageTitle' => 'Pengambilan Barang', 'q' => $q, 'page' => $page, 'next' => count($rows) > 50 && $page < 10000, 'rows' => array_slice($rows, 0, 50), 'lookup' => $lookup]);
    }

    public function detail(int $id): string
    {
        $state = (new PrintingPickupService($this->db))->state($id);
        if (!$state) throw PageNotFoundException::forPageNotFound();
        $history = $this->db->table('dp_pengambilan p')->select('p.id,p.no_spb,p.batal_at,p.tgl_pengambilan,p.nama_pengambil,u.username,i.kode,d.qty,d.nota_isi_id')
            ->join('dp_pengambilan_isi d', 'd.pengambilan_id=p.id')->join('dp_nota_isi i', 'i.id=d.nota_isi_id AND i.nota_id=p.nota_id')
            ->join('users u', 'u.id=p.user_id')->where('p.nota_id', $id)->orderBy('p.tgl_pengambilan', 'DESC')->orderBy('p.id', 'DESC')->orderBy('i.id')->get()->getResultArray();
        $access = new PrintingAccess();
        return view('printing/pengambilan/detail', $state + ['pageTitle' => 'Pengambilan ' . $state['header']['no_nota'], 'history' => $history,
            'canProduce' => $access->allows('printing.h12', auth()->user()), 'canPickup' => $access->allows('printing.h13', auth()->user()),
            'canCorrect' => $access->allows('printing.h14', auth()->user())]);
    }

    public function manual(int $id)
    {
        return $this->mutate($id, fn (PrintingPickupService $service) => $service->record($id, $this->request->getPost(), auth()->user(), $this->request->getPost('mode') === 'spb'));
    }

    public function correct(int $id, int $pickupId)
    {
        return $this->mutate($id, fn (PrintingPickupService $service) => $service->correct($id, $pickupId, $this->request->getPost(), auth()->user(), $this->request->getPost('aksi') === 'batal'));
    }

    public function production(int $id, int $itemId)
    {
        return $this->mutate($id, fn (PrintingPickupService $service) => $service->production($id, $itemId, $this->request->getPost('status'), auth()->user()));
    }

    private function mutate(int $id, callable $action)
    {
        $redirect = redirect()->to(site_url('printing/pengambilan/nota/' . $id));
        try {
            $action(new PrintingPickupService($this->db));
            return $redirect->with('pickupSuccess', 'Perubahan disimpan.');
        } catch (DomainException $e) {
            return $redirect->with('pickupError', $e->getMessage());
        }
    }
}