<?php
namespace App\Services;

use App\Http\Resources\CashierResource;
use App\Models\Cashier;
use App\Models\User;
use App\Services\Helpers\FileUploadService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CashierService
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function list(int $perPage = 10): AnonymousResourceCollection
    {
        $dataResult = Cashier::paginate($perPage);
        return CashierResource::collection($dataResult);
    }

    public function find(int $id): ?CashierResource
    {
        return new CashierResource(Cashier::findOrFail($id));
    }

    public function create(Array $data, $photo = null): CashierResource
    {
        try {
            $user = User::where('email', $data['email'])->first();

            DB::beginTransaction();
            if (!$user) {
                $user = User::create([
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                ]);
            }

            $data['user_id'] = $user->id;
            $cashier = Cashier::create($data);

            if ($photo) {
                $cashier->photo_src = $this->fileUploadService->saveImage($photo, $cashier->id, 'Cashier');
                $cashier->save();
            }

            DB::commit();
            return new CashierResource($cashier);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function update(int $id, Array $data, $photo = null): CashierResource
    {
        try {
            $cashier = Cashier::findOrFail($id);

            DB::beginTransaction();

            if (array_key_exists('email', $data)) {
                $user = User::where('email', $cashier->user->email)->first();
                if ($user){
                    $user->email = $data['email'];
                    $user->save();
                }
            }

            $cashier->update($data);
            
            if ($photo) {
                $cashier->photo_src = $this->fileUploadService->saveImage($photo, $cashier->id, 'Cashier', $cashier->photo_src);
                $cashier->save();
            }
            DB::commit();
            return new CashierResource($cashier);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function changePassword(int $id, $password): CashierResource
    {
        try {
            $cashier = Cashier::findOrFail($id);
            $user = $cashier->user;

            DB::beginTransaction();

            $user->password = Hash::make($password);
            $user->save();

            DB::commit();
            return new CashierResource($cashier);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function delete(int $id): void
    {
        try {
            $Cashier = Cashier::findOrFail($id);
            DB::beginTransaction();
            $Cashier->delete();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function restore(int $id): void
    {
        try {
            $branchOffice = Cashier::withTrashed()->findOrfail($id);        
            DB::beginTransaction();
            $branchOffice->restore();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
