<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingAccess;
use App\Libraries\PrintingNotaCalculator;
use App\Libraries\PrintingNotaService;
use App\Libraries\PrintingReportService as Report;
use App\Libraries\PrintingReadSnapshot;
use App\Models\PrintingReportModel;
use Cirebonweb\Libraries\TabelLibrari;
use CodeIgniter\Exceptions\PageNotFoundException;

class Laporan extends BaseController
{
    protected $modelClass = PrintingReportModel::class;

    public function index(): string
    {
        return view('printing/laporan/index', ['pageTitle' => 'Laporan Harian']);
    }

    public function tabel()
    {
        if (($response = $this->ajax()) !== null) return $response;
        $builder = $this->model->headers();
        $total = (clone $builder)->countAllResults();
        try {
            PrintingNotaCalculator::integer($this->request->getPost('length') ?? '10', 100, 'Panjang halaman', 1);
            PrintingNotaCalculator::integer($this->request->getPost('start') ?? '0', 2147483647, 'Posisi halaman');
            foreach (['shift', 'status'] as $field) {
                $value = $this->request->getPost($field);
                if ($value !== null && $value !== '') $builder->where('l.' . $field, PrintingNotaCalculator::integer($value, 2, $field));
            }
            foreach (['awal' => '>=', 'akhir' => '<='] as $field => $op) {
                $value = $this->request->getPost($field);
                if ($value === null || $value === '') continue;
                if (!is_string($value) || !PrintingNotaService::validDate($value)) throw new \DomainException('Filter tanggal tidak valid.');
                $builder->where('l.tanggal ' . $op, $value);
            }
        } catch (\DomainException $e) { return $this->json(false, $e->getMessage(), null, 400); }
        $table = new TabelLibrari($builder, $this->request);
        $table->setOrderable(['l.tanggal', 'l.shift', 'l.status', 'l.pemasukan', 'l.pendapatan', 'l.nominal_setor_aktual', 's.username', 't.username', 'k.username']);
        $table->setDefaultOrder(['l.tanggal' => 'desc', 'l.shift' => 'desc']);
        $table->setRowCallback(static fn ($r) => [
            '<a href="' . site_url('printing/laporan/detail/' . $r->id) . '">' . esc($r->tanggal) . '</a>',
            Report::SHIFT[$r->shift] ?? '—', Report::STATUS[$r->status] ?? '—', (string) $r->pemasukan, (string) $r->pendapatan,
            $r->nominal_setor_aktual === null ? '—' : (string) $r->nominal_setor_aktual,
            esc($r->petugas_serah ?? '—'), esc($r->petugas_terima ?? '—'), esc($r->petugas_tahu ?? '—'),
        ]);
        $result = $table->getResult();
        $result['recordsTotal'] = $total;
        return $this->response->setJSON($result);
    }

    public function detail(int $id): string
    {
        $filters = [];
        foreach (['metode_bayar', 'status_bayar'] as $field) {
            $value = $this->request->getGet($field);
            try { $filters[$field] = $value === null || $value === '' ? null : PrintingNotaCalculator::integer($value, 2, $field); }
            catch (\DomainException) { throw PageNotFoundException::forPageNotFound(); }
        }
        ['report' => $report, 'details' => $details, 'gross' => $gross, 'refunds' => $refunds, 'logs' => $logs] = $this->snapshot($id, true);
        $revision = $this->model->revision($report, $details, $refunds, $logs[0]['id'] ?? null);
        $details = array_filter($details, static function ($row) use ($filters) {
            foreach ($filters as $field => $value) {
                if ($value !== null && ($row[$field] === null || (int) $row[$field] !== $value)) return false;
            }
            return true;
        });
        $access = new PrintingAccess();
        $actions = [];
        foreach (Report::PERMISSIONS as $action => $permission) {
            if (Report::eligible($report, $action) && $access->allows('printing.' . $permission, auth()->user())) $actions[] = $action;
        }
        return view('printing/laporan/detail', ['pageTitle' => 'Detail Laporan Harian', 'report' => $report, 'actions' => $actions,
            'details' => $details, 'gross' => $gross, 'refunds' => $refunds, 'logs' => $logs, 'revision' => $revision, 'filters' => $filters]);
    }

    public function cetak(int $id): string
    {
        $data = $this->snapshot($id, false);
        return view('printing/laporan/cetak', $data + ['title' => 'Laporan Harian ' . $data['report']['tanggal'],
            'back' => site_url('printing/laporan/detail/' . $id), 'landscape' => true]);
    }

    private function snapshot(int $id, bool $includeLogs): array
    {
        return PrintingReadSnapshot::read($this->db, function () use ($id, $includeLogs): array {
            $report = $this->model->headers()->where('l.id', $id)->get()->getRowArray();
            if (!$report) throw PageNotFoundException::forPageNotFound();
            return ['report' => $report, 'details' => $this->model->details($id), 'gross' => $this->model->gross($id),
                'refunds' => $this->model->refunds($id), 'logs' => $includeLogs ? $this->model->logs($id)->orderBy('g.id', 'desc')->get()->getResultArray() : []];
        });
    }

    public function mutasi(int $id, string $action)
    {
        if (($response = $this->ajax()) !== null) return $response;
        try { (new Report($this->db))->apply($id, $action, $this->request->getPost(), auth()->user()); }
        catch (\DomainException $e) { return $this->json(false, $e->getMessage(), null, 422); }
        catch (\RuntimeException $e) {
            log_message('error', 'Mutasi laporan {id} {action}: {error}', ['id' => $id, 'action' => $action, 'error' => $e->getMessage()]);
            return $this->json(false, 'Hasil simpan tidak dikonfirmasi. Periksa laporan dan riwayat sebelum mencoba kembali.', null, 500);
        }
        return $this->json(true, 'Laporan diperbarui.');
    }

    public function riwayat(): string
    {
        $cursor = $this->request->getGet('sebelum');
        $builder = $this->model->logs();
        if ($cursor !== null) {
            try { $builder->where('g.id <', PrintingNotaCalculator::integer($cursor, 4294967295, 'Riwayat', 1)); }
            catch (\DomainException) { throw PageNotFoundException::forPageNotFound(); }
        }
        $logs = $builder->orderBy('g.id', 'desc')->limit(101)->get()->getResultArray();
        $next = count($logs) > 100;
        if ($next) array_pop($logs);
        return view('printing/laporan/riwayat', ['pageTitle' => 'Riwayat Laporan', 'logs' => $logs, 'next' => $next ? end($logs)['id'] : null]);
    }
}