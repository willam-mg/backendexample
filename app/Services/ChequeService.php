<?php
namespace App\Services;

use App\Enums\CashMovementTypeEnum;
use App\Enums\ChequeStatusEnum;
use App\Enums\Currency;
use App\Http\Resources\ChequeResource;
use App\Http\Resources\TransactionResource;
use App\Models\Account;
use App\Models\Cheque;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChequeService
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
    public function cashed(
        string $accountId,
        string $chequeNumber,
        string $currency,
        float $amount): ChequeResource
    {
        try {
            DB::beginTransaction();

            $account = Account::findOrFail($accountId);
            
            $cheque = Cheque::create([
                'account_id' => $account->id,
                'cheque_number' => $chequeNumber,
                'amount' => $amount,
                'currency' => $currency,
                'status' => ChequeStatusEnum::CASHED, // cobrado
                'certified_at' => Carbon::now(),
                'cashed_at' => Carbon::now(),
            ]); 

            DB::commit();
            return new ChequeResource($cheque);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    public function emited(
        string $accountId,
        string $accountDestinationId,
        string $chequeNumber,
        string $currency,
        float $amount,
        string $payer_name,
        string $payer_document): ChequeResource
    {
        try {
            DB::beginTransaction();

            $account = Account::findOrFail($accountId);
            $accountDestination = Account::findOrFail($accountDestinationId);
            
            $cheque = Cheque::create([
                'account_id' => $account->id,
                'account_destination_id' => $accountDestination->id,
                'cheque_number' => $chequeNumber,
                'amount' => $amount,
                'currency' => $currency,
                'status' => ChequeStatusEnum::EMITED, // cobrado
                'certified_at' => Carbon::now(),
                'cashed_at' => Carbon::now(),
                'payer_name' => $payer_name,
                'payer_type_document' => 'ci',
                'payer_document' => $payer_document
            ]);

            DB::commit();
            return new ChequeResource($cheque);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function certificate(
        string $accountId,
        string $chequeNumber,
        string $currency,
        float $amount): ChequeResource
    {
        try {
            if ($currency == Currency::USD) {
                $amount = $amount * Currency::RATE_EXCHANGE_BOB_USD;
            }
            
            if ($currency == Currency::BOB) {
                $amount = $amount / Currency::RATE_EXCHANGE_BOB_USD;
            }

            DB::beginTransaction();

            $account = Account::findOrFail($accountId);
            
            $cheque = Cheque::create([
                'account_id' => $account->id,
                'cheque_number' => $chequeNumber,
                'amount' => $amount,
                'currency' => $currency,
                'status' => ChequeStatusEnum::CERTIFICATED, // cobrado
                'certified_at' => Carbon::now(),
                'cashed_at' => Carbon::now(),
            ]);

            DB::commit();
            return new ChequeResource($cheque);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function confirmPayment(int $id, string $detail): ChequeResource
    {
        try {
            DB::beginTransaction();
            $cheque = Cheque::findOrFail($id);

            $cheque->confirmed = true;
            $cheque->save();

            $this->cashRegisterService->withdrawOnActive(
                $cheque->currency, 
                $cheque->amount,
                CashMovementTypeEnum::CHEQUE,
                $cheque->id,
                $detail
            );

            DB::commit();
            return new ChequeResource($cheque);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    public function confirm(int $id): ChequeResource
    {
        try {
            DB::beginTransaction();
            $cheque = Cheque::findOrFail($id);

            $cheque->confirmed = true;
            $cheque->save();

            // $this->cashRegisterService->withdrawOnActive(
            //     $cheque->currency, 
            //     $cheque->amount,
            //     CashMovementTypeEnum::CHEQUE,
            //     $cheque->id,
            //     'Cheque cobrado retiro'
            // );

            // $this->cashRegisterService->depositOnActive(
            //     $cheque->currency, 
            //     $cheque->amount,
            //     CashMovementTypeEnum::CHEQUE,
            //     $cheque->id,
            //     'Cheque cobrado deposito'
            // );

            DB::commit();
            return new ChequeResource($cheque);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
