<?php
declare(strict_types=1);

final class Transaction extends Model
{
    public function create(int $userId, array $cart, string $paymentInput): array
    {
        if ($userId < 1 || $cart === [] || count($cart) > 100) {
            throw new InvalidArgumentException('Keranjang belanja tidak valid.');
        }

        $quantities = [];
        foreach ($cart as $line) {
            if (!is_array($line)) {
                throw new InvalidArgumentException('Format barang di keranjang tidak valid.');
            }
            $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1 || $quantity > 9999) {
                throw new InvalidArgumentException('Kode barang atau jumlah barang tidak valid.');
            }
            if (isset($quantities[$productId])) {
                $quantities[$productId] += $quantity;
            } else {
                $quantities[$productId] = $quantity;
            }
            if ($quantities[$productId] > 9999) {
                throw new InvalidArgumentException('Jumlah barang melewati batas.');
            }
        }
        ksort($quantities, SORT_NUMERIC);

        $paymentCents = self::parseMoney($paymentInput);
        $this->db->beginTransaction();
        try {
            $findProduct = $this->db->prepare(
                'SELECT id, code, name, price, stock FROM products WHERE id = :id FOR UPDATE'
            );
            $items = [];
            $totalCents = 0;
            foreach ($quantities as $productId => $quantity) {
                $findProduct->execute(['id' => $productId]);
                $product = $findProduct->fetch();
                if (!$product) {
                    throw new DomainException('Salah satu produk tidak lagi tersedia.');
                }
                if ((int) $product['stock'] < $quantity) {
                    throw new DomainException('Stok ' . $product['name'] . ' tidak mencukupi.');
                }

                $unitCents = self::parseMoney((string) $product['price']);
                $subtotalCents = $unitCents * $quantity;
                if ($subtotalCents > 999999999999 || $totalCents + $subtotalCents > 999999999999) {
                    throw new DomainException('Total transaksi melewati batas yang diizinkan.');
                }
                $items[] = [
                    'product' => $product,
                    'qty' => $quantity,
                    'unit_cents' => $unitCents,
                    'subtotal_cents' => $subtotalCents,
                ];
                $totalCents += $subtotalCents;
            }

            if ($paymentCents < $totalCents) {
                throw new DomainException('Pembayaran kurang dari total transaksi.');
            }

            $invoice = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $insertTransaction = $this->db->prepare(
                'INSERT INTO transactions (invoice_number, user_id, total_amount, pay_amount, change_amount)
                 VALUES (:invoice_number, :user_id, :total_amount, :pay_amount, :change_amount)'
            );
            $insertTransaction->execute([
                'invoice_number' => $invoice,
                'user_id' => $userId,
                'total_amount' => self::formatMoney($totalCents),
                'pay_amount' => self::formatMoney($paymentCents),
                'change_amount' => self::formatMoney($paymentCents - $totalCents),
            ]);
            $transactionId = (int) $this->db->lastInsertId();

            $insertDetail = $this->db->prepare(
                'INSERT INTO transaction_details (transaction_id, product_id, price, qty, subtotal)
                 VALUES (:transaction_id, :product_id, :price, :qty, :subtotal)'
            );
            $reduceStock = $this->db->prepare(
                'UPDATE products SET stock = stock - :quantity_to_subtract
                 WHERE id = :id AND stock >= :minimum_stock'
            );
            foreach ($items as $item) {
                $productId = (int) $item['product']['id'];
                $quantity = (int) $item['qty'];
                $reduceStock->execute([
                    'quantity_to_subtract' => $quantity,
                    'id' => $productId,
                    'minimum_stock' => $quantity,
                ]);
                if ($reduceStock->rowCount() !== 1) {
                    throw new DomainException('Stok barang berubah. Silakan ulangi transaksi.');
                }
                $insertDetail->execute([
                    'transaction_id' => $transactionId,
                    'product_id' => $productId,
                    'price' => self::formatMoney((int) $item['unit_cents']),
                    'qty' => $quantity,
                    'subtotal' => self::formatMoney((int) $item['subtotal_cents']),
                ]);
            }

            $this->db->commit();
            return [
                'id' => $transactionId,
                'invoice_number' => $invoice,
                'total_amount' => self::formatMoney($totalCents),
                'pay_amount' => self::formatMoney($paymentCents),
                'change_amount' => self::formatMoney($paymentCents - $totalCents),
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function receipt(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT t.*, u.name AS cashier_name
             FROM transactions t
             JOIN users u ON u.id = t.user_id
             WHERE t.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $transaction = $statement->fetch();
        if (!$transaction) {
            return null;
        }

        $details = $this->db->prepare(
            'SELECT p.code, p.name, d.price, d.qty, d.subtotal
             FROM transaction_details d
             JOIN products p ON p.id = d.product_id
             WHERE d.transaction_id = :transaction_id
             ORDER BY d.id ASC'
        );
        $details->execute(['transaction_id' => $id]);
        $transaction['details'] = $details->fetchAll();

        return $transaction;
    }

    public function dailyReport(string $from, string $to): array
    {
        $statement = $this->db->prepare(
            'SELECT DATE(created_at) AS report_date,
                    COUNT(*) AS transaction_count,
                    COALESCE(SUM(total_amount), 0) AS total_sales
             FROM transactions
             WHERE created_at >= :from_date AND created_at < :to_date
             GROUP BY DATE(created_at)
             ORDER BY report_date ASC'
        );
        $statement->execute([
            'from_date' => $from . ' 00:00:00',
            'to_date' => date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00',
        ]);

        return $statement->fetchAll();
    }

    public function reportTotals(string $from, string $to): array
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) AS transaction_count, COALESCE(SUM(total_amount), 0) AS total_sales
             FROM transactions
             WHERE created_at >= :from_date AND created_at < :to_date'
        );
        $statement->execute([
            'from_date' => $from . ' 00:00:00',
            'to_date' => date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00',
        ]);

        return $statement->fetch() ?: ['transaction_count' => 0, 'total_sales' => '0.00'];
    }

    private static function parseMoney(string $amount): int
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Nominal uang tidak valid.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($cents > 999999999999) {
            throw new InvalidArgumentException('Nominal uang melewati batas.');
        }

        return $cents;
    }

    private static function formatMoney(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
