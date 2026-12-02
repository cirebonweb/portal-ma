<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingNotaChanges;
use App\Libraries\PrintingNotaService;
use App\Libraries\PrintingRefundService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;
use RuntimeException;

final class NotaPerubahan extends BaseController
{
    public function form(int $id): string
    {
        $data = $this->state($id);
        $h = $data['header'];
        $data['products'] = $this->db->table('dp_produk')->select('id,nama,lebar,panjang,rumus')->where('status', 1)->orderBy('nama')->get()->getResultArray();
        $data['reports'] = (new PrintingRefundService($this->db))->candidates($id);
        $access = new PrintingAccess();
        return view('printing/nota/ubah', $data + ['pageTitle' => 'Ubah Nota ' . $h['no_nota'],
            'canApprove' => $access->allows('printing.h07', auth()->user()), 'canDetach' => $access->allows('printing.h12', auth()->user()), 'canBefore' => $access->allows('printing.h10', auth()->user()),
            'canAfter' => $access->allows('printing.h11', auth()->user())]);
    }

    public function cancelForm(int $id): string
    {
        return view('printing/nota/batal', $this->state($id) + ['pageTitle' => 'Batalkan Nota']);
    }

    private function state(int $id): array
    {
        try { return (new PrintingNotaChanges($this->db))->page($id); }
        catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
    }

    public function preview(int $id) { return $this->edit($id, false); }
    public function save(int $id) { return $this->edit($id, true); }

    private function edit(int $id, bool $save)
    {
        if (($response = $this->ajax()) !== null) return $response;
        $actor = auth()->user();
        if ($actor === null) return $this->json(false, 'Sesi tidak tersedia.', null, 403);
        try {
            $raw = $this->request->getPost('payload');
            if (!is_string($raw) || strlen($raw) > 2000000) throw new DomainException('Payload nota tidak valid.');
            try { $payload = json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new DomainException('Payload nota tidak valid.'); }
            if (!is_array($payload)) throw new DomainException('Payload nota tidak valid.');
            $service = new PrintingNotaChanges($this->db);
            $previews = $this->session->get('printing_edit_preview') ?? [];
            if ($save) {
                $service->save($id, $payload, $actor, $previews[$id] ?? null);
                unset($previews[$id]);
                $this->session->set('printing_edit_preview', $previews);
                return $this->json(true, 'Nota diperbarui.', ['url' => site_url('printing/nota/detail/' . $id)]);
            }
            $plan = $service->preview($id, $payload, $actor);
            $previews[$id] = PrintingNotaService::fingerprint($plan);
            $this->session->set('printing_edit_preview', array_slice($previews, -20, null, true));
            return $this->json(true, null, ['header' => $plan['header'], 'approval' => $plan['approval'], 'detach' => count($plan['detach']), 'additional' => $plan['additional'],
                'items' => array_map(static fn ($item) => array_intersect_key($item, array_flip(['tema', 'qty', 'harga', 'jumlah', 'jumlah_bersih'])), $plan['items'])]);
        } catch (DomainException $e) { return $this->json(false, $e->getMessage(), null, 422); }
        catch (RuntimeException $e) { return $this->failure($id, $e); }
    }

    public function cancel(int $id)
    {
        if (($response = $this->ajax()) !== null) return $response;
        $actor = auth()->user();
        if ($actor === null) return $this->json(false, 'Sesi tidak tersedia.', null, 403);
        try {
            (new PrintingNotaChanges($this->db))->cancel($id, $this->request->getPost('revision'), $this->request->getPost('alasan'), $actor);
            return $this->json(true, 'Nota dibatalkan.', ['url' => site_url('printing/nota/detail/' . $id)]);
        } catch (DomainException $e) { return $this->json(false, $e->getMessage(), null, 422); }
        catch (RuntimeException $e) { return $this->failure($id, $e); }
    }

    private function failure(int $id, RuntimeException $e)
    {
        log_message('error', 'Perubahan nota {id}: {error}', ['id' => $id, 'error' => $e->getMessage()]);
        return $this->json(false, 'Hasil simpan tidak dikonfirmasi. Periksa nota sebelum mencoba kembali.', null, 500);
    }
}