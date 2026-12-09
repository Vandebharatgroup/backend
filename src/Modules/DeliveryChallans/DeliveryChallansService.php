<?php

namespace App\Modules\DeliveryChallans;

use App\Support\ApiException;
use App\Support\Counters;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\Uuid;

class DeliveryChallansService
{
    public static function listDeliveryChallans(): array
    {
        $rows = Db::all(
            'SELECT dc.*, s.invoice_no, c.name AS customer_name
             FROM delivery_challans dc
             JOIN sales s ON s.id = dc.sale_id
             JOIN customers c ON c.id = s.customer_id
             ORDER BY dc.created_at DESC'
        );
        if ($rows === []) return [];

        $saleIds = array_column($rows, 'sale_id');
        $placeholders = implode(',', array_fill(0, count($saleIds), '?'));
        $items = Db::all("SELECT * FROM sale_items WHERE sale_id IN ($placeholders)", $saleIds);
        $bySale = [];
        foreach ($items as $it) $bySale[$it['sale_id']][] = $it;

        foreach ($rows as &$r) $r['items'] = $bySale[$r['sale_id']] ?? [];
        return $rows;
    }

    public static function createDeliveryChallan(array $body): array
    {
        $saleId = $body['saleId'] ?? null;

        return Db::transaction(function () use ($saleId, $body) {
            $sale = Db::one(
                'SELECT s.invoice_no, c.name AS customer_name FROM sales s JOIN customers c ON c.id = s.customer_id WHERE s.id = :id',
                ['id' => $saleId]
            );
            if ($sale === null) throw new ApiException('Sale not found', 400);

            $challanNo = Counters::next('challan', 'DC');
            $challanId = Uuid::v4();
            Db::insert('delivery_challans', [
                'id' => $challanId, 'challan_no' => $challanNo, 'sale_id' => $saleId,
                'vehicle_no' => $body['vehicleNo'] ?? '', 'notes' => $body['notes'] ?? '',
                'date' => $body['date'] ?? DateUtil::today(), 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            $challan = Db::findById('delivery_challans', $challanId);
            $challan['invoice_no'] = $sale['invoice_no'];
            $challan['customer_name'] = $sale['customer_name'];
            $challan['items'] = Db::all('SELECT * FROM sale_items WHERE sale_id = :id', ['id' => $saleId]);
            return $challan;
        });
    }

    public static function deleteDeliveryChallan(string $id): void
    {
        Db::deleteById('delivery_challans', $id);
    }
}
