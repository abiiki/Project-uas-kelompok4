<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="eyebrow">RINGKASAN PENJUALAN</div>
        <h1 class="h3 mb-0">Laporan penjualan</h1>
    </div>
    <button class="btn btn-outline-primary no-print" type="button" onclick="window.print()">Cetak laporan</button>
</div>
<form class="card card-body mb-4 no-print" method="get" action="<?= e(url('reports')) ?>">
    <div class="row g-3 align-items-end">
        <div class="col-sm-5 col-md-4">
            <label class="form-label" for="from">Dari tanggal</label>
            <input class="form-control" id="from" type="date" name="from" value="<?= e($from) ?>" required>
        </div>
        <div class="col-sm-5 col-md-4">
            <label class="form-label" for="to">Sampai tanggal</label>
            <input class="form-control" id="to" type="date" name="to" value="<?= e($to) ?>" required>
        </div>
        <div class="col-sm-2"><button class="btn btn-primary w-100" type="submit">Tampilkan</button></div>
    </div>
</form>
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card card-body"><div class="text-secondary">Total transaksi</div><div class="fs-3 fw-bold"><?= e($totals['transaction_count']) ?></div></div></div>
    <div class="col-md-6"><div class="card card-body"><div class="text-secondary">Total penjualan</div><div class="fs-3 fw-bold"><?= e(format_rupiah($totals['total_sales'])) ?></div></div></div>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Tanggal</th><th class="text-end">Jumlah transaksi</th><th class="text-end">Total penjualan</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="text-center text-secondary py-4" colspan="3">Belum ada transaksi pada rentang tanggal ini.</td></tr>
            <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($row['report_date']))) ?></td>
                    <td class="text-end"><?= e($row['transaction_count']) ?></td>
                    <td class="text-end"><?= e(format_rupiah($row['total_sales'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
