<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Organization;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AiToolRouterService
{
    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function call(User $user, string $toolName, array $params = []): array
    {
        $tool = DB::table('ai_tools')
            ->where('name', $toolName)
            ->where('is_active', true)
            ->first();

        if (! $tool) {
            throw new InvalidArgumentException("Fungsi '{$toolName}' tidak terdaftar.");
        }

        $allowedRoles = json_decode((string) $tool->allowed_roles, true) ?: [];
        $userRoles = $user->roles()->pluck('name')->all();

        if (count(array_intersect($userRoles, $allowedRoles)) === 0) {
            throw new InvalidArgumentException("Peran Anda tidak memiliki izin memanggil '{$toolName}'.");
        }

        $result = match ($toolName) {
            'cek_status_pesanan' => $this->cekStatusPesanan($user, (string) ($params['doc_no'] ?? '')),
            'cek_garansi' => $this->cekGaransi($user, (string) ($params['doc_no'] ?? '')),
            'cari_mitra' => $this->cariMitra((string) ($params['keyword'] ?? '')),
            default => throw new InvalidArgumentException("Handler '{$toolName}' tidak tersedia."),
        };

        return [
            'tool' => $toolName,
            'params' => $params,
            'result' => $result,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cekStatusPesanan(User $user, string $docNo): array
    {
        $order = ServiceRequest::query()
            ->where('doc_no', $docNo)
            ->where('customer_id', $user->id)
            ->first();

        if (! $order) {
            return ['found' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }

        return [
            'found' => true,
            'doc_no' => $order->doc_no,
            'status' => $order->status,
            'total_amount' => $order->total_amount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cekGaransi(User $user, string $docNo): array
    {
        $order = ServiceRequest::query()
            ->where('doc_no', $docNo)
            ->where('customer_id', $user->id)
            ->first();

        if (! $order) {
            return ['found' => false, 'eligible' => false];
        }

        return [
            'found' => true,
            'doc_no' => $order->doc_no,
            'eligible' => $order->status === 'lunas_diserahkan',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cariMitra(string $keyword): array
    {
        return Organization::query()
            ->where('verification_status', 'verified')
            ->when($keyword !== '', fn ($q) => $q->where('name', 'like', '%'.$keyword.'%'))
            ->limit(5)
            ->get(['id', 'name', 'slug'])
            ->toArray();
    }
}
