<?php
declare(strict_types=1);

final class ReportsController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $today = date('Y-m-d');
        $from = $this->validDate($_GET['from'] ?? null) ?? date('Y-m-01');
        $to = $this->validDate($_GET['to'] ?? null) ?? $today;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $transactionModel = $this->model('Transaction');
        $this->view('reports/index', [
            'title' => 'Laporan Penjualan',
            'from' => $from,
            'to' => $to,
            'rows' => $transactionModel->dailyReport($from, $to),
            'totals' => $transactionModel->reportTotals($from, $to),
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
