<?php

namespace App\Modules\SalesOrders;

use App\Modules\Sales\SalesService;
use App\Support\ApiException;
use App\Support\Counters;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\ProductLookup;
use App\Support\Uuid;

class SalesOrdersService
{
    public static function listSalesOrders(): array
    {
        $orders = Db::all('SELECT * FROM sales_orders ORDER BY created_at DESC');
        if ($orders === []) return [];

        $ids = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $items = Db::all("SELECT * FROM sales_order_items WHERE sales_order_id IN ($placeholders)", $ids);
        $byOrder = [];
        foreach ($items as $it) $byOrder[$it['sales_order_id']][] = $it;

        foreach ($orders as &$o) $o['items'] = $byOrder[$o['id']] ?? [];
        return $orders;
    }

    public static function createSalesOrder(array $body): array
    {
        $customerId = $body['customerId'] ?? null;
        $items = $body['items'] ?? [];
        $discount = (float) ($body['discount'] ?? 0);

        return Db::transaction(function () use ($customerId, $items, $discount, $body) {
            $customer = Db::findById('customers', $customerId);
            if ($customer === null) throw new ApiException('Customer not found', 400);

            $prods = ProductLookup::gstRateMap(array_column($items, 'productId'));
            $subtotal = 0.0;
            $gst = 0.0;
            foreach ($items as $it) {
                $qty = (float) $it['qty'];
                $rate = (float) $it['rate'];
                $subtotal += $qty * $rate;
                $gst += round($qty * $rate * (float) ($prods[$it['productId']]['gst_rate'] ?? 0) / 100);
            }
            $subtotal -= $discount;

            $orderNo = Counters::next('sales_order', 'SO');
            $orderId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            Db::insert('sales_orders', [
                'id' => $orderId, 'order_no' => $orderNo, 'customer_id' => $customerId, 'customer_name' => $customer['name'],
                'date' => $body['date'] ?? DateUtil::today(), 'subtotal' => $subtotal, 'discount' => $discount,
                'gst' => $gst, 'total' => $subtotal + $gst, 'notes' => $body['notes'] ?? '', 'created_at' => $now,
            ]);

            $savedItems = [];
            foreach ($items as $it) {
                $itemId = Uuid::v4();
                Db::exec(
                    'INSERT INTO sales_order_items (id, sales_order_id, product_id, product_name, qty, rate, gst_rate)
                     VALUES (:id, :sales_order_id, :product_id, :product_name, :qty, :rate, :gst_rate)',
                    [
                        'id' => $itemId, 'sales_order_id' => $orderId, 'product_id' => $it['productId'],
                        'product_name' => $prods[$it['productId']]['name'] ?? '', 'qty' => $it['qty'], 'rate' => $it['rate'],
                        'gst_rate' => $prods[$it['productId']]['gst_rate'] ?? 0,
                    ]
                );
                $savedItems[] = Db::findById('sales_order_items', $itemId);
            }

            return ['order' => Db::findById('sales_orders', $orderId), 'items' => $savedItems];
        });
    }

    public static function updateSalesOrderStatus(string $id, string $status): array
    {
        Db::updateById('sales_orders', $id, ['status' => $status]);
        $row = Db::findById('sales_orders', $id);
        if ($row === null) throw new ApiException('Sales order not found', 404);
        return $row;
    }

    public static function convertSalesOrder(string $id): array
    {
        return Db::transaction(function () use ($id) {
            $pdo = Db::pdo();
            $stmt = $pdo->prepare('SELECT * FROM sales_orders WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $order = $stmt->fetch();
            if ($order === false) throw new ApiException('Sales order not found', 400);
            if ($order['status'] === 'converted') throw new ApiException('Already converted', 400);

            $items = Db::all('SELECT product_id, qty, rate FROM sales_order_items WHERE sales_order_id = :id', ['id' => $id]);
            $saleItems = array_map(fn($it) => ['productId' => $it['product_id'], 'qty' => $it['qty'], 'rate' => $it['rate']], $items);

            $sale = SalesService::createSale([
                'customerId' => $order['customer_id'], 'items' => $saleItems, 'discount' => $order['discount'],
                'amountPaid' => 0, 'paymentMethod' => 'Cash', 'saleType' => 'retail',
                'notes' => 'Converted from ' . $order['order_no'],
            ]);

            Db::updateById('sales_orders', $id, ['status' => 'converted', 'converted_sale_id' => $sale['id']]);

            return ['order' => Db::findById('sales_orders', $id), 'sale' => $sale];
        });
    }

    public static function deleteSalesOrder(string $id): void
    {
        Db::deleteById('sales_orders', $id);
    }
}
