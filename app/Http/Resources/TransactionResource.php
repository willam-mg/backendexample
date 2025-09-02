<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'cashRegister' => CashRegisterResource::make($this->cashRegister),
            'account' => AccountResource::make($this->account),
            'accountHolder' => AccountHolderResource::make($this->accountHolder),
            'loanInstallment' => $this->when(
                $this->loan_installment_id && $this->relationLoaded('loanInstallment'),
                fn () => LoanInstallmentResource::make($this->loanInstallment->load(['loan']))
            ),
        ];
    }
}
