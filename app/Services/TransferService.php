<?php
namespace App\Services;

use App\Enums\Currency;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\TransferResource;
use App\Models\Account;
use App\Models\Transfer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(private CashRegisterService $cashRegisterService,
        private TransactionService $transactionService
        ) {}

    /**
     * Transferir monto de una caja a otra.
     *
     * @param string $accountNumberOrigin N mero de cuenta origen.
     * @param string $accountNumberDestination N mero de cuenta destino.
     * @param string $currency Moneda del monto a transferir.
     * @param float $amount Monto a transferir.
     *
     * @return TransactionResource
     *
     * @throws ValidationException
     */
    public function createTransfer(
        string $accountIdOrigin, 
        string $accountHolderIdOrigin, 
        string $accountIdDestination, 
        string $accountHolderIdDestination, 
        string $currency, 
        float $amount,
        string $detail): TransferResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpened($currency);

            DB::beginTransaction();

            $accountOrigin = Account::findOrFail($accountIdOrigin);
            $transactionOrigin = $this->transactionService->withdraw([
                'account_id' => $accountOrigin->id,
                'account_number' => $accountOrigin->account_number,
                'account_holder_id' => $accountHolderIdOrigin,
                'amount' => $amount,
                'currency' => $currency,
            ], $detail, true);

            $accountDestination = Account::findOrFail($accountIdDestination);
            $transactionDestination = $this->transactionService->deposit([
                'account_id' => $accountDestination->id,
                'account_number' => $accountDestination->account_number,
                'account_holder_id' => $accountHolderIdDestination,
                'amount' => $amount,
                'currency' => $currency,
            ], $detail);

            $transfer = Transfer::create([
                'transaction_origin_id' => $transactionOrigin->id,
                'transaction_destination_id' => $transactionDestination->id,
                'currency' => $currency,
                'amount' => $amount,
                'date_transfer' => Carbon::now(),
            ]);

            DB::commit();
            return new TransferResource($transfer);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
