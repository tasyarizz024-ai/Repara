<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\LoadTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Week12LoadTestSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_load_test_seeder_creates_fifty_thousand_valid_requests_and_items(): void
    {
        $this->seed(LoadTestSeeder::class);

        $this->assertSame(50000, DB::table('service_requests')->where('idempotency_key', 'like', 'load-test-%')->count());
        $this->assertSame(50000, DB::table('service_requests')
            ->where('idempotency_key', 'like', 'load-test-%')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('users')
                    ->whereColumn('users.id', 'service_requests.customer_id');
            })
            ->count());
        $this->assertSame(50000, DB::table('service_request_items')
            ->join('service_requests', 'service_requests.id', '=', 'service_request_items.service_request_id')
            ->where('service_requests.idempotency_key', 'like', 'load-test-%')
            ->count());

        $this->assertSame(50000, DB::table('service_requests')->where('doc_no', 'like', 'LOAD-%')->distinct()->count('doc_no'));
        $this->assertSame(50000, DB::table('service_request_items')
            ->join('service_requests', 'service_requests.id', '=', 'service_request_items.service_request_id')
            ->where('service_requests.idempotency_key', 'like', 'load-test-%')
            ->count());
    }
}
