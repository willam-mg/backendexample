<?php
namespace App\Services;

use App\Enums\CashMovementFlowEnum;
use App\Enums\CashMovementTypeEnum;
use App\Enums\CashRegisterStatusEnum;
use App\Enums\Currency;
use App\Enums\TransactionTypeEnum;
use App\Helpers\UtilHelper;
use App\Http\Resources\ExchangeFractioningResource;
use App\Http\Resources\TransactionResource;
use App\Models\CashRegister;
use App\Models\ExchangeFractioning;
use App\Models\Transaction;
use App\Services\Helpers\FileUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExchangeFractioningService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    public function create(Array $dataRequest): ExchangeFractioningResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend->id,
            ];
            $exchangeFractioning = ExchangeFractioning::create($dataRequest);

            $this->cashRegisterService->withdrawOnActive(
                $exchangeFractioning->currency, 
                $exchangeFractioning->amount,
                CashMovementTypeEnum::EXCHANGE_FRACTIONING,
                $exchangeFractioning->id,
                'Canje o fraccionamiento retiro'
            );

            $this->cashRegisterService->depositOnActive(
                $exchangeFractioning->currency, 
                $exchangeFractioning->amount_to_deliver,
                CashMovementTypeEnum::EXCHANGE_FRACTIONING,
                $exchangeFractioning->id,
                'Canje o fraccionamiento deposito'
            );

            DB::commit();
            return new ExchangeFractioningResource($exchangeFractioning);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
