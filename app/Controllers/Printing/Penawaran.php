<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingOfferService;
use CodeIgniter\Exceptions\PageNotFoundException;

final class Penawaran extends BaseController
{
    private function offers(): PrintingOfferService { return new PrintingOfferService($this->db); }

    public function index(): string
    {
        $q = $this->request->getGet('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $page = $this->request->getGet('page');
        $page = is_string($page) && ctype_digit($page) ? min(10000, max(1, (int) $page)) : 1;
        $b = $this->db->table('dp_penawaran p')->select('p.id,p.no_penawaran,p.berlaku_sampai,p.status,p.total,k.nama,r.id AS replacement')
            ->join('konsumen k', 'k.id=p.konsumen_id')->join('dp_penawaran r', 'r.menggantikan_id=p.id', 'left');
        if ($q !== '') {
            $like = $this->db->escape('%' . $this->db->escapeLikeString($q) . '%');
            $b->groupStart()->like('p.no_penawaran', $q)->orLike('k.nama', $q)
                ->orWhere("EXISTS (SELECT 1 FROM dp_penawaran_isi i WHERE i.penawaran_id=p.id AND i.tema LIKE $like ESCAPE '!')", null, false)->groupEnd();
        }
        $rows = $b->orderBy('p.id', 'DESC')->get(51, ($page - 1) * 50)->getResultArray();
        return view('printing/penawaran/index', ['pageTitle' => 'Penawaran Printing', 'rows' => array_slice($rows, 0, 50), 'q' => $q, 'page' => $page,
            'next' => count($rows) > 50 && $page < 10000, 'canEdit' => (new PrintingAccess())->allows('printing.h01', auth()->user())]);
    }

    public function detail(int $id): string
    {
        $state = $this->offers()->state($id) ?? throw PageNotFoundException::forPageNotFound();
        $access = new PrintingAccess();
        $consumer = $this->db->table('konsumen')->select('id,nama')->where('id', $state['header']['konsumen_id'])->get()->getRowArray();
        $nota = $state['status'] === 4 ? $this->db->table('dp_nota')->select('id,no_nota')->where('penawaran_id', $id)->get()->getRowArray() : null;
        return view('printing/penawaran/detail', $state + ['pageTitle' => $state['header']['no_penawaran'], 'consumer' => $consumer, 'nota' => $nota,
            'needsH07' => $this->offers()->requiresH07($state),
            'canEdit' => $access->allows('printing.h01', auth()->user()), 'canDecide' => $access->allows('printing.h02', auth()->user()), 'canH07' => $access->allows('printing.h07', auth()->user())]);
    }

    public function form(?int $id = null): string
    {
        $state = $id === null ? null : ($this->offers()->state($id) ?? throw PageNotFoundException::forPageNotFound());
        if ($state && ($state['replacement'] !== null || !in_array($state['status'], [0, 1, 2], true))) throw PageNotFoundException::forPageNotFound();
        $header = $state['header'] ?? null;
        $consumer = $header ? $this->db->table('konsumen')->select('id,nama')->where('id', $header['konsumen_id'])->get()->getRowArray() : null;
        $token = bin2hex(random_bytes(16));
        $tokens = $this->session->get('printing_offer_tokens') ?? [];
        $tokens[$token] = ['id' => $id];
        $this->session->set('printing_offer_tokens', array_slice($tokens, -20, null, true));
        return view('printing/nota/form', ['pageTitle' => $id === null ? 'Buat Penawaran' : 'Revisi Penawaran', 'submitToken' => $token, 'canH07' => false,
            'offer' => ['id' => $id, 'consumer' => $consumer, 'date' => $header['tgl_penawaran'] ?? date('Y-m-d'),
                'until' => max($header['berlaku_sampai'] ?? '', date('Y-m-d')), 'discount' => $header['diskon_nominal'] ?? '0', 'revision' => $state['revision'] ?? null,
                'items' => $state['items'] ?? []]]);
    }

    public function preview(?int $id = null) { return $this->edit($id, false); }
    public function save(?int $id = null) { return $this->edit($id, true); }

    private function edit(?int $id, bool $save)
    {
        if (($res = $this->ajax()) !== null) return $res;
        try {
            $token = $this->request->getPost('submit_token');
            $tokens = $this->session->get('printing_offer_tokens') ?? [];
            if (!is_string($token) || !isset($tokens[$token]) || $tokens[$token]['id'] !== $id) throw new \DomainException('Form tidak valid; muat ulang.');
            $raw = $this->request->getPost('payload');
            if (!is_string($raw) || strlen($raw) > 2000000 || !is_array($payload = json_decode($raw, true, 32))) throw new \DomainException('Payload tidak valid.');
            if ($save) {
                $saved = $this->offers()->save($id, $payload, auth()->user(), $tokens[$token]['hash'] ?? null);
                unset($tokens[$token]);
                $this->session->set('printing_offer_tokens', $tokens);
                return $this->json(true, 'Penawaran disimpan.', ['id' => $saved]);
            }
            $plan = $this->offers()->preview($id, $payload, auth()->user());
            $tokens[$token]['hash'] = $plan['hash'];
            $this->session->set('printing_offer_tokens', $tokens);
            $calc = $plan['calc'];
            foreach ($calc['items'] as &$item) unset($item['hpp_total'], $item['hpp_satuan']);
            return $this->json(true, null, $calc);
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage()); }
        catch (\RuntimeException $e) {
            log_message('error', 'Penawaran edit: ' . $e->getMessage());
            return $this->json(false, 'Transaksi tidak berhasil. Muat ulang dan coba lagi.');
        }
    }

    public function setujui(int $id) { return $this->decide($id, 'setujui'); }
    public function tolak(int $id) { return $this->decide($id, 'tolak'); }
    public function konversi(int $id) { return $this->decide($id, 'konversi'); }
    public function validasiDiskon(int $id) { return $this->decide($id, 'validasi-diskon'); }

    private function decide(int $id, string $action)
    {
        $redirect = redirect()->to(site_url('printing/penawaran/detail/' . $id));
        try {
            $input = $this->request->getPost();
            if ($action === 'konversi') $this->offers()->convert($id, $input, auth()->user());
            elseif ($action === 'validasi-diskon') $this->offers()->validateDiscount($id, $input, auth()->user());
            else $this->offers()->decide($id, $input, auth()->user(), $action === 'setujui');
            return $redirect->with('offerSuccess', 'Perubahan disimpan.');
        } catch (\DomainException $e) { return $redirect->with('offerError', $e->getMessage()); }
        catch (\RuntimeException $e) {
            log_message('error', 'Penawaran keputusan: ' . $e->getMessage());
            return $redirect->with('offerError', 'Transaksi tidak berhasil. Muat ulang dan coba lagi.');
        }
    }
}