<?php

namespace App\Modules\Products;

use App\Support\ApiException;
use App\Support\Db;
use App\Support\Uuid;

class ProductsService
{
    public static function toRow(array $b): array
    {
        return [
            'name' => $b['name'] ?? null,
            'category_id' => $b['categoryId'] ?? null,
            'brand' => $b['brand'] ?? null,
            'model_number' => $b['modelNumber'] ?? null,
            'sku' => $b['sku'] ?? null,
            'barcode' => $b['barcode'] ?? null,
            'description' => $b['description'] ?? null,
            'purchase_price' => $b['purchasePrice'] ?? 0,
            'selling_price' => $b['sellingPrice'] ?? 0,
            'wholesale_price' => $b['wholesalePrice'] ?? 0,
            'min_selling_price' => $b['minSellingPrice'] ?? 0,
            'mrp' => $b['mrp'] ?? 0,
            'gst_rate' => $b['gstRate'] ?? 18,
            'hsn_code' => $b['hsnCode'] ?? null,
            'min_stock_alert' => $b['minStockAlert'] ?? 0,
            'warranty_months' => $b['warrantyMonths'] ?? 0,
            'condition' => $b['condition'] ?? 'New',
            'supplier_id' => $b['supplierId'] ?? null,
            'is_phone' => !empty($b['isPhone']) ? 1 : 0,
        ];
    }

    // Each row gets an "imeis" key: the available IMEIs for that product.
    public static function listProducts(): array
    {
        $products = Db::all('SELECT * FROM products ORDER BY created_at ASC');
        if ($products === []) return [];

        $ids = array_column($products, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $imeis = Db::all(
            "SELECT product_id, imei FROM product_imeis WHERE status = 'available' AND product_id IN ($placeholders)",
            $ids
        );
        $byProduct = [];
        foreach ($imeis as $row) $byProduct[$row['product_id']][] = $row['imei'];

        foreach ($products as &$p) $p['imeis'] = $byProduct[$p['id']] ?? [];
        return $products;
    }

    public static function createProduct(array $body): array
    {
        $row = self::toRow($body);
        $row['id'] = Uuid::v4();
        $row['opening_stock'] = $body['openingStock'] ?? 0;
        $row['current_stock'] = $body['openingStock'] ?? 0;
        $row['created_at'] = gmdate('Y-m-d H:i:s');

        return Db::transaction(function () use ($row, $body) {
            Db::insert('products', $row);
            if (!empty($body['isPhone']) && !empty($body['imeis'])) {
                foreach ($body['imeis'] as $imei) {
                    Db::exec(
                        'INSERT INTO product_imeis (id, product_id, imei, status, created_at) VALUES (:id, :pid, :imei, :status, :created_at)',
                        ['id' => Uuid::v4(), 'pid' => $row['id'], 'imei' => $imei, 'status' => 'available', 'created_at' => gmdate('Y-m-d H:i:s')]
                    );
                }
            }
            $product = Db::findById('products', $row['id']);
            $product['imeis'] = $body['imeis'] ?? [];
            return $product;
        });
    }

    public static function updateProduct(string $id, array $body): array
    {
        $row = self::toRow($body);

        return Db::transaction(function () use ($id, $row, $body) {
            Db::updateById('products', $id, $row);
            $product = Db::findById('products', $id);
            if ($product === null) throw new ApiException('Product not found', 404);

            if (!empty($body['isPhone']) && !empty($body['imeis'])) {
                foreach ($body['imeis'] as $imei) {
                    // Silently skips an IMEI that already exists (duplicate key),
                    // same as the original's upsert-with-ignoreDuplicates.
                    Db::exec(
                        'INSERT IGNORE INTO product_imeis (id, product_id, imei, status, created_at) VALUES (:id, :pid, :imei, :status, :created_at)',
                        ['id' => Uuid::v4(), 'pid' => $id, 'imei' => $imei, 'status' => 'available', 'created_at' => gmdate('Y-m-d H:i:s')]
                    );
                }
            }
            return $product;
        });
    }

    // Blocked once the product has any purchase/sale/repair/estimate/sales-order
    // history - the DB's foreign keys on those tables don't cascade on purpose
    // (deleting would silently erase historical records), so this is checked up
    // front rather than letting it fail as a bare SQL integrity error.
    public static function deleteProduct(string $id): void
    {
        $refs = [
            'purchase_items' => 'purchase history',
            'sale_items' => 'sales history',
            'repair_parts' => 'repair records',
            'estimate_items' => 'estimates',
            'sales_order_items' => 'sales orders',
        ];
        foreach ($refs as $table => $label) {
            if (Db::one("SELECT 1 FROM $table WHERE product_id = :id LIMIT 1", ['id' => $id]) !== null) {
                throw new ApiException("Cannot delete: this product has existing $label", 400);
            }
        }
        Db::deleteById('products', $id);
    }

    // Manual stock adjustment, mirroring fn_adjust_stock: updates current_stock and
    // records a ledger entry, atomically.
    public static function adjustStock(string $id, float $qty, string $reason): array
    {
        return Db::transaction(function () use ($id, $qty, $reason) {
            $pdo = Db::pdo();
            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $product = $stmt->fetch();
            if ($product === false) throw new ApiException('Product not found', 404);

            Db::exec('UPDATE products SET current_stock = current_stock + :qty WHERE id = :id', ['qty' => $qty, 'id' => $id]);

            $debit = $qty >= 0 ? 'Inventory' : 'Stock Adjustment Loss';
            $credit = $qty >= 0 ? 'Stock Adjustment' : 'Inventory';
            Db::exec(
                'INSERT INTO ledger_entries (id, date, type, ref_id, debit_account, credit_account, amount, note, created_at)
                 VALUES (:id, CURDATE(), :type, :ref_id, :debit, :credit, :amount, :note, :created_at)',
                [
                    'id' => Uuid::v4(), 'type' => 'adjustment', 'ref_id' => $id, 'debit' => $debit,
                    'credit' => $credit, 'amount' => abs($qty), 'note' => $reason, 'created_at' => gmdate('Y-m-d H:i:s'),
                ]
            );

            return Db::findById('products', $id);
        });
    }
}
