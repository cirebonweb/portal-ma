<?php

namespace App\Controllers\Printing;

use App\Controllers\BaseController;
use App\Libraries\PrintingNotaCalculator;
use App\Models\NotaModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\I18n\Time;

class Statistik extends BaseController
{
    protected $modelClass = NotaModel::class;

    public function index(): string
    {
        $now = Time::now();
        try {
            $year = PrintingNotaCalculator::integer($this->request->getGet('tahun') ?? $now->format('Y'), 9998, 'Tahun', 1000);
            $month = PrintingNotaCalculator::integer($this->request->getGet('bulan') ?? $now->format('n'), 12, 'Bulan', 1);
        } catch (\DomainException) { throw PageNotFoundException::forPageNotFound('Periode tidak valid.'); }
        $start = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $days = array_fill(1, (int) $start->format('t'), 0);
        $cards = array_fill(0, 4, ['count' => 0, 'amount' => 0]);
        $issued = $valid = $sales = 0;
        foreach ($this->model->salesByDay($start) as $row) {
            $status = (int) $row['status_nota'];
            $count = (int) $row['nota_count'];
            $issued += $count;
            if (!isset($cards[$status])) continue;
            $cards[$status]['count'] += $count;
            if ($status === 3) continue;
            $amount = (int) $row['nominal'];
            $cards[$status]['amount'] += $amount;
            $days[(int) substr($row['tgl_nota'], -2)] += $amount;
            $valid += $count;
            $sales += $amount;
        }
        return view('printing/statistik/index', compact('year', 'month', 'days', 'cards', 'issued', 'valid', 'sales') + ['pageTitle' => 'Statistik Penjualan Harian']);
    }
}