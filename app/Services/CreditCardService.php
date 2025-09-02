<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Enums\WithdrawalStatusEnum;
use App\Http\Resources\CreditCardPaymentResource;
use App\Http\Resources\CreditCardResource;
use App\Http\Resources\CreditCardWithdrawalResource;
use App\Http\Resources\LoanResource;
use App\Models\Account;
use App\Models\CreditCard;
use App\Models\CreditCardPayment;
use App\Models\CreditCardWithdrawal;
use Illuminate\Support\Facades\DB;

class CreditCardService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    /**
     * Realizar un pago de un pr stamo.
     * 
     * @param Array $dataRequest
     * @example
     * data = [
     *      account_id
     *      account_number
     *      account_holder_id
     *      amount
     *      currency
     * ]
     * 
     * @return LoanResource
     */
    public function payment(Array $dataRequest, string $detail): CreditCardPaymentResource
    {
        try {
            $account = Account::findOrFail($dataRequest['account_id']);
            $dataRequest['currency'] = $account->currency;
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);
            
            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'payment_date' => date('Y-m-d H:i:s'),
                'cash_register_id' => $cashRegisterOpend->id,
            ];

            $creditCardPayment = CreditCardPayment::create($dataRequest);

            $this->cashRegisterService->depositOnActive(
                $dataRequest['currency'] , 
                $dataRequest['amount'], 
                CashMovementTypeEnum::CARD_CREDIT_PAYMENT,  
                $creditCardPayment->id,
                $detail
            );

            DB::commit();
            return new CreditCardPaymentResource($creditCardPayment);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    public function withdraw(Array $dataRequest): CreditCardWithdrawalResource
    {
        try {
            $account = Account::findOrFail($dataRequest['account_id']);
            $dataRequest['currency'] = $account->currency;

            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);
            
            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'withdrawal_date' => date('Y-m-d H:i:s'),
                'cash_register_id' => $cashRegisterOpend->id,
                'status' => WithdrawalStatusEnum::PENDING,
            ];
            
            $creditCardWithdrawal = CreditCardWithdrawal::create($dataRequest);

            DB::commit();
            return new CreditCardWithdrawalResource($creditCardWithdrawal);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function getLoanByNumber($number)
    {
        return new CreditCardResource(CreditCard::where('number', $number)->firstOrFail());
    }

    public function withdrawConfirm(int $id, string $detail): CreditCardWithdrawalResource
    {
        try {
            DB::beginTransaction();
            $creditCardWithdrawal = CreditCardWithdrawal::findOrFail($id);

            $creditCardWithdrawal->status = WithdrawalStatusEnum::APPROVED;
            $creditCardWithdrawal->save();

            $this->cashRegisterService->withdrawOnActive(
                $creditCardWithdrawal->currency, 
                $creditCardWithdrawal->amount, 
                CashMovementTypeEnum::CARD_CREDIT_WITHDRAWAL,  
                $creditCardWithdrawal->id,
                $detail
            );

            DB::commit();
            return new CreditCardWithdrawalResource($creditCardWithdrawal);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
