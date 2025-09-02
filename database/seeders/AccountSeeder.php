<?php

namespace Database\Seeders;

use App\Enums\AccountManagementEnum;
use App\Enums\AccountTypeEnum;
use App\Enums\Currency;
use App\Models\Account;
use App\Models\AccountHolder;
use App\Models\AccountHolderSignature;
use App\Services\Helpers\FileUploadService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class AccountSeeder extends Seeder
{
    public function __construct(private FileUploadService $fileUploadService) {}
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $holdersJson = $this->fileUploadService->readJson('data_seeder/holders.json');

        // saving accoutns BOB
        $this->createAccountWithHolder(
            $this->fileUploadService->readJson('data_seeder/account_savings_bob.json'), 
            $holdersJson, 
            Currency::BOB,
            AccountTypeEnum::SAVINGS->value
        );
        // saving accoutns USD
        $this->createAccountWithHolder(
            $this->fileUploadService->readJson('data_seeder/account_savings_usd.json'), 
            $holdersJson, 
            Currency::USD,
            AccountTypeEnum::SAVINGS->value
        );
        // current account BOB
        $this->createAccountWithHolder(
            $this->fileUploadService->readJson('data_seeder/account_current_bob.json'), 
            $holdersJson, 
            Currency::BOB,
            AccountTypeEnum::CURRENCY->value
        );
        // current account USD
        $this->createAccountWithHolder(
            $this->fileUploadService->readJson('data_seeder/account_current_usd.json'), 
            $holdersJson, 
            Currency::USD,
            AccountTypeEnum::CURRENCY->value
        );
        // plazo fijo account
        $accountPlazoFijoJson = $this->fileUploadService->readJson('data_seeder/loan.json');
        $this->createAccountWithHolder(
            $this->fileUploadService->readJson('data_seeder/account_plazo_fijo.json'), 
            $holdersJson, 
            Currency::BOB,
            AccountTypeEnum::PLAZO_FIJO->value,
            $accountPlazoFijoJson
        );

        // creacion de cuentas conjuntas
        $this->createAccountCounjunto( $this->fileUploadService->readJson('data_seeder/counjunto_accounts.json'));
    }

    private function getNameFile($id)
    {
        $sourceDir = resource_path('images/signatures');
        $fileName = $id . '.png';
        $filePath = $sourceDir . '/' . $fileName;
    
        // Verificar si el archivo existe
        if (!File::exists($filePath)) {
            throw new \Exception("La imagen con el nombre {$fileName} no existe en {$sourceDir}");
        }
    
        // Obtener instancia de archivo
        $file = new \Illuminate\Http\File($filePath);
    
        // Crear nombre nuevo único
        $newName = Str::random(10) . '_' . $fileName;
        $targetPath = 'uploads/' . $newName;
    
        // Mover el archivo si no existe aún
        if (!Storage::disk('public')->exists($targetPath)) {
            Storage::disk('public')->putFileAs('uploads', $file, $newName);
        }
    
        return $newName;
    }

    private function createAccountWithHolder($accountJson, $holdersJson, $currency, $type, $accountPlazoFijoJson = null): void
    {
        foreach ($accountJson as $key => $itemAccount) {
            $dataToCreateAccount = [
                'management' => AccountManagementEnum::INDIVIDUAL->value,
                'account_number' => $itemAccount['account_number'],
                'balance' => floatval($itemAccount['balance']),
                'client_name' => $holdersJson[$key]['name'],
                'type' => $type,
                'currency' => $currency,
                
            ];

            if ($accountPlazoFijoJson != null) {
                $dataToCreateAccount = [
                    ...$dataToCreateAccount,
                    'type_payment_plazo_fijo' => null,
                    'interest_rate' => floatval($accountPlazoFijoJson[$key]['interest_rate']),
                    'term_months' => floatval($accountPlazoFijoJson[$key]['term_months']),
                    'total_interest' => floatval($accountPlazoFijoJson[$key]['total_interes']),
                    'monthly_interest' => floatval($accountPlazoFijoJson[$key]['month_interes']),
                    'final_amount' => floatval($accountPlazoFijoJson[$key]['final_amount']),
                    'final_amount_with_monthly_interest' => floatval($accountPlazoFijoJson[$key]['final_amount_with_interes']),
                ];
            }

            $accountCreated = Account::create($dataToCreateAccount);

            $accountHolder = AccountHolder::create([
                'account_id' => $accountCreated->id,
                'name' => $holdersJson[$key]['name'],
                'ci' => $holdersJson[$key]['ci'],
                'ci_extencion' => $holdersJson[$key]['ci_extencion'],
            ]);

            AccountHolderSignature::create([
                'account_holder_id' => $accountHolder->id,
                'name' => $holdersJson[$key]['name'],
                'signature_src' => $this->getNameFile($key+1),
            ]);
        }
    }

    private function createAccountCounjunto($accountJson): void
    {
        foreach ($accountJson as $itemAccount) {
            $accountCreatedSavingsBOB = Account::create([
                'management' => $itemAccount['Manejo'],
                'account_number' => $itemAccount['Cuenta Ahorro (Bs)'],
                'balance' => floatval($itemAccount['Saldo Bs.']),
                'client_name' => $itemAccount['holders'][0]['name'],
                'type' => AccountTypeEnum::SAVINGS->value,
                'currency' => Currency::BOB,
            ]);
            $this->createHolder($accountCreatedSavingsBOB, $itemAccount['holders']);

            $accountCreatedSavingsUSD = Account::create([
                'management' => $itemAccount['Manejo'],
                'account_number' => $itemAccount['Cuenta Ahorro (USD)'],
                'balance' => floatval($itemAccount['Saldo $us.']),
                'client_name' => $itemAccount['holders'][0]['name'],
                'type' => AccountTypeEnum::SAVINGS->value,
                'currency' => Currency::USD,
            ]);
            $this->createHolder($accountCreatedSavingsUSD, $itemAccount['holders']);

            $accountCreatedCurrentBOB = Account::create([
                'management' => $itemAccount['Manejo'],
                'account_number' => $itemAccount['Cuenta Corriente (Bs)'],
                'balance' => floatval($itemAccount['Saldo Bs.']),
                'client_name' => $itemAccount['holders'][0]['name'],
                'type' => AccountTypeEnum::CURRENCY->value,
                'currency' => Currency::BOB,
            ]);
            $this->createHolder($accountCreatedCurrentBOB, $itemAccount['holders']);

            $accountCreatedCurrencyUSD = Account::create([
                'management' => $itemAccount['Manejo'],
                'account_number' => $itemAccount['Cuenta Corriente (USD)'],
                'balance' => floatval($itemAccount['Saldo $us.']),
                'client_name' => $itemAccount['holders'][0]['name'],
                'type' => AccountTypeEnum::CURRENCY->value,
                'currency' => Currency::USD,
            ]);            
            $this->createHolder($accountCreatedCurrencyUSD, $itemAccount['holders']);
        }
    }

    private function createHolder($accountCreated, $holdersJson)
    {
        try {
            foreach ($holdersJson as $key => $itemHolder) {
                $accountHolder = AccountHolder::create([
                    'account_id' => $accountCreated->id,
                    'name' =>  $itemHolder['name'],
                    'ci' => $itemHolder['identificacion'],
                    'ci_extencion' => $itemHolder['ci_extencion'],
                ]);
    
                foreach ($itemHolder['FIRMAS'] as $key1 => $itemFirma) {
                    AccountHolderSignature::create([
                        'account_holder_id' => $accountHolder->id,
                        'name' => $itemHolder['nombre_firmas'][$key1],
                        'signature_src' => $this->getNameFile($itemFirma),
                    ]);
                }
            }
            
        } catch (\Throwable $th) {
            throw new \Exception("Error en createHolder: " . $th->getMessage(), 0, $th);
        }
    }
}
