<?php
namespace App\Services;

use App\Http\Resources\CashRegisterResource;
use App\Http\Resources\SystemSettingResource;
use App\Models\CashRegister;
use App\Models\SystemSetting;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Throwable;

class SystemSettingService
{
    public function list(): AnonymousResourceCollection | array
    {
        $dataResult = SystemSetting::get();

        return SystemSettingResource::collection($dataResult);
    }

    public function find($id): ?SystemSettingResource
    {
        return new SystemSettingResource(SystemSetting::findOrFail($id));
    }
    

    public function findCurrent(): ?SystemSettingResource
    {
        return new SystemSettingResource(SystemSetting::firstOrFail());
    }

    public function create(Array $data): SystemSettingResource
    {
        try {
            DB::beginTransaction();

            $data['user_id'] = auth()->guard()->user()->id;
            
            $systemSetting = SystemSetting::create($data);

            DB::commit();
            return new SystemSettingResource($systemSetting);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function update(int | string $id, Array $data): SystemSettingResource
    {
        try {
            $systemSetting = SystemSetting::findOrFail($id);

            DB::beginTransaction();
            $systemSetting->update($data);
            DB::commit();
            return new SystemSettingResource($systemSetting);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
