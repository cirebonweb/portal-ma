<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingNotaCalculator;
use App\Libraries\PrintingRefundService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;
use RuntimeException;

final class Refund extends BaseController
{
    private function permissions(): array
    {
        $access = new PrintingAccess();
        return ['canBefore' => $access->allows('printing.h10', auth()->user()), 'canAfter' => $access->allows('printing.h11', auth()->user())];
    }

    public function lookup()
    {
        if (!in_array(true, $this->permissions(), true)) return $this->response->setStatusCode(403);
        $number = $this->request->getGet('no_nota');
        if (!is_string($number) || trim($number) === '' || mb_strlen($number) > 10) throw PageNotFoundException::forPageNotFound();
        $id = $this->db->table('dp_nota')->select('id')->where('no_nota', trim($number))->get()->getRow()->id ?? null;
        if ($id === null) throw PageNotFoundException::forPageNotFound('Nota tidak ditemukan.');
        return redirect()->to(site_url('printing/pembayaran/refund/' . $id));
    }

    public function form(int $id)
    {
        $permissions = $this->permissions();
        if (!in_array(true, $permissions, true)) return $this->response->setStatusCode(403);
        try { $state = (new PrintingRefundService($this->db))->page($id); }
        catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
        return view('printing/pembayaran/refund', $state + $permissions + ['pageTitle' => 'Catat Refund Aktual']);
    }

    public function save(int $id)
    {
        $actor = auth()->user();
        if ($actor === null || !in_array(true, $this->permissions(), true)) return $this->json(false, 'Refund memerlukan H10 atau H11.', null, 403);
        if (($response = $this->ajax()) !== null) return $response;
        try {
            $input = $this->request->getPost();
            $basis = PrintingNotaCalculator::integer($input['dasar_id'] ?? null, 4294967295, 'Dasar refund', 1);
            (new PrintingRefundService($this->db))->record($id, $basis, $input, $input['revision'] ?? null, $actor);
            return $this->json(true, 'Refund aktual tercatat.', ['url' => site_url('printing/pembayaran/refund/' . $id)]);
        } catch (DomainException $e) { return $this->json(false, $e->getMessage(), null, 422); }
        catch (RuntimeException $e) {
            log_message('error', 'Refund nota {id}: {error}', ['id' => $id, 'error' => $e->getMessage()]);
            return $this->json(false, 'Hasil simpan tidak dikonfirmasi. Periksa riwayat sebelum mencoba kembali.', null, 500);
        }
    }
}