<?php

namespace App\Modules\Sales;

use App\Support\ApiException;
use App\Support\Counters;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\Uuid;

class SalesService
{
    public static function listSales(): array
    {
        $sales = Db::all(
            'SELECT s.*, c.name AS customer_name FROM sales s JOIN customers c ON c.id = s.customer_id ORDER BY s.created_at DESC'
        );
        if ($sales === []) return [];

        $ids = array_column($sales, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $items = Db::all("SELECT * FROM sale_items WHERE sale_id IN ($placeholders)", $ids);
        $bySale = [];
        foreach ($items as $it) $bySale[$it['sale_id']][] = $it;

        foreach ($sales as &$s) $s['items'] = $bySale[$s['id']] ?? [];
        return $sales;
    }

    // Mirrors fn_create_sale: validates stock/IMEIs up front, then creates the
    // sale, items, stock deduction and accounting entries atomically.
    public static function createSale(array $body): array
    {
        $customerId = $body['customerId'] ?? null;
        $items = $body['items'] ?? [];
        $discount = (float) ($body['discount'] ?? 0);
        $amountPaid = array_key_exists('amountPaid', $body) && $body['amountPaid'] !== null ? (float) $body['amountPaid'] : null;
        $paymentMethod = $body['paymentMethod'] ?? 'Cash';
        $saleType = $body['saleType'] ?? 'retail';
        $notes = $body['notes'] ?? '';
        $date = $body['date'] ?? DateUtil::today();

        return Db::transaction(function () use ($customerId, $items, $discount, $amountPaid, $paymentMethod, $saleType, $notes, $date) {
            $pdo = Db::pdo();

            $customer = Db::findById('customers', $customerId);
            if ($customer === null) throw new ApiException('Customer not found', 400);

            // Validate stock and IMEI availability up front, same as the original
            // function's first pass over the items before any row is written.
            // An item with no productId is a "custom" line (e.g. a part never
            // added to inventory) - it skips stock/IMEI checks entirely and is
            // billed using whatever name/rate/GST the admin typed in.
            $products = [];
            foreach ($items as $item) {
                $productId = $item['productId'] ?? null;
                if ($productId === null) {
                    if (trim((string) ($item['name'] ?? '')) === '') {
                        throw new ApiException('Custom item name is required', 400);
                    }
                    continue;
                }
                $qty = (float) ($item['qty'] ?? 0);

                $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $productId]);
                $product = $stmt->fetch();
                if ($product === false) throw new ApiException("Product not found: $productId", 400);
                if ((float) $product['current_stock'] < $qty) {
                    throw new ApiException("Insufficient stock for {$product['name']}. Available: {$product['current_stock']}", 400);
                }

                $imei = isset($item['imei']) && $item['imei'] !== '' ? $item['imei'] : null;
                if (((int) $product['is_phone']) === 1 && $imei !== null) {
                    $imeiStmt = $pdo->prepare(
                        "SELECT 1 FROM product_imeis WHERE product_id = :pid AND imei = :imei AND status = 'available' FOR UPDATE"
                    );
                    $imeiStmt->execute(['pid' => $productId, 'imei' => $imei]);
                    if ($imeiStmt->fetch() === false) {
                        throw new ApiException("IMEI $imei not available for {$product['name']}", 400);
                    }
                }
                $products[$productId] = $product;
            }

            $settings = Db::one('SELECT invoice_prefix, state FROM settings WHERE id = 1');
            $invoiceNo = Counters::next('invoice', $settings['invoice_prefix'] ?? 'INV');

            // Real GST split per Indian tax rules: CGST+SGST for an intra-state
            // sale (customer's state matches the business's home state), IGST
            // (the full amount, undivided) for an inter-state sale. A customer
            // with no state on file is treated as intra-state (can't prove
            // otherwise), matching how most POS systems default this.
            $businessState = trim((string) ($settings['state'] ?? 'Rajasthan'));
            $customerState = trim((string) ($customer['state'] ?? ''));
            $isInterstate = $customerState !== '' && strcasecmp($customerState, $businessState) !== 0;

            $saleId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            Db::insert('sales', [
                'id' => $saleId, 'invoice_no' => $invoiceNo, 'customer_id' => $customerId, 'date' => $date,
                'payment_method' => $paymentMethod, 'sale_type' => $saleType, 'notes' => $notes, 'created_at' => $now,
            ]);

            $subtotal = 0.0;
            $gst = 0.0;
            $cogs = 0.0;
            $savedItems = [];

            foreach ($items as $item) {
                $productId = $item['productId'] ?? null;
                $qty = (float) ($item['qty'] ?? 0);
                $rate = (float) ($item['rate'] ?? 0);
                $product = $productId !== null ? $products[$productId] : null;

                // Each item's GST% can be overridden explicitly (custom items always
                // provide their own); otherwise falls back to the product's own rate.
                $gstRate = array_key_exists('gstRate', $item) && $item['gstRate'] !== null
                    ? (float) $item['gstRate']
                    : ($product !== null ? (float) $product['gst_rate'] : 0);
                $productName = $product !== null ? $product['name'] : (string) ($item['name'] ?? 'Custom Item');
                $costPrice = $product !== null ? (float) $product['purchase_price'] : (float) ($item['costPrice'] ?? 0);

                $subtotal += $qty * $rate;
                $gst += round($qty * $rate * $gstRate / 100, 2);
                $cogs += $qty * $costPrice;

                $imei = isset($item['imei']) && $item['imei'] !== '' ? $item['imei'] : null;
                if ($product !== null) {
                    Db::exec('UPDATE products SET current_stock = current_stock - :qty WHERE id = :id', ['qty' => $qty, 'id' => $productId]);
                    if ($imei !== null) {
                        Db::exec(
                            "UPDATE product_imeis SET status = 'sold' WHERE product_id = :pid AND imei = :imei",
                            ['pid' => $productId, 'imei' => $imei]
                        );
                    }
                }

                $itemId = Uuid::v4();
                Db::exec(
                    'INSERT INTO sale_items (id, sale_id, product_id, product_name, qty, rate, gst_rate, cost_price, imei)
                     VALUES (:id, :sale_id, :product_id, :product_name, :qty, :rate, :gst_rate, :cost_price, :imei)',
                    [
                        'id' => $itemId, 'sale_id' => $saleId, 'product_id' => $productId, 'product_name' => $productName,
                        'qty' => $qty, 'rate' => $rate, 'gst_rate' => $gstRate, 'cost_price' => $costPrice, 'imei' => $imei,
                    ]
                );
                $savedItems[] = Db::findById('sale_items', $itemId);
            }

            $subtotal -= $discount;
            $total = $subtotal + $gst;
            if ($amountPaid === null) $amountPaid = $total;

            $cgst = $isInterstate ? 0 : round($gst / 2, 2);
            $sgst = $isInterstate ? 0 : round($gst / 2, 2);
            $igst = $isInterstate ? $gst : 0;

            Db::updateById('sales', $saleId, [
                'subtotal' => $subtotal, 'discount' => $discount, 'gst' => $gst, 'total' => $total,
                'cgst' => $cgst, 'sgst' => $sgst, 'igst' => $igst,
                'amount_paid' => $amountPaid, 'remaining' => $total - $amountPaid,
            ]);

            $ledgerSql = 'INSERT INTO ledger_entries (id, date, type, ref_id, debit_account, credit_account, amount, created_at)
                          VALUES (:id, :date, :type, :ref, :debit, :credit, :amount, :created_at)';
            Db::exec($ledgerSql, [
                'id' => Uuid::v4(), 'date' => $date, 'type' => 'sale', 'ref' => $saleId,
                'debit' => 'Accounts Receivable/Cash', 'credit' => 'Sales Revenue', 'amount' => $total, 'created_at' => $now,
            ]);
            Db::exec($ledgerSql, [
                'id' => Uuid::v4(), 'date' => $date, 'type' => 'cogs', 'ref' => $saleId,
                'debit' => 'COGS', 'credit' => 'Inventory', 'amount' => $cogs, 'created_at' => $now,
            ]);

            if ($amountPaid > 0) {
                Db::exec(
                    'INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
                     VALUES (:id, :type, :party_type, :party_id, :party_name, :amount, :method, :date, :ref_type, :ref_id, :created_at)',
                    [
                        'id' => Uuid::v4(), 'type' => 'payment_in', 'party_type' => 'customer', 'party_id' => $customerId,
                        'party_name' => $customer['name'], 'amount' => $amountPaid, 'method' => $paymentMethod, 'date' => $date,
                        'ref_type' => 'sale', 'ref_id' => $saleId, 'created_at' => $now,
                    ]
                );
            }

            $sale = Db::findById('sales', $saleId);
            $sale['customer_name'] = $customer['name'];
            $sale['items'] = $savedItems;
            return $sale;
        });
    }

    // Mirrors fn_sale_return: restocks items, voids IMEIs back to available, and
    // creates a negative mirror-image "return" sale linked to the original.
    public static function returnSale(string $saleId): array
    {
        return Db::transaction(function () use ($saleId) {
            $sale = Db::findById('sales', $saleId);
            if ($sale === null) throw new ApiException('Sale not found', 400);
            if ($sale['status'] === 'return') throw new ApiException('Already a return', 400);
            if (Db::one('SELECT id FROM sales WHERE invoice_no = :inv', ['inv' => 'SRET-' . $sale['invoice_no']]) !== null) {
                throw new ApiException('This sale has already been returned', 400);
            }

            $items = Db::all('SELECT * FROM sale_items WHERE sale_id = :id', ['id' => $saleId]);
            foreach ($items as $item) {
                Db::exec('UPDATE products SET current_stock = current_stock + :qty WHERE id = :id', ['qty' => $item['qty'], 'id' => $item['product_id']]);
                if ($item['imei'] !== null) {
                    Db::exec(
                        "UPDATE product_imeis SET status = 'available' WHERE product_id = :pid AND imei = :imei",
                        ['pid' => $item['product_id'], 'imei' => $item['imei']]
                    );
                }
            }

            $returnId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            $today = DateUtil::today();
            Db::insert('sales', [
                'id' => $returnId, 'invoice_no' => 'SRET-' . $sale['invoice_no'], 'customer_id' => $sale['customer_id'],
                'date' => $today, 'subtotal' => -$sale['subtotal'], 'discount' => 0, 'gst' => -$sale['gst'],
                'cgst' => -$sale['cgst'], 'sgst' => -$sale['sgst'], 'igst' => -$sale['igst'],
                'total' => -$sale['total'], 'amount_paid' => -$sale['amount_paid'], 'remaining' => 0,
                'payment_method' => $sale['payment_method'], 'sale_type' => $sale['sale_type'], 'status' => 'return',
                'notes' => 'Return of ' . $sale['invoice_no'], 'created_at' => $now,
            ]);

            foreach ($items as $item) {
                Db::exec(
                    'INSERT INTO sale_items (id, sale_id, product_id, product_name, qty, rate, gst_rate, cost_price, imei)
                     VALUES (:id, :sale_id, :product_id, :product_name, :qty, :rate, :gst_rate, :cost_price, :imei)',
                    [
                        'id' => Uuid::v4(), 'sale_id' => $returnId, 'product_id' => $item['product_id'], 'product_name' => $item['product_name'],
                        'qty' => $item['qty'], 'rate' => $item['rate'], 'gst_rate' => $item['gst_rate'], 'cost_price' => $item['cost_price'], 'imei' => $item['imei'],
                    ]
                );
            }

            Db::exec(
                'INSERT INTO ledger_entries (id, date, type, ref_id, debit_account, credit_account, amount, created_at)
                 VALUES (:id, :date, :type, :ref_id, :debit, :credit, :amount, :created_at)',
                ['id' => Uuid::v4(), 'date' => $today, 'type' => 'sale_return', 'ref_id' => $returnId, 'debit' => 'Sales Revenue', 'credit' => 'Accounts Receivable/Cash', 'amount' => $sale['total'], 'created_at' => $now]
            );

            // Whatever cash/UPI/etc the customer actually paid needs to leave
            // the books again (it was handed back), and whatever was still
            // unpaid is no longer owed - the product came back, so there's
            // nothing left to collect on it.
            if ((float) $sale['amount_paid'] > 0) {
                $customer = Db::findById('customers', $sale['customer_id']);
                Db::exec(
                    'INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
                     VALUES (:id, :type, :party_type, :party_id, :party_name, :amount, :method, :date, :ref_type, :ref_id, :created_at)',
                    [
                        'id' => Uuid::v4(), 'type' => 'payment_out', 'party_type' => 'customer', 'party_id' => $sale['customer_id'],
                        'party_name' => $customer['name'] ?? 'Customer', 'amount' => $sale['amount_paid'], 'method' => $sale['payment_method'],
                        'date' => $today, 'ref_type' => 'sale_return', 'ref_id' => $returnId, 'created_at' => $now,
                    ]
                );
            }
            Db::exec('UPDATE sales SET remaining = 0 WHERE id = :id', ['id' => $saleId]);

            return Db::findById('sales', $returnId);
        });
    }

    // Blocked once any payment has been recorded against the sale, same
    // protection as Purchases/Repairs - a paid sale should be reversed via
    // returnSale() (keeps an audit trail) instead of erased outright.
    public static function deleteSale(string $saleId): void
    {
        Db::transaction(function () use ($saleId) {
            $sale = Db::findById('sales', $saleId);
            if ($sale === null) throw new ApiException('Sale not found', 404);
            if ((float) $sale['amount_paid'] > 0) {
                throw new ApiException('Cannot delete a sale that already has a payment recorded against it. Use Return instead.', 400);
            }

            $items = Db::all('SELECT * FROM sale_items WHERE sale_id = :id', ['id' => $saleId]);
            foreach ($items as $item) {
                Db::exec('UPDATE products SET current_stock = current_stock + :qty WHERE id = :id', ['qty' => $item['qty'], 'id' => $item['product_id']]);
                if ($item['imei'] !== null) {
                    Db::exec(
                        "UPDATE product_imeis SET status = 'available' WHERE product_id = :pid AND imei = :imei",
                        ['pid' => $item['product_id'], 'imei' => $item['imei']]
                    );
                }
            }

            Db::exec('DELETE FROM sale_items WHERE sale_id = :id', ['id' => $saleId]);
            Db::exec("DELETE FROM ledger_entries WHERE ref_id = :id AND type IN ('sale', 'cogs')", ['id' => $saleId]);
            Db::exec('DELETE FROM sales WHERE id = :id', ['id' => $saleId]);
        });
    }
}
