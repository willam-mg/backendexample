<?php
namespace App\Services;

use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountService
{
    public function __construct() {}

    public function list(string | null $accountNumber = null, string | null $type = null, int $perPage = 10): AnonymousResourceCollection
    {
        $dataResult = Account::when($accountNumber, function ($query) use ($accountNumber) { 
                $query->where('account_number', $accountNumber);
            })
            ->when($type, function ($query) use ($type) { 
                $query->where('type', $type);
            })
            ->paginate($perPage);
        
        return AccountResource::collection($dataResult);
    }

    public function find(int | string $id): ?AccountResource
    {
        return new AccountResource(Account::findOrFail($id));
    }
}
