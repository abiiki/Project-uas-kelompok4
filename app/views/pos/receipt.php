<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk <?= e($transaction['invoice_number']) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { color: #111; font: 12px/1.4 Arial, sans-serif; margin: 0 auto; max-width: 80mm; padding: 5mm; }
        h1, p { margin: 0; }
        .center { text-align: center; }
        .muted { color: #555; }
        .rule { border-top: 1px dashed #333; margin: 8px 0; }
        table { border-collapse: collapse; width: 100%; }
        td { padding: 2px 0; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .actions { display: flex; gap: 8px; justify-content: center; margin: 12px 0; }
        .actions button { padding: 7px 12px; }
        @page { size: 80mm auto; margin: 3mm; }
        @media print {
            body { max-width: none; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <header class="center">
        <h1>TOKO POS</h1>
        <p class="muted">Terima kasih telah berbelanja</p>
    </header>
    <div class="rule"></div>
    <p>No: <?= e($transaction['invoice_number']) ?></p>
    <p>Tanggal: <?= e(date('d/m/Y H:i', strtotime($transaction['created_at']))) ?></p>
    <p>Kasir: <?= e($transaction['cashier_name']) ?></p>
    <div class="rule"></div>
    <table>
        <?php foreach ($transaction['details'] as $item): ?>
            <tr><td colspan="2"><?= e($item['name']) ?></td></tr>
            <tr>
                <td><?= e($item['qty']) ?> x <?= e(format_rupiah($item['price'])) ?></td>
                <td class="right"><?= e(format_rupiah($item['subtotal'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <div class="rule"></div>
    <table>
        <tr><td>Total</td><td class="right"><strong><?= e(format_rupiah($transaction['total_amount'])) ?></strong></td></tr>
        <tr><td>Bayar</td><td class="right"><?= e(format_rupiah($transaction['pay_amount'])) ?></td></tr>
        <tr><td>Kembali</td><td class="right"><?= e(format_rupiah($transaction['change_amount'])) ?></td></tr>
    </table>
    <div class="rule"></div>
    <p class="center">Barang yang sudah dibeli tidak dapat ditukar.</p>
    <div class="actions">
        <button type="button" onclick="window.print()">Cetak struk</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 250));</script>
</body>
</html>
