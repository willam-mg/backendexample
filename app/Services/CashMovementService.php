<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Http\Resources\CashMovementResource;
use App\Models\CashMovement;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Calculation\Logical\Boolean;

class CashMovementService
{
    public function __construct() {}

    public function list(
        string | null $dateCreatedStart = null,
        string | null $dateCreatedEnd = null,
        int | null $cashRegisterId = null,
        int $perPage = 10,
        bool $toExport = false
    ): AnonymousResourceCollection | array
    {
        $dataResult = CashMovement::when($dateCreatedStart, function ($query) use ($dateCreatedStart) {
                $query->where('datetime_created', '>=', Carbon::parse($dateCreatedStart)->startOfDay());
            })->when($dateCreatedEnd, function ($query) use ($dateCreatedEnd) {
                $query->where('datetime_created', '<=', Carbon::parse($dateCreatedEnd)->endOfDay());
            })->when($cashRegisterId, function ($query) use ($cashRegisterId) {
                $query->where('cash_register_id',  $cashRegisterId);
            })->orderBy('datetime_created', 'desc');

        if ($toExport) {
            $dataResult = $dataResult->get();
            return $dataResult->toArray();
        }

        $dataResult = $dataResult->paginate($perPage);
        return CashMovementResource::collection($dataResult);
    }

    public function find(int $id): ?CashMovementResource
    {
        return new CashMovementResource(CashMovement::findOrFail($id));
    }

    /**
     * Set type and related entitty movement
     * @return array
     */
    public function setTypeMovement($typeMovement, $value): array
    {
        switch ($typeMovement->value) {
            case CashMovementTypeEnum::TRANSACTION->value:
                return [
                    'related_transaction_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::CHEQUE->value:
                return [
                    'related_cheque_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::TRANSFER->value:
                return [
                    'related_transfer_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::SERVICE_PAYMENT->value:
                return [
                    'related_service_payment_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::CARD_CREDIT_PAYMENT->value:
                return [
                    'related_cash_credit_payment_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::CARD_CREDIT_WITHDRAWAL->value:
                return [
                    'related_cash_credit_withdrawal_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::LOAN_INSTALLEMENT->value:
                return [
                    'related_loan_installemnt_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            case CashMovementTypeEnum::FOREING_EXCHANGE->value:
                return [
                    'related_foreign_exchange_operation_id' => $value,
                    'type' => $typeMovement
                ];
                break;
            default:
                break;
            case CashMovementTypeEnum::INCREMENTO->value:
            case CashMovementTypeEnum::DISMINUCION->value:
            case CashMovementTypeEnum::ARQUEO->value:
            case CashMovementTypeEnum::DIFERENCIA->value:
            case CashMovementTypeEnum::RETIRO->value:
            case CashMovementTypeEnum::DEPOSITO->value:
                return [
                    'type' => $typeMovement
                ];
                break;
        }
        return [];
    }

    public function create(Array $data): CashMovementResource
    {
        try {
            DB::beginTransaction();

            $data['performed_by'] = auth()->guard()->user()->id;
            $CashMovement = CashMovement::create($data);

            DB::commit();
            return new CashMovementResource($CashMovement);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function update(int $id, Array $data): CashMovementResource
    {
        try {
            $CashMovement = CashMovement::findOrFail($id);

            DB::beginTransaction();
            $CashMovement->update($data);
            DB::commit();
            return new CashMovementResource($CashMovement);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function delete(int $id): void
    {
        try {
            $CashMovement = CashMovement::findOrFail($id);
            DB::beginTransaction();
            $CashMovement->delete();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function restore(int $id): void
    {
        try {
            $branchOffice = CashMovement::withTrashed()->findOrfail($id);        
            DB::beginTransaction();
            $branchOffice->restore();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function cancel($id): void
    {
        try {
            $cashMovement = CashMovement::findOrfail($id);
            $cashMovement->cancel();

            DB::beginTransaction();
            $cashMovement->restore();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
