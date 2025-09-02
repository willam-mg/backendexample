<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Enums\Currency;
use App\Enums\ExchangeTypeEnum;
use App\Enums\MoneyTransferStatusEnum;
use App\Enums\MoneyTransferTypeEnum;
use App\Http\Resources\MoneyTransferResource;
use App\Models\MoneyTransfer;
use Illuminate\Support\Facades\DB;

class MoneyTransferService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    public function sending(Array $dataRequest, string $detail): MoneyTransferResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'type' => MoneyTransferTypeEnum::SENDING->value,
                'cash_register_id' => $cashRegisterOpend->id,
                'status' => MoneyTransferStatusEnum::PENDING->value,
            ];
            $moneyTransfer = MoneyTransfer::create($dataRequest);

            $this->cashRegisterService->depositOnActive(
                $cashRegisterOpend->currency, 
                $moneyTransfer->amount + $moneyTransfer->comision, 
                CashMovementTypeEnum::TRANSFER,
                $moneyTransfer->id,
                $detail
            );

            DB::commit();
            return new MoneyTransferResource($moneyTransfer);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function payment(Array $dataRequest, string $detail): MoneyTransferResource
    {
        try {
            $moneyTransfer = MoneyTransfer::where('reference_code', $dataRequest['reference_code'])->firstOrFail();
            $cashRegisterOpend = $this->cashRegisterService->getOpened($moneyTransfer->currency);
            
            DB::beginTransaction();

            $moneyTransfer->status = MoneyTransferStatusEnum::PAID->value;
            $moneyTransfer->save();

            $dataRequest = [
                ...$dataRequest,
                'currency' => $moneyTransfer->currency,
                'sender_name' => $moneyTransfer->sender_name,
                'sender_document' => $moneyTransfer->sender_document,
                'receiver_name' => $moneyTransfer->receiver_name,
                'receiver_document' => $moneyTransfer->receiver_document,
                'pickup_city' => $moneyTransfer->pickup_city,
                'pickup_province' => $moneyTransfer->pickup_province,
                'reference_code' => $moneyTransfer->reference_code,
                'amount' => $moneyTransfer->amount,
                'type' => MoneyTransferTypeEnum::PAYMENT->value,
                'cash_register_id' => $cashRegisterOpend->id,
                'status' => MoneyTransferStatusEnum::PAID->value,
            ];
            $moneyTransfer = MoneyTransfer::create($dataRequest);

            $this->cashRegisterService->withdrawOnActive(
                $dataRequest['currency'], 
                $moneyTransfer->amount, 
                CashMovementTypeEnum::TRANSFER,
                $moneyTransfer->id,
                $detail
            );

            DB::commit();
            return new MoneyTransferResource($moneyTransfer);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function getMoneyTransfer($referenceCode)
    {
        return new MoneyTransferResource(MoneyTransfer::where('reference_code', $referenceCode)->firstOrFail());
    }

}
