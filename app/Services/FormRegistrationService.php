<?php
namespace App\Services;

use App\Http\Resources\Pcc01FormResource;
use App\Models\Pcc01Form;
use App\Models\Transaction;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Support\Facades\DB;

class FormRegistrationService
{
    public function __construct(private CashRegisterService $cashRegisterService) {}

    public function registerFormPc001(Array $dataRequest): Pcc01FormResource
    {
        try {
            $cashRegisterOpend = null;
            if (!empty($request['currency'])) {
                $cashRegisterOpend = $this->cashRegisterService->getOpendFromRequest($dataRequest);
            }

            DB::beginTransaction();
            $dataRequest = [
                ...$dataRequest,
                'cash_register_id' => $cashRegisterOpend? $cashRegisterOpend->id: null,
                'submitted_by' => auth()->guard()->user()->id,
            ];
            $pcc01Form = Pcc01Form::create($dataRequest);
            
            DB::commit();

            return new Pcc01FormResource($pcc01Form);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
