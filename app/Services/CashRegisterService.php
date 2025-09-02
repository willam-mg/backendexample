<?php
namespace App\Services;

use App\Enums\CashMovementFlowEnum;
use App\Enums\CashMovementTypeEnum;
use App\Enums\CashRegisterStatusEnum;
use App\Enums\Currency;
use App\Http\Resources\CashCountResource;
use App\Http\Resources\CashDifferenceResource;
use App\Http\Resources\CashMovementResource;
use App\Http\Resources\CashRegisterResource;
use App\Models\CashCount;
use App\Models\CashDifference;
use App\Models\Cashier;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\User;
use Exception;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class CashRegisterService
{
    public function __construct(private CashMovementService $cashMovementService) {}

    public function list(int $perPage = 10): AnonymousResourceCollection
    {
        $dataResult = CashRegister::paginate($perPage);
        return CashRegisterResource::collection($dataResult);
    }
    
    public function myCashRegisters(int $cashierId, int $perPage = 10): AnonymousResourceCollection
    {
        $cashier = Cashier::findOrFail($cashierId);
        $dataResult = CashRegister::where('user_id', $cashier->user_id)->paginate($perPage);
        return CashRegisterResource::collection($dataResult);
    }

    public function find(int | string $id): ?CashRegisterResource
    {
        return new CashRegisterResource(CashRegister::findOrFail($id));
    }

    public function create(Array $data): CashRegisterResource
    {
        try {
            DB::beginTransaction();

            $data['user_id'] = auth()->guard()->user()->id;
            
            $cashRegister = CashRegister::create($data);

            DB::commit();
            return new CashRegisterResource($cashRegister);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function update(int | string $id, Array $data): CashRegisterResource
    {
        try {
            $cashRegister = CashRegister::findOrFail($id);

            DB::beginTransaction();
            $cashRegister->update($data);
            DB::commit();
            return new CashRegisterResource($cashRegister);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function delete(int | string $id): void
    {
        try {
            $cashRegister = CashRegister::findOrFail($id);
            DB::beginTransaction();
            $cashRegister->delete();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function restore(int | string $id): void
    {
        try {
            $cashRegister = CashRegister::withTrashed()->findOrfail($id);        
            DB::beginTransaction();
            $cashRegister->restore();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function openCashRegister($amount, $currency)
    {
        try {
            $dataCashRegister = [
                'opening_amount' =>$amount,
                'currency' =>$currency,
                'closing_amount' => 0,
                'status' => 'abierta',
                'opened_at' => date('Y-m-d H:i:s'),
                'closed_at' => null,
                'observations' => ''
            ];
    
            $isOpened = CashRegister::where('status', CashRegisterStatusEnum::OPENED)
                ->where('user_id', auth()->guard()->user()->id)
                ->where('currency', $currency)
                ->exists();
    
            if ($isOpened) {
                throw ValidationException::withMessages([
                    'message' => ['Ya hay una caja abierta']
                ]);
            }
    
            $cashRegister = $this->create($dataCashRegister);

            $this->depositOnActive(
                $currency, 
                $amount,
                CashMovementTypeEnum::OPENING,
                null,
                'Apertura de caja '.$currency
            );
            
            return $cashRegister;
        } catch (ValidationException $th) {
            throw $th;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    public function closeCashRegister($idCashRegister, $amount, $observations)
    {
        try {
            $cashRegister = CashRegister::findOrFail($idCashRegister);
            if ($cashRegister->declared == false) {
                throw ValidationException::withMessages([
                    'message' => ['La caja no esta declarada']
                ]);
            }
            
            $dataCashRegister = [
                'closing_amount' => $amount,
                'status' => CashRegisterStatusEnum::CLOSED->value,
                'closed_at' => date('Y-m-d H:i:s'),
                'observations' => $observations
            ];
    
            $isClosed = CashRegister::where('id', $idCashRegister)
                ->where('status', CashRegisterStatusEnum::CLOSED)
                ->exists();
    
            if ($isClosed) {
                return false;
            }
    
            $this->update($idCashRegister, $dataCashRegister);
            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    public function addAmountCashRegister($idCashRegister, $amount)
    {
        try {
            $cashRegister = CashRegister::findOrFail($idCashRegister);

            $dataCashMovement = [
                'cash_register_id' => $cashRegister->id,
                'type' => CashMovementTypeEnum::INCREMENTO->value,
                'amount' => $amount,
                'description' => 'Por incremento de caja',
                'related_account_id' => null,
                'currency' => $cashRegister->currency,
                'flow' => CashMovementFlowEnum::IN->value
            ];
    
            $cashMovement = $this->cashMovementService->create($dataCashMovement);
            return $cashMovement;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    public function withdrawAmountCashRegister($idCashRegister, $amount)
    {
        try {
            $cashRegister = CashRegister::findOrFail($idCashRegister);

            $dataCashMovement = [
                'cash_register_id' => $cashRegister->id,
                'type' => CashMovementTypeEnum::DISMINUCION->value,
                'amount' => $amount,
                'description' => 'Por disminución de caja',
                'related_account_id' => null,
                'currency' => $cashRegister->currency,
                'flow' => CashMovementFlowEnum::OUT->value
            ];
    
            $cashMovement = $this->cashMovementService->create($dataCashMovement);
            return $cashMovement;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Get cash register opend from request validating currency.
     * validate currency in request
     * @param Array $request
     * @return CashRegister
     */
    public function getOpendFromRequest(array $request): ?CashRegisterResource
    {
        if (empty($request['currency'])) {
            throw ValidationException::withMessages([
                'currency' => ['La moneda es requerida.'],
            ]);
        }

        return $this->getOpened($request['currency']);
    }
    

    public function getOpened($currency = Currency::BOB)
    {
        try {
            $cashRegister = CashRegister::where('status', CashRegisterStatusEnum::OPENED)
                ->where('user_id', auth()->guard()->user()->id)
                ->when($currency, function ($query, $currency) {
                    return $query->where('currency', $currency);
                })
                ->first();

            if ($cashRegister == null) {
                throw ValidationException::withMessages([
                    'message' => ['No hay una caja abierta']
                ]);
            }
            
            return new CashRegisterResource($cashRegister);
        } catch (ValidationException $th) {
            throw $th;
        } catch (Throwable $th) {
            throw $th;
        }
    }

    /**
     * Withdraw on active cash register
     * @param Currency $currency
     * @param float $amount
     * @param string $typeMovement constant
     * @param int $typeMovementEntityId optional
     * @param string $description optional
     * @throws Throwable
     */
    public function withdrawOnActive(
        string $currency = Currency::BOB, 
        float $amount, 
        CashMovementTypeEnum $typeMovement, 
        int | null $typeMovementEntityId = null, 
        string | null $description = null
    ): CashMovementResource
    {
        try {
            $cashRegister = $this->getOpened($currency);

            if ($amount > $cashRegister->balance()) {
                throw ValidationException::withMessages([
                    'message' => ['El monto es mayor al disponible']
                ]);
            }
            // throw new \Exception(print_r($typeMovement));
            
            $dataCashMovement = [
                ...$this->cashMovementService->setTypeMovement(
                    $typeMovement, 
                    $typeMovementEntityId
                ),
                'cash_register_id' => $cashRegister->id,
                'amount' => $amount,
                'description' => $description,
                'related_account_id' => null,
                'currency' => $cashRegister->currency,
                'flow' => CashMovementFlowEnum::OUT->value,
                'secuencial_number' => CashMovement::generarSecuencial()
            ];
    
            return $this->cashMovementService->create($dataCashMovement);
        } catch (ValidationException $th) {
            throw $th;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    /**
     * Deposit on active cash register
     * @param Currency $currency
     * @param float $amount
     * @param string $typeMovement constant
     * @param int $typeMovementEntityId optional
     * @param string $description
     * @throws Throwable
     */
    public function depositOnActive(
        string $currency = Currency::BOB, 
        float $amount, 
        CashMovementTypeEnum $typeMovement, 
        int | null $typeMovementEntityId = null, 
        string | null $description = null
    ): CashMovementResource 
    {
        try {
            $cashRegister = $this->getOpened($currency);

            $dataCashMovement = [
                ...$this->cashMovementService->setTypeMovement(
                    $typeMovement, 
                    $typeMovementEntityId
                ),
                'cash_register_id' => $cashRegister->id,
                'type' => CashMovementTypeEnum::DEPOSITO->value,
                'amount' => $amount,
                'description' => $description,
                'related_account_id' => null,
                'currency' => $cashRegister->currency,
                'flow' => CashMovementFlowEnum::IN->value,
                'secuencial_number' => CashMovement::generarSecuencial()
            ];
    
            return $this->cashMovementService->create($dataCashMovement);
        } catch (ValidationException $th) {
            throw $th;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function declare($idCashRegister, $amount)
    {
        try {
            $cashRegister = CashRegister::findOrFail($idCashRegister);

            $cashRegister->declared = true;
            $cashRegister->closing_amount = $amount;
            $cashRegister->save();
    
            return $cashRegister;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function close($idCashRegister)
    {
        try {
            $cashRegister = CashRegister::findOrFail($idCashRegister);

            if($cashRegister->declared == false) {
                throw ValidationException::withMessages([
                    'message' => ['La caja no esta declarada']
                ]);
            }

            $cashRegister->status = CashRegisterStatusEnum::CLOSED->value;
            $cashRegister->save();
    
            return $cashRegister;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function registerDifference($cashRegisterId, $realAmount, $type, $reason): CashDifferenceResource
    {
        try {
            $cashRegister = CashRegister::findOrFail($cashRegisterId);
            $expectedAmount = 0;
            $cashDiference = CashDifference::create([
                'cash_register_id' => $cashRegister->id,
                'expected_amount' => $expectedAmount,
                'real_amount' => $realAmount,
                'difference' => $expectedAmount - $realAmount,
                'type' => $type,
                'reason' => $reason,
            ]);
    
            return new CashDifferenceResource($cashDiference);
        } catch (ValidationException $th) {
            throw $th;
        } catch (Throwable $th) {
            throw $th;
        }
    }
    
    public function cashCount($cashRegisterId, $dataCashCount): AnonymousResourceCollection
    {
        try {
            $cashRegister = CashRegister::findOrFail($cashRegisterId);

            $dataCashCountRecived = is_array($dataCashCount)? $dataCashCount: [];
            $idsCashCountCreated = [];
            foreach ($dataCashCountRecived as $key => $itemCashCount) {
                $cashCount = CashCount::create([
                    'cash_register_id' => $cashRegister->id,
                    'currency' => $itemCashCount['currency'],
                    'denomination' => $itemCashCount['denomination'],
                    'quantity' => $itemCashCount['quantity'],
                    'total' => $itemCashCount['total'],
                ]);
                array_push($idsCashCountCreated, $cashCount->id);
            }
            $cashCounts = CashCount::whereIn('id', $idsCashCountCreated)->get();

            return CashCountResource::collection($cashCounts);
        } catch (ValidationException $th) {
            throw $th;
        } catch (Throwable $th) {
            throw $th;
        }
    }
}
