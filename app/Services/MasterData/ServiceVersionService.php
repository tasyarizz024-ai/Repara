<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Models\MasterVersion;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ServiceVersionService
{
    public function restore(Service $service, MasterVersion $version, User $actor): Service
    {
        if ($version->service_id !== $service->id) {
            throw new NotFoundHttpException;
        }

        $previousActorId = DB::selectOne('SELECT @repara_actor_id AS actor_id')->actor_id;
        DB::statement('SET @repara_actor_id = ?', [$actor->id]);

        try {
            return DB::transaction(function () use ($service, $version): Service {
                $lockedService = Service::query()->lockForUpdate()->findOrFail($service->id);
                $lockedVersion = MasterVersion::query()
                    ->where('service_id', $lockedService->id)
                    ->lockForUpdate()
                    ->findOrFail($version->id);

                $lockedService->fill($lockedVersion->snapshot)->save();

                return $lockedService->fresh();
            });
        } finally {
            DB::statement('SET @repara_actor_id = ?', [$previousActorId]);
        }
    }
}
