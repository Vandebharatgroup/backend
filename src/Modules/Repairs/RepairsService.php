<?php

namespace App\Modules\Repairs;

use App\Support\ApiException;
use App\Support\Counters;
use App\Support\Db;
use App\Support\Uuid;

class RepairsService
{
    // Shared by create/update/addPart: recomputes subtotal (service charge +
    // parts cost), GST (if the job has a gst_rate > 0) and the real
    // CGST/SGST vs IGST split - same customer-state-vs-business-state rule
    // used for Sales (SalesService::createSale()) - then final_cost/remaining.
    // Repairs aren't required to charge GST (plenty of shops bill repair
    // labour without it), so gst_rate = 0 just means subtotal = final_cost,
    // same as before GST support existed.
    private static function computeTotals(string $id, float $serviceCharge, float $gstRate, float $advancePayment): array
    {
        $partsCost = (float) Db::one('SELECT COALESCE(SUM(cost),0) AS total FROM repair_parts WHERE repair_id = :id', ['id' => $id])['total'];
        $subtotal = $serviceCharge + $partsCost;
        $gst = round($subtotal * $gstRate / 100, 2);

        $repair = Db::findById('repairs', $id);
        $customer = Db::findById('customers', $repair['customer_id']);
        $settings = Db::one('SELECT * FROM settings WHERE id = 1') ?? [];
        $businessState = trim((string) ($settings['state'] ?? 'Rajasthan'));
        $customerState = trim((string) ($customer['state'] ?? ''));
        $isInterstate = $customerState !== '' && strcasecmp($customerState, $businessState) !== 0;

        $cgst = $gst > 0 && !$isInterstate ? round($gst / 2, 2) : 0;
        $sgst = $gst > 0 && !$isInterstate ? round($gst / 2, 2) : 0;
        $igst = $gst > 0 && $isInterstate ? $gst : 0;

        $finalCost = $subtotal + $gst;
        return [
            'subtotal' => $subtotal, 'gst' => $gst, 'cgst' => $cgst, 'sgst' => $sgst, 'igst' => $igst,
            'final_cost' => $finalCost, 'remaining_payment' => $finalCost - $advancePayment,
        ];
    }

