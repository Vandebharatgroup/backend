<?php

namespace App\Modules\CashTransfers;

use App\Support\ApiException;
use App\Support\Db;
use App\Support\Uuid;

// Lets the shop owner record moving money between payment-method "buckets"
// (e.g. depositing cash in hand into the bank) - DashboardService computes
// Cash in Hand / Bank Balance / per-method balances purely by netting the
// shared `payments` ledger, so a transfer is just a matched pair of rows on
// that same ledger: money out of the "from" method, money into the "to"
// method, linked by a shared ref_id so they always show/undo together.
class CashTransfersService
{
    public static function listTransfers(): array
    {
        $rows = Db::all("SELECT * FROM payments WHERE ref_type = 'transfer' AND type = 'payment_out' ORDER BY created_at DESC");
        $out = [];
        foreach ($rows as $r) {
            $to = Db::one("SELECT method FROM payments WHERE ref_type = 'transfer' AND type = 'payment_in' AND ref_id = :id", ['id' => $r['ref_id']]);
            $out[] = [
                'id' => $r['ref_id'], 'fromMethod' => $r['method'], 'toMethod' => $to['method'] ?? null,
                'amount' => (float) $r['amount'], 'date' => $r['date'], 'note' => $r['party_name'], 'createdAt' => $r['created_at'],
            ];
        }
        return $out;
    }

    public static function createTransfer(array $b): array
    {
        $from = trim((string) ($b['fromMethod'] ?? ''));
        $to = trim((string) ($b['toMethod'] ?? ''));
        $amount = (float) ($b['amount'] ?? 0);
        $date = $b['date'] ?? date('Y-m-d');
        $note = trim((string) ($b['note'] ?? ''));

        if ($from === '' || $to === '') throw new ApiException('Pick both a from and to method', 400);
        if (strcasecmp($from, $to) === 0) throw new ApiException('From and To must be different methods', 400);
        if ($amount <= 0) throw new ApiException('Amount must be greater than 0', 400);

        return Db::transaction(function () use ($from, $to, $amount, $date, $note) {
            $transferId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            $label = $note !== '' ? $note : "Transfer: $from -> $to";

            Db::insert('payments', [
                'id' => Uuid::v4(), 'type' => 'payment_out', 'party_type' => 'internal', 'party_id' => $transferId,
                'party_name' => $label, 'amount' => $amount, 'method' => $from, 'date' => $date,
                'ref_type' => 'transfer', 'ref_id' => $transferId, 'created_at' => $now,
            ]);
            Db::insert('payments', [
                'id' => Uuid::v4(), 'type' => 'payment_in', 'party_type' => 'internal', 'party_id' => $transferId,
                'party_name' => $label, 'amount' => $amount, 'method' => $to, 'date' => $date,
                'ref_type' => 'transfer', 'ref_id' => $transferId, 'created_at' => $now,
            ]);

            return [
                'id' => $transferId, 'fromMethod' => $from, 'toMethod' => $to,
                'amount' => $amount, 'date' => $date, 'note' => $label,
            ];
        });
    }

    // Removes both legs of a transfer (identified by the shared ref_id) -
    // lets a mistaken entry be undone cleanly without leaving a dangling row.
    public static function deleteTransfer(string $id): void
    {
        Db::exec("DELETE FROM payments WHERE ref_type = 'transfer' AND ref_id = :id", ['id' => $id]);
    }
}
