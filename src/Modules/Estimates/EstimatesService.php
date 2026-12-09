<?php

namespace App\Modules\Estimates;

use App\Modules\Sales\SalesService;
use App\Support\ApiException;
use App\Support\Counters;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\ProductLookup;
use App\Support\Uuid;

class EstimatesService
{
    public static function listEstimates(): array
    {
        $estimates = Db::all('SELECT * FROM estimates ORDER BY created_at DESC');
        if ($estimates === []) return [];

        $ids = array_column($estimates, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $items = Db::all("SELECT * FROM estimate_items WHERE estimate_id IN ($placeholders)", $ids);
        $byEstimate = [];
        foreach ($items as $it) $byEstimate[$it['estimate_id']][] = $it;

        foreach ($estimates as &$e) $e['items'] = $byEstimate[$e['id']] ?? [];
        return $estimates;
    }

    public static function createEstimate(array $body): array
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

            $estimateNo = Counters::next('estimate', 'EST');
            $estimateId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            Db::insert('estimates', [
                'id' => $estimateId, 'estimate_no' => $estimateNo, 'customer_id' => $customerId, 'customer_name' => $customer['name'],
                'date' => $body['date'] ?? DateUtil::today(), 'valid_till' => $body['validTill'] ?? null,
                'subtotal' => $subtotal, 'discount' => $discount, 'gst' => $gst, 'total' => $subtotal + $gst,
                'notes' => $body['notes'] ?? '', 'created_at' => $now,
            ]);

            $savedItems = [];
            foreach ($items as $it) {
                $itemId = Uuid::v4();
                Db::exec(
                    'INSERT INTO estimate_items (id, estimate_id, product_id, product_name, qty, rate, gst_rate)
                     VALUES (:id, :estimate_id, :product_id, :product_name, :qty, :rate, :gst_rate)',
                    [
                        'id' => $itemId, 'estimate_id' => $estimateId, 'product_id' => $it['productId'],
                        'product_name' => $prods[$it['productId']]['name'] ?? '', 'qty' => $it['qty'], 'rate' => $it['rate'],
                        'gst_rate' => $prods[$it['productId']]['gst_rate'] ?? 0,
                    ]
                );
                $savedItems[] = Db::findById('estimate_items', $itemId);
            }

            return ['estimate' => Db::findById('estimates', $estimateId), 'items' => $savedItems];
        });
    }

    public static function updateEstimateStatus(string $id, string $status): array
    {
        Db::updateById('estimates', $id, ['status' => $status]);
        $row = Db::findById('estimates', $id);
        if ($row === null) throw new ApiException('Estimate not found', 404);
        return $row;
    }

    // Mirrors fn_convert_estimate: turns an accepted quotation into a real invoice
    // by delegating to the exact same sale-creation logic as the POS.
    public static function convertEstimate(string $id): array
    {
        return Db::transaction(function () use ($id) {
            $pdo = Db::pdo();
            $stmt = $pdo->prepare('SELECT * FROM estimates WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $estimate = $stmt->fetch();
            if ($estimate === false) throw new ApiException('Estimate not found', 400);
            if ($estimate['status'] === 'converted') throw new ApiException('Already converted', 400);

            $items = Db::all('SELECT product_id, qty, rate FROM estimate_items WHERE estimate_id = :id', ['id' => $id]);
            $saleItems = array_map(fn($it) => ['productId' => $it['product_id'], 'qty' => $it['qty'], 'rate' => $it['rate']], $items);

            $sale = SalesService::createSale([
                'customerId' => $estimate['customer_id'], 'items' => $saleItems, 'discount' => $estimate['discount'],
                'amountPaid' => 0, 'paymentMethod' => 'Cash', 'saleType' => 'retail',
                'notes' => 'Converted from ' . $estimate['estimate_no'],
            ]);

            Db::updateById('estimates', $id, ['status' => 'converted', 'converted_sale_id' => $sale['id']]);

            return ['estimate' => Db::findById('estimates', $id), 'sale' => $sale];
        });
    }

    public static function deleteEstimate(string $id): void
    {
        Db::deleteById('estimates', $id);
    }
}
