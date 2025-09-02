<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CreditCard;
use App\Models\CreditCardPayment;
use App\Services\Helpers\FileUploadService;
use Illuminate\Database\Seeder;

class CreditCardSeeder extends Seeder
{
    public function __construct(private FileUploadService $fileUploadService) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // // Creamos 10 tarjetas de crédito
        // CreditCard::factory()
        //     ->count(10)
        //     ->create();
        //     // ->each(function ($creditCard) {
        //     //     // Por cada tarjeta, creamos entre 1 y 5 pagos
        //     //     CreditCardPayment::factory()
        //     //         ->count(rand(1, 5))
        //     //         ->create([
        //     //             'credit_card_id' => $creditCard->id
        //     //         ]);
        //     // });

        $holdersJson = $this->fileUploadService->readJson('data_seeder/holders.json');
        $cardCreditJson = $this->fileUploadService->readJson('data_seeder/credit_card.json');
        foreach ($cardCreditJson as $key => $itemCardCredit) {
            $accountFound = Account::find($itemCardCredit['id']);
            CreditCard::create([
                'account_id' => $accountFound->id,
                'holder_name' => $holdersJson[$key]['name'],
                'credit_limit' => fake()->randomFloat(2, 1000, 10000),
                'balance' => fake()->randomFloat(2, 0, 5000),
                'minimum_amount' => fake()->randomFloat(2, 1, 5),
                'total_amount' => fake()->randomFloat(2, 1, 5),
                'interest_rate' => fake()->randomFloat(2, 1, 5),
                'status' => fake()->randomElement(['active', 'blocked', 'closed']),
                'number' => $itemCardCredit['credit_card_amount_bs'],
                'credit_card_amount' => floatval($itemCardCredit['credit_card_amount']),
                'capital_amortization' => floatval($itemCardCredit['capital_amortization']),
                'monthly_interest' => floatval($itemCardCredit['monthly_interest']),
                'insurance_fee' => floatval($itemCardCredit['insurance_fee']),
                'maintenance_fee' => floatval($itemCardCredit['maintenance_fee']),
                'min_payment_with_capital' => floatval($itemCardCredit['min_payment_with_capital']),
                'total_min_payment' =>floatval( $itemCardCredit['total_min_payment']),
                'full_payment_with_capital' => floatval($itemCardCredit['full_payment_with_capital']),
                'total_full_payment' => floatval($itemCardCredit['total_full_payment']),
            ]);
        }
    }
}
