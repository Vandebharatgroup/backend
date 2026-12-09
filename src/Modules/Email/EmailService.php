<?php

namespace App\Modules\Email;

use App\Support\DateUtil;
use App\Support\Db;
use App\Support\Uuid;

class EmailService
{
    public static function logEmailAttempt(array $b): array
    {
        $id = Uuid::v4();
        Db::insert('email_logs', [
            'id' => $id,
            'event' => $b['event'] ?? null,
            'recipient' => $b['recipient'] ?? null,
            'subject' => $b['subject'] ?? null,
            'content' => $b['content'] ?? null,
            'related_id' => $b['relatedId'] ?? null,
            'sent_date' => DateUtil::today(),
            'status' => 'failed',
            'failure_reason' => 'Email provider not configured. Configure an SMTP/API integration to enable sending.',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return Db::findById('email_logs', $id);
    }

    public static function listEmailLogs(): array
    {
        return Db::all('SELECT * FROM email_logs ORDER BY created_at DESC');
    }
}
