<?php
namespace App\Services;

use App\Enums\CashMovementFlowEnum;
use App\Enums\CashMovementTypeEnum;
use App\Enums\Currency;
use App\Enums\LoanInstallmentStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Http\Resources\LoanResource;
use App\Http\Resources\TransactionResource;
use App\Models\CashMovement;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class LoanService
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
    public function payment(Array $dataRequest, string $detail): TransactionResource
    {
        try {
            $loanInstallment = LoanInstallment::findOrFail($dataRequest['loan_installment_id']);
            $dataRequest['currency'] = $loanInstallment->loan->currency;
            
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);
            DB::beginTransaction();
            $loanInstallment->status = LoanInstallmentStatusEnum::PAID;
            // if ($loanInstallment->type_payment == "total") {
            //     $loanInstallment->balance = 0;
            // } else {
            //     $loanInstallment->balance = floatval($loanInstallment->balance) - floatval($dataRequest['amount_paid']);
            // }
            $loanInstallment->save();

            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend->id,
                'account_id' => $loanInstallment->loan->account_id,
                'type' => TransactionTypeEnum::PAYMENT_LOAN->value,
                'reference_number' => '',
                'exchange_rate' => $loanInstallment->currency == Currency::USD ? Currency::RATE_EXCHANGE_BOB_USD : 0,
                'description' => '',
                'flow' => CashMovementFlowEnum::IN->value,
                'date_transaction' => date('Y-m-d H:i:s'),
                'confirmed' => true,
                'amount' => $dataRequest['amount_paid']
            ];
            
            $transaction = Transaction::create($dataRequest);

            $cashMovement = $this->cashRegisterService->depositOnActive(
                $dataRequest['currency'] , 
                $dataRequest['amount_paid'],
                CashMovementTypeEnum::LOAN_INSTALLEMENT,
                $loanInstallment->id,
                $detail
            );

            $transaction->secuencial = $cashMovement->secuencial_number;
            $transaction->save();

            DB::commit();
            return new TransactionResource(
                $transaction->load(['loanInstallment'])
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function getLoanByNumber($number, $status = LoanInstallmentStatusEnum::PENDING)
    {
        return new LoanResource(Loan::select('loans.*')
            ->join('loan_installments', 'loans.id', '=', 'loan_installments.loan_id')
            ->where('loans.loan_number', $number)
            ->where('loan_installments.status', $status)
            ->first());
    }

}
