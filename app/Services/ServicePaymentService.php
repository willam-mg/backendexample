<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Enums\Currency;
use App\Enums\MoneyTransferStatusEnum;
use App\Enums\MoneyTransferTypeEnum;
use App\Http\Resources\MoneyTransferResource;
use App\Http\Resources\ServicePaymentResource;
use App\Models\MoneyTransfer;
use App\Models\ServicePayment;
use Illuminate\Support\Facades\DB;

class ServicePaymentService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    public function payment(Array $dataRequest, string $detail): ServicePaymentResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'client_name' => $dataRequest['payer_name'] ?? '',
                'reference_number' => $dataRequest['payer_document'] ?? '',
                'cash_register_id' => $cashRegisterOpend->id,
            ];
            $moneyTransfer = ServicePayment::create($dataRequest);

            $this->cashRegisterService->depositOnActive(
                $dataRequest['currency'] , 
                $moneyTransfer->amount, 
                CashMovementTypeEnum::SERVICE_PAYMENT,
                $moneyTransfer->id,
                $detail
            );

            DB::commit();
            return new ServicePaymentResource($moneyTransfer);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
