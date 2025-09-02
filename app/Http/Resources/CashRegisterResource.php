<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashRegisterResource extends JsonResource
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
            'balance' => $this->balance(),
            'user' => UserResource::make($this->user),
            'cashCounts' => CashCountResource::collection($this->cashCounts),
        ];
    }
}
