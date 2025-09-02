<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Enums\Currency;
use App\Enums\ExchangeTypeEnum;
use App\Http\Resources\ForeignExchangeOperationResource;
use App\Models\ForeignExchangeOperation;
use Illuminate\Support\Facades\DB;

class ForeignExchangeService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    public function purchase(Array $dataRequest, string $detail): ForeignExchangeOperationResource
    {
        try {
            $cashRegisterOpendBOB = $this->cashRegisterService->getOpened(Currency::BOB);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpendBOB->id,
                'purchase_date' => date('Y-m-d H:i:s'),
                'type' => ExchangeTypeEnum::PURCHASE->value,
            ];
            $foreignExchange = ForeignExchangeOperation::create($dataRequest);

            $this->cashRegisterService->withdrawOnActive(
                Currency::BOB,
                $dataRequest['amount_bob'],
                CashMovementTypeEnum::FOREING_EXCHANGE,
                $foreignExchange->id,
                $detail
            );

            $this->cashRegisterService->depositOnActive(
                Currency::USD, 
                $dataRequest['amount_usd'], 
                CashMovementTypeEnum::FOREING_EXCHANGE,
                $foreignExchange->id,
                $detail
            );

            DB::commit();
            return new ForeignExchangeOperationResource($foreignExchange);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    public function sell(Array $dataRequest, string $detail): ForeignExchangeOperationResource
    {
        try {
            $cashRegisterOpendBOB = $this->cashRegisterService->getOpened(Currency::USD);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpendBOB->id,
                'purchase_date' => date('Y-m-d H:i:s'),
                'type' => ExchangeTypeEnum::SELL->value,
            ];
            $foreignExchange = ForeignExchangeOperation::create($dataRequest);

            $this->cashRegisterService->withdrawOnActive(
                Currency::USD, 
                $dataRequest['amount_usd'], 
                CashMovementTypeEnum::FOREING_EXCHANGE,
                $foreignExchange->id,
                $detail
            );
            $this->cashRegisterService->depositOnActive(
                Currency::BOB, 
                $dataRequest['amount_bob'], 
                CashMovementTypeEnum::FOREING_EXCHANGE,
                $foreignExchange->id,
                $detail
            );

            DB::commit();
            return new ForeignExchangeOperationResource($foreignExchange);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