    public static function listRepairs(): array
    {
        $repairs = Db::all('SELECT * FROM repairs ORDER BY created_at DESC');
        if ($repairs === []) return [];

        $ids = array_column($repairs, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $parts = Db::all("SELECT * FROM repair_parts WHERE repair_id IN ($placeholders)", $ids);
        $history = Db::all("SELECT * FROM repair_status_history WHERE repair_id IN ($placeholders)", $ids);

        $partsBy = [];
        foreach ($parts as $p) $partsBy[$p['repair_id']][] = $p;
        $historyBy = [];
        foreach ($history as $h) $historyBy[$h['repair_id']][] = $h;

        foreach ($repairs as &$r) {
            $r['parts_used'] = $partsBy[$r['id']] ?? [];
            $r['status_history'] = $historyBy[$r['id']] ?? [];
        }
        return $repairs;
    }

    public static function createRepair(array $b): array
    {
        $customerId = $b['customerId'] ?? null;

        return Db::transaction(function () use ($b, $customerId) {
            $customer = Db::findById('customers', $customerId);
            if ($customer === null) throw new ApiException('Customer not found', 400);

            $repairNo = Counters::next('repair', 'REP');
            $repairId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            $serviceCharge = (float) ($b['serviceCharge'] ?? 0);
            $gstRate = (float) ($b['gstRate'] ?? 0);
            $advancePayment = (float) ($b['advancePayment'] ?? 0);

            Db::insert('repairs', [
                'id' => $repairId, 'repair_no' => $repairNo, 'customer_id' => $customerId, 'customer_name' => $customer['name'],
                'phone' => $customer['phone'], 'email' => $customer['email'], 'brand' => $b['brand'] ?? null, 'model' => $b['model'] ?? null,
                'imei' => $b['imei'] ?? null, 'color' => $b['color'] ?? null, 'device_condition' => $b['deviceCondition'] ?? null,
                'reported_problem' => $b['reportedProblem'] ?? null, 'physical_damage' => $b['physicalDamage'] ?? '',
                'accessories_received' => $b['accessoriesReceived'] ?? '', 'estimated_cost' => (float) ($b['estimatedCost'] ?? 0),
                'service_charge' => $serviceCharge, 'gst_rate' => $gstRate, 'advance_payment' => $advancePayment,
                'payment_method' => $b['paymentMethod'] ?? 'Cash',
                'subtotal' => $serviceCharge, 'gst' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0,
                'remaining_payment' => $serviceCharge - $advancePayment, 'final_cost' => $serviceCharge,
                'assigned_technician' => $b['assignedTechnician'] ?? null, 'expected_delivery_date' => $b['expectedDeliveryDate'] ?? null,
                'notes' => $b['notes'] ?? '', 'created_at' => $now,
            ]);

            Db::exec(
                'INSERT INTO repair_status_history (id, repair_id, status, date) VALUES (:id, :repair_id, :status, CURDATE())',
                ['id' => Uuid::v4(), 'repair_id' => $repairId, 'status' => 'Received']
            );

            Db::updateById('repairs', $repairId, self::computeTotals($repairId, $serviceCharge, $gstRate, $advancePayment));

            // Mirrors SalesService/PurchasesService: logs the initial advance into
            // the shared payments ledger (tagged with this job's own payment
            // method) so DashboardService's cash/bank balance calc can treat
            // sales, purchases and repairs the same way, instead of only seeing
            // the running advance_payment total with no method attached.
            if ($advancePayment > 0) {
                Db::exec(
                    'INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
                     VALUES (:id, :type, :party_type, :party_id, :party_name, :amount, :method, :date, :ref_type, :ref_id, :created_at)',
                    [
                        'id' => Uuid::v4(), 'type' => 'payment_in', 'party_type' => 'customer', 'party_id' => $customerId,
                        'party_name' => $customer['name'], 'amount' => $advancePayment, 'method' => $b['paymentMethod'] ?? 'Cash',
                        'date' => date('Y-m-d'), 'ref_type' => 'repair', 'ref_id' => $repairId, 'created_at' => $now,
                    ]
                );
            }

            return Db::findById('repairs', $repairId);
        });
    }

    public static function updateRepairStatus(string $id, string $status): array
    {
        return Db::transaction(function () use ($id, $status) {
            $repair = Db::findById('repairs', $id);
            if ($repair === null) throw new ApiException('Repair not found', 400);

            $actualDeliveryDate = $repair['actual_delivery_date'];
            if ($status === 'Delivered' && $actualDeliveryDate === null) {
                $actualDeliveryDate = date('Y-m-d');
            }
            Db::updateById('repairs', $id, ['status' => $status, 'actual_delivery_date' => $actualDeliveryDate]);

            Db::exec(
                'INSERT INTO repair_status_history (id, repair_id, status, date) VALUES (:id, :repair_id, :status, CURDATE())',
                ['id' => Uuid::v4(), 'repair_id' => $id, 'status' => $status]
            );

            return Db::findById('repairs', $id);
        });
    }

    // General edit of a repair job's intake/job details (not status, which
    // has its own endpoint). Recomputes final_cost/remaining_payment since
    // serviceCharge or advancePayment may have changed.
    public static function updateRepairDetails(string $id, array $b): array
    {
        return Db::transaction(function () use ($id, $b) {
            $repair = Db::findById('repairs', $id);
            if ($repair === null) throw new ApiException('Repair not found', 404);

            $serviceCharge = (float) ($b['serviceCharge'] ?? $repair['service_charge']);
            $gstRate = (float) ($b['gstRate'] ?? $repair['gst_rate']);
            $advancePayment = (float) ($b['advancePayment'] ?? $repair['advance_payment']);

            Db::updateById('repairs', $id, array_merge([
                'brand' => $b['brand'] ?? $repair['brand'], 'model' => $b['model'] ?? $repair['model'],
                'imei' => $b['imei'] ?? $repair['imei'], 'color' => $b['color'] ?? $repair['color'],
                'device_condition' => $b['deviceCondition'] ?? $repair['device_condition'],
                'reported_problem' => $b['reportedProblem'] ?? $repair['reported_problem'],
                'accessories_received' => $b['accessoriesReceived'] ?? $repair['accessories_received'],
                'estimated_cost' => (float) ($b['estimatedCost'] ?? $repair['estimated_cost']),
                'service_charge' => $serviceCharge, 'gst_rate' => $gstRate, 'advance_payment' => $advancePayment,
                'payment_method' => $b['paymentMethod'] ?? $repair['payment_method'],
                'assigned_technician' => $b['assignedTechnician'] ?? $repair['assigned_technician'],
                'expected_delivery_date' => $b['expectedDeliveryDate'] ?? $repair['expected_delivery_date'],
            ], self::computeTotals($id, $serviceCharge, $gstRate, $advancePayment)));

            // Editing a job can be the only place its advance payment is ever
            // set (e.g. created at 0, then paid later) - without this, raising
            // it here would update the repair row but never reach the shared
            // payments ledger, so Dashboard's cash/bank balances would silently
            // miss it. Logs just the delta over whatever's already recorded for
            // this repair (same subtraction used by the 0011 backfill), so
            // repeated edits/recordPayment calls can't double-count.
            $alreadyRecorded = (float) (Db::one(
                "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE ref_type = 'repair' AND ref_id = :id",
                ['id' => $id]
            )['total'] ?? 0);
            $delta = $advancePayment - $alreadyRecorded;
            if ($delta > 0.0001) {
                Db::exec(
                    'INSERT INTO payments (id, type, party_type, party_id, party_name, amount, method, date, ref_type, ref_id, created_at)
                     VALUES (:id, :type, :party_type, :party_id, :party_name, :amount, :method, :date, :ref_type, :ref_id, :created_at)',
                    [
                        'id' => Uuid::v4(), 'type' => 'payment_in', 'party_type' => 'customer', 'party_id' => $repair['customer_id'],
                        'party_name' => $repair['customer_name'], 'amount' => $delta, 'method' => $b['paymentMethod'] ?? $repair['payment_method'],
                        'date' => date('Y-m-d'), 'ref_type' => 'repair', 'ref_id' => $id, 'created_at' => gmdate('Y-m-d H:i:s'),
                    ]
                );
            }

            $repair = Db::findById('repairs', $id);
            $repair['parts_used'] = Db::all('SELECT * FROM repair_parts WHERE repair_id = :id', ['id' => $id]);
            return $repair;
        });
    }

    // Reverses any spare-parts stock this job consumed and removes its
    // records, including any advance payment recorded on the job itself.
    // Safe to allow unconditionally: a repair only ever feeds profit/loss
    // once its status is "Delivered" (see ReportsService::pnlReport()), and
    // the advance payment isn't counted anywhere else, so removing the row
    // removes it from every report automatically.
    public static function deleteRepair(string $id): void
    {
        Db::transaction(function () use ($id) {
            $repair = Db::findById('repairs', $id);
            if ($repair === null) throw new ApiException('Repair not found', 404);

            $parts = Db::all('SELECT * FROM repair_parts WHERE repair_id = :id', ['id' => $id]);
            foreach ($parts as $part) {
                Db::exec('UPDATE products SET current_stock = current_stock + :qty WHERE id = :id', ['qty' => $part['qty'], 'id' => $part['product_id']]);
            }

            Db::exec('DELETE FROM repair_parts WHERE repair_id = :id', ['id' => $id]);
            Db::exec('DELETE FROM repair_status_history WHERE repair_id = :id', ['id' => $id]);
            Db::exec('DELETE FROM repairs WHERE id = :id', ['id' => $id]);
        });
    }

    public static function addRepairPart(string $repairId, string $productId, float $qty): array
    {
        return Db::transaction(function () use ($repairId, $productId, $qty) {
            $pdo = Db::pdo();
            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $productId]);
            $product = $stmt->fetch();
            if ($product === false) throw new ApiException('Product not found', 400);
            if ((float) $product['current_stock'] < $qty) throw new ApiException("Insufficient stock for {$product['name']}", 400);

            Db::exec('UPDATE products SET current_stock = current_stock - :qty WHERE id = :id', ['qty' => $qty, 'id' => $productId]);
            $cost = (float) $product['purchase_price'] * $qty;

            Db::exec(
                'INSERT INTO repair_parts (id, repair_id, product_id, name, qty, cost) VALUES (:id, :repair_id, :product_id, :name, :qty, :cost)',
                ['id' => Uuid::v4(), 'repair_id' => $repairId, 'product_id' => $productId, 'name' => $product['name'], 'qty' => $qty, 'cost' => $cost]
            );

            $repair = Db::findById('repairs', $repairId);
            Db::updateById('repairs', $repairId, self::computeTotals(
                $repairId, (float) $repair['service_charge'], (float) $repair['gst_rate'], (float) $repair['advance_payment']
            ));

            $repair = Db::findById('repairs', $repairId);
            $repair['parts_used'] = Db::all('SELECT * FROM repair_parts WHERE repair_id = :id', ['id' => $repairId]);
            return $repair;
        });
    }
}
