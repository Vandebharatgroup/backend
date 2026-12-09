<?php

namespace App\Modules\Purchases;

use App\Support\ApiException;
use App\Support\Counters;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\Uuid;

class PurchasesService
{
    public static function listPurchases(): array
    {
        $purchases = Db::all(
            'SELECT p.*, s.name AS supplier_name FROM purchases p JOIN suppliers s ON s.id = p.supplier_id ORDER BY p.created_at DESC'
        );
        if ($purchases === []) return [];

        $ids = array_column($purchases, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $items = Db::all("SELECT * FROM purchase_items WHERE purchase_id IN ($placeholders)", $ids);
        $byPurchase = [];
        foreach ($items as $it) $byPurchase[$it['purchase_id']][] = $it;

        foreach ($purchases as &$p) $p['items'] = $byPurchase[$p['id']] ?? [];
        return $purchases;
    }

    // Mirrors fn_create_purchase: stock in + accounting, atomic.
    public static function createPurchase(array $body): array
    {
        $supplierId = $body['supplierId'] ?? null;
        $items = $body['items'] ?? [];
        $shipping = (float) ($body['shipping'] ?? 0);
        $discount = (float) ($body['discount'] ?? 0);
        $amountPaid = (float) ($body['amountPaid'] ?? 0);
        $paymentMethod = $body['paymentMethod'] ?? 'Cash';
        $notes = $body['notes'] ?? '';
        $date = $body['date'] ?? DateUtil::today();

        return Db::transaction(function () use ($supplierId, $items, $shipping, $discount, $amountPaid, $paymentMethod, $notes, $date) {
            $supplier = Db::findById('suppliers', $supplierId);
            if ($supplier === null) throw new ApiException('Supplier not found', 400);

            $invoiceNo = Counters::next('purchase', 'PUR');
            $purchaseId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            Db::insert('purchases', [
                'id' => $purchaseId, 'invoice_no' => $invoiceNo, 'supplier_id' => $supplierId, 'date' => $date,
                'payment_method' => $paymentMethod, 'notes' => $notes, 'created_at' => $now,
            ]);

            $subtotal = 0.0;
            $gst = 0.0;
            $savedItems = [];

            foreach ($items as $item) {
                $productId = $item['productId'] ?? null;
                $qty = (float) ($item['qty'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);

                $pdo = Db::pdo();
                $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $productId]);
                $product = $stmt->fetch();
                if ($product === false) throw new ApiException("Product not found: $productId", 400);

                $subtotal += $qty * $rate;
                $gst += round($qty * $rate * (float) $product['gst_rate'] / 100, 2);

                Db::exec('UPDATE products SET current_stock = current_stock + :qty WHERE id = :id', ['qty' => $qty, 'id' => $productId]);

                $itemId = Uuid::v4();
                Db::exec(
                    'INSERT INTO purchase_items (id, purchase_id, product_id, product_name, qty, rate, gst_rate)
                     VALUES (:id, :purchase_id, :product_id, :product_name, :qty, :rate, :gst_rate)',
                    [
                        'id' => $itemId, 'purchase_id' => $purchaseId, 'product_id' => $productId,
                        'product_name' => $product['name'], 'qty' => $qty, 'rate' => $rate, 'gst_rate' => $product['gst_rate'],
                    ]
                );
                $savedItems[] = Db::findById('purchase_items', $itemId);

                foreach ($item['imeis'] ?? [] as $imei) {
                    Db::exec(
                        'INSERT INTO product_imeis (id, product_id, imei, status, created_at) VALUES (:id, :pid, :imei, :status, :created_at)',
                        ['id' => Uuid::v4(), 'pid' => $productId, 'imei' => $imei, 'status' => 'available', 'created_at' => $now]
                    );
                }
            }

            $total = $subtotal + $gst + $shipping - $discount;
            Db::updateById('purchases', $purchaseId, [
                'subtotal' => $subtotal, 'gst' => $gst, 'shipping' => $shipping, 'discount' => $discount,
                'total' => $total, 'amount_paid' => $amountPaid, 'remaining' => $total - $amountPaid,
            ]);

            Db::exec(
                'INSERT INTO ledger_entries (id, date, type, ref_id, debit_account, credit_account, amount, created_at)
                 VALUES (:id, :date, :type, :ref_id, :debit, :credit, :amount, :created_at)',
                ['id' => Uuid::v4(), 'date' => $date, 'type' => 'purchase', 'ref_id' => $purchaseId, 'debit' => 'Inventory', 'credit' => 'Accounts Payable', 'amount' => $total, 'created_at' => $now]
            );

            if ($amountPaid > 0) {
                Db::exec(
                    'INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
                     VALUES (:id, :type, :party_type, :party_id, :party_name, :amount, :method, :date, :ref_type, :ref_id, :created_at)',
                    [
                        'id' => Uuid::v4(), 'type' => 'payment_out', 'party_type' => 'supplier', 'party_id' => $supplierId,
                        'party_name' => $supplier['name'], 'amount' => $amountPaid, 'method' => $paymentMethod, 'date' => $date,
                        'ref_type' => 'purchase', 'ref_id' => $purchaseId, 'created_at' => $now,
                    ]
                );
            }

            $purchase = Db::findById('purchases', $purchaseId);
            $purchase['supplier_name'] = $supplier['name'];
            $purchase['items'] = $savedItems;
            return $purchase;
        });
    }

    // Reverses the stock this purchase brought in and removes its records.
    // Blocked once any payment has been recorded against it (amount_paid > 0)
    // or once the stock it brought in has already been sold/used elsewhere,
    // since either case would make the reversal inaccurate or go negative.
    public static function deletePurchase(string $id): void
    {
        Db::transaction(function () use ($id) {
            $purchase = Db::findById('purchases', $id);
            if ($purchase === null) throw new ApiException('Purchase not found', 404);
            if ((float) $purchase['amount_paid'] > 0) {
                throw new ApiException('Cannot delete a purchase that already has a payment recorded against it', 400);
            }

            $items = Db::all('SELECT * FROM purchase_items WHERE purchase_id = :id', ['id' => $id]);
            $pdo = Db::pdo();
            foreach ($items as $item) {
                $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $item['product_id']]);
                $product = $stmt->fetch();
                if ($product !== false && (float) $product['current_stock'] < (float) $item['qty']) {
                    throw new ApiException("Cannot delete: stock from this purchase has already been sold or used", 400);
                }
                Db::exec('UPDATE products SET current_stock = current_stock - :qty WHERE id = :id', ['qty' => $item['qty'], 'id' => $item['product_id']]);
            }

            Db::exec('DELETE FROM purchase_items WHERE purchase_id = :id', ['id' => $id]);
            Db::exec("DELETE FROM ledger_entries WHERE type = 'purchase' AND ref_id = :id", ['id' => $id]);
            Db::exec('DELETE FROM purchases WHERE id = :id', ['id' => $id]);
        });
    }
}
