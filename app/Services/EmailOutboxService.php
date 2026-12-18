<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailOutboxService
{
    public function queue(string $recipientEmail, string $subject, string $body): EmailOutbox
    {
        return EmailOutbox::query()->create([
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'body' => $body,
            'status' => 'pending',
            'attempts' => 0,
        ]);
    }

    /**
     * @param  callable(EmailOutbox): void|null  $sender
     * @return array{sent: int, failed: int}
     */
    public function processPending(?callable $sender = null, int $limit = 20): array
    {
        $claimedIds = DB::transaction(function () use ($limit): array {
            $rows = EmailOutbox::query()
                ->where('status', 'pending')
                ->orderBy('id')
                ->limit($limit)
                ->lockForUpdate()
                ->get();

            $ids = [];
            foreach ($rows as $row) {
                $row->forceFill([
                    'status' => 'processing',
                    'locked_at' => now(),
                ])->save();
                $ids[] = $row->id;
            }

            return $ids;
        });

        $sent = 0;
        $failed = 0;

        foreach ($claimedIds as $id) {
            $row = EmailOutbox::query()->find($id);
            if (! $row) {
                continue;
            }

            try {
                if ($sender !== null) {
                    $sender($row);
                } else {
                    Mail::raw($row->body, function ($message) use ($row): void {
                        $message->to($row->recipient_email)->subject($row->subject);
                    });
                }

                $row->forceFill([
                    'status' => 'sent',
                    'attempts' => $row->attempts + 1,
                    'sent_at' => now(),
                    'last_error' => null,
                ])->save();
                $sent++;
            } catch (Throwable $e) {
                $row->forceFill([
                    'status' => 'failed',
                    'attempts' => $row->attempts + 1,
                    'last_error' => $e->getMessage(),
                ])->save();
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }
}
