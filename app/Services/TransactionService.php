<?php
namespace App\Services;

use App\Enums\CashMovementFlowEnum;
use App\Enums\CashMovementTypeEnum;
use App\Enums\CashRegisterStatusEnum;
use App\Enums\Currency;
use App\Enums\TransactionTypeEnum;
use App\Helpers\UtilHelper;
use App\Http\Resources\TransactionResource;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Services\Helpers\FileUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(private FileUploadService $fileUploadService,
        private CashRegisterService $cashRegisterService) {}

    

    public function deposit(Array $dataRequest, string $detail = "Transacciones"): TransactionResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            DB::beginTransaction();


            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend->id,
                'type' => TransactionTypeEnum::DEPOSIT->value,
                'reference_number' => '',
                'exchange_rate' => $dataRequest['currency'] == Currency::USD ? Currency::RATE_EXCHANGE_BOB_USD : 0,
                'description' => '',
                'flow' => CashMovementFlowEnum::IN->value,
                'date_transaction' => date('Y-m-d H:i:s'),
                'confirmed' => true,
            ];
            $transaction = Transaction::create($dataRequest);

            $cashMovement = $this->cashRegisterService->depositOnActive(
                $cashRegisterOpend->currency, 
                $dataRequest['amount'], 
                CashMovementTypeEnum::TRANSACTION,
                $transaction->id,
                $detail
            );

            $transaction->secuencial = $cashMovement->secuencial_number;
            $transaction->save();

            DB::commit();
            return new TransactionResource($transaction);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    public function depositPlazoFijo(Array $dataRequest): TransactionResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            // if ($dataRequest['currency'] == Currency::USD && $cashRegisterOpend->currency == Currency::BOB) {
            //     $dataRequest['amount'] = $dataRequest['amount'] * Currency::RATE_EXCHANGE_BOB_USD;
            // }
            
            // if ($dataRequest['currency'] == Currency::BOB && $cashRegisterOpend->currency == Currency::USD) {
            //     $dataRequest['amount'] = $dataRequest['amount'] / Currency::RATE_EXCHANGE_BOB_USD;
            // }

            DB::beginTransaction();


            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend->id,
                'type' => TransactionTypeEnum::DEPOSIT->value,
                'reference_number' => '',
                'exchange_rate' => $dataRequest['currency'] == Currency::USD ? Currency::RATE_EXCHANGE_BOB_USD : 0,
                'description' => '',
                'flow' => CashMovementFlowEnum::IN->value,
                'date_transaction' => date('Y-m-d H:i:s'),
                'confirmed' => true,
            ];
            $transaction = Transaction::create($dataRequest);

            $cashMovement = $this->cashRegisterService->depositOnActive(
                $cashRegisterOpend->currency,
                $dataRequest['amount'],
                CashMovementTypeEnum::TRANSACTION,
                $transaction->id,
                'Transacciones de Plazo Fijo'
            );

            $transaction->secuencial = $cashMovement->secuencial_number;
            $transaction->save();

            DB::commit();
            return new TransactionResource($transaction);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    
    /**
     * Retirar monto de una caja.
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
     * @return TransactionResource
     */
    public function withdraw(Array $dataRequest, string $detail = "Transacciones", bool $confirmed = false): TransactionResource
    {
        try {
            $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);

            DB::beginTransaction();

            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend->id,
                'type' => TransactionTypeEnum::WITHDRAWAL->value,
                'reference_number' => '',
                'exchange_rate' => $dataRequest['currency'] == Currency::USD ? Currency::RATE_EXCHANGE_BOB_USD : 0,
                'description' => '',
                'flow' => CashMovementFlowEnum::OUT->value,
                'date_transaction' => date('Y-m-d H:i:s'),
                'confirmed' => $confirmed
            ];

            $transaction = Transaction::create($dataRequest);

            if ($confirmed) {
                $cashMovement = $this->cashRegisterService->withdrawOnActive(
                    $dataRequest['currency'], 
                    $dataRequest['amount'],
                    CashMovementTypeEnum::LOAN_INSTALLEMENT,
                    $transaction->id,
                    $detail
                );
                $transaction->secuencial = $cashMovement->secuencial_number;
                $transaction->save();
            }


            DB::commit();
            return new TransactionResource($transaction);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function confirmTransaction(int $id, $detail): TransactionResource
    {
        try {
            DB::beginTransaction();
            $transaction = Transaction::findOrFail($id);

            $transaction->confirmed = true;
            $transaction->save();

            $cashRegisterOpend = $this->cashRegisterService->getOpened($transaction->currency);

            $this->cashRegisterService->withdrawOnActive(
                $cashRegisterOpend->currency, 
                $transaction->amount, 
                CashMovementTypeEnum::TRANSACTION,
                $transaction->id,
                $detail
            );

            DB::commit();
            return new TransactionResource($transaction);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function anulateTransaction(int $id)
    {
        try {
            DB::beginTransaction();
            $transaction = Transaction::findOrFail($id);
            $typeFlow = $transaction->flow;

            $transaction->confirmed = true;
            $transaction->save();

            $cashRegisterOpend = CashRegister::findOrFail($transaction->cash_register_id);
            $transaction->delete();

            if ($typeFlow == CashMovementFlowEnum::IN->value) {
                $this->cashRegisterService->withdrawOnActive(
                    $cashRegisterOpend->currency, 
                    $transaction->amount, 
                    CashMovementTypeEnum::TRANSACTION,
                    $transaction->id,
                    'Anular transaccion'
                );
            } else {
                $this->cashRegisterService->depositOnActive(
                    $cashRegisterOpend->currency, 
                    $transaction->amount, 
                    CashMovementTypeEnum::TRANSACTION,
                    $transaction->id,
                    'Anulacion de transaccion');
            }

            DB::commit();
            return new TransactionResource($transaction);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
