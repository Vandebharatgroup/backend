<?php

namespace App\Modules\CashTransfers;

use App\Support\ApiException;
use App\Support\Db;
use App\Support\Uuid;

// Lets the shop owner record moving money between payment-method "buckets"
// (e.g. depositing cash in hand into the bank). Per the shop's own
// bookkeeping, Cash in Hand is never reduced by a deposit - only the
// destination bucket (Bank/UPI/Card) goes up - so a transfer only adds a
// single payment_in row to the shared `payments` ledger (what
// DashboardService nets to compute balances). The from/to/note/date are
// kept in a separate `cash_transfers` table purely for display/undo, since
// there's no corresponding debit row to read them back from.
class CashTransfersService
{
    public static function listTransfers(): array
    {
        $rows = Db::all('SELECT * FROM cash_transfers ORDER BY created_at DESC');
        return array_map(fn($r) => [
            'id' => $r['id'], 'fromMethod' => $r['from_method'], 'toMethod' => $r['to_method'],
            'amount' => (float) $r['amount'], 'date' => $r['date'], 'note' => $r['note'], 'createdAt' => $r['created_at'],
        ], $rows);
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
            $paymentId = Uuid::v4();
            $now = gmdate('Y-m-d H:i:s');
            $label = $note !== '' ? $note : "Transfer: $from -> $to";

            Db::insert('payments', [
                'id' => $paymentId, 'type' => 'payment_in', 'party_type' => 'internal', 'party_id' => $transferId,
                'party_name' => $label, 'amount' => $amount, 'method' => $to, 'date' => $date,
                'ref_type' => 'transfer', 'ref_id' => $transferId, 'created_at' => $now,
            ]);
            Db::insert('cash_transfers', [
                'id' => $transferId, 'from_method' => $from, 'to_method' => $to, 'amount' => $amount,
                'date' => $date, 'note' => $note !== '' ? $note : null, 'payment_id' => $paymentId, 'created_at' => $now,
            ]);

            return [
                'id' => $transferId, 'fromMethod' => $from, 'toMethod' => $to,
                'amount' => $amount, 'date' => $date, 'note' => $note,
            ];
        });
    }

    // Removes both the ledger credit and the display row, by the shared id,
    // so a mistaken entry can be undone cleanly without leaving anything dangling.
    public static function deleteTransfer(string $id): void
    {
        Db::exec("DELETE FROM payments WHERE ref_type = 'transfer' AND ref_id = :id", ['id' => $id]);
        Db::exec('DELETE FROM cash_transfers WHERE id = :id', ['id' => $id]);
    }
}
