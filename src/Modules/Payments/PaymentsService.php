<?php

namespace App\Modules\Payments;

use App\Support\ApiException;
use App\Support\DateUtil;
use App\Support\Db;
use App\Support\Uuid;

class PaymentsService
{
    public static function listPayments(): array
    {
        return Db::all('SELECT * FROM payments ORDER BY created_at DESC');
    }

    // Mirrors fn_record_payment: records a payment and applies it against the
    // referenced sale/purchase/repair's outstanding balance, atomically.
    public static function recordPayment(array $body): array
    {
        $partyType = $body['partyType'] ?? null;
        $partyId = $body['partyId'] ?? null;
        $amount = (float) ($body['amount'] ?? 0);
        $method = $body['method'] ?? 'Cash';
        $refType = $body['refType'] ?? null;
        $refId = $body['refId'] ?? null;
        $date = $body['date'] ?? DateUtil::today();

        return Db::transaction(function () use ($partyType, $partyId, $amount, $method, $refType, $refId, $date) {
            if ($partyType === 'customer') {
                $party = Db::findById('customers', $partyId);
                $type = 'payment_in';
            } else {
                $party = Db::findById('suppliers', $partyId);
                $type = 'payment_out';
            }
            if ($party === null) throw new ApiException('Party not found', 400);

            $paymentId = Uuid::v4();
            Db::insert('payments', [
                'id' => $paymentId, 'type' => $type, 'party_type' => $partyType, 'party_id' => $partyId,
                'party_name' => $party['name'], 'amount' => $amount, 'method' => $method, 'date' => $date,
                'ref_type' => $refType, 'ref_id' => $refId, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            // MySQL evaluates a multi-column SET clause left to right, so by the
            // time `remaining`/`remaining_payment` is computed here, the paid
            // column has already been reassigned to its new (incremented) value
            // on this same row - adding :amt again on top of it would double count
            // the payment, so the second column only needs to subtract the
            // already-updated paid column, not add the amount a second time.
            if ($refType === 'sale') {
                Db::exec('UPDATE sales SET amount_paid = amount_paid + :amt, remaining = total - amount_paid WHERE id = :id', ['amt' => $amount, 'id' => $refId]);
            } elseif ($refType === 'purchase') {
                Db::exec('UPDATE purchases SET amount_paid = amount_paid + :amt, remaining = total - amount_paid WHERE id = :id', ['amt' => $amount, 'id' => $refId]);
            } elseif ($refType === 'repair') {
                Db::exec('UPDATE repairs SET advance_payment = advance_payment + :amt, remaining_payment = final_cost - advance_payment WHERE id = :id', ['amt' => $amount, 'id' => $refId]);
            }

            return Db::findById('payments', $paymentId);
        });
    }
}
