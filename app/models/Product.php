<?php
declare(strict_types=1);

final class Product extends Model
{
    public function search(string $query): array
    {
        $statement = $this->db->prepare(
            'SELECT id, code, name, price, stock
             FROM products
             WHERE code LIKE :code_query OR name LIKE :name_query
             ORDER BY CASE WHEN code = :exact_code THEN 0 ELSE 1 END, name ASC
             LIMIT 20'
        );
        $term = '%' . $query . '%';
        $statement->execute([
            'code_query' => $term,
            'name_query' => $term,
            'exact_code' => $query,
        ]);

        return $statement->fetchAll();
    }

    public function findForSale(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, code, name, price, stock FROM products WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();

        return $product ?: null;
    }
}
