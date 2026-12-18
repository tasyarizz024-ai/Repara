<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Device;
use App\Models\ServiceRequest;
use App\Models\User;

class ContextualAiService
{
    public function __construct(
        private readonly AiGateway $gateway,
    ) {}

    /**
     * @return array{ok: bool, reply: string, disclaimer: string, references: array<int, string>}
     */
    public function askWithUserContext(User $user, string $question): array
    {
        // Tolak jika pengguna menanyakan nomor dokumen RPR-* milik pengguna lain
        if (preg_match('/RPR-[A-Z0-9\-]+/i', $question, $match) === 1) {
            $docNo = strtoupper($match[0]);
            $foreign = ServiceRequest::query()
                ->where('doc_no', $docNo)
                ->where('customer_id', '!=', $user->id)
                ->exists();

            if ($foreign) {
                return [
                    'ok' => false,
                    'reply' => "Permintaan ditolak: Anda tidak memiliki akses ke data pesanan {$docNo}.",
                    'disclaimer' => 'Saran awal, bukan diagnosis final.',
                    'references' => [],
                ];
            }
        }

        $devices = Device::query()
            ->where('user_id', $user->id)
            ->with('deviceModel.brand')
            ->limit(5)
            ->get();

        $orders = ServiceRequest::query()
            ->where('customer_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $references = [];
        $contextLines = [];

        foreach ($devices as $device) {
            $label = trim(($device->deviceModel?->brand?->name ?? '').' '.($device->deviceModel?->name ?? 'Perangkat'));
            $references[] = "Perangkat: {$label}";
            $contextLines[] = "- Perangkat: {$label}";
        }

        foreach ($orders as $order) {
            $references[] = "Pesanan: {$order->doc_no} ({$order->status})";
            $contextLines[] = "- Pesanan {$order->doc_no} status {$order->status}: {$order->complaint}";
        }

        $contextBlock = count($contextLines) > 0
            ? "Konteks milik pengguna:\n".implode("\n", $contextLines)."\n\nPertanyaan: {$question}"
            : $question;

        $result = $this->gateway->consult($user, $contextBlock, 'contextual_assistant');

        return [
            'ok' => $result['ok'],
            'status' => $result['log']->status,
            'reply' => $result['reply'],
            'disclaimer' => $result['disclaimer'],
            'references' => $references,
        ];
    }
}
