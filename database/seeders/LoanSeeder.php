<?php
namespace Database\Seeders;

use App\Enums\Currency;
use App\Enums\LoanInstallmentStatusEnum;
use App\Enums\LoanStatusEnum;
use App\Models\Account;
use Illuminate\Database\Seeder;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Services\Helpers\FileUploadService;

class LoanSeeder extends Seeder
{
    public function __construct(private FileUploadService $fileUploadService) {}

    public function run(): void
    {
        $loanJson = $this->fileUploadService->readJson('data_seeder/loan.json');
        $installmentJson = $this->fileUploadService->readJson('data_seeder/installments.json');
        foreach ($loanJson as $key => $itemLoan) {
            $accountFound = Account::find($itemLoan['id']);
            $loanCreated = Loan::create([
                'account_id' => $accountFound->id,
                'loan_number' => $installmentJson[$key]['operation_credit'],
                'amount' => floatval($installmentJson[$key]['balance']),
                'interest_rate' => floatval($itemLoan['interest_rate']),
                'term_months' => intval($itemLoan['term_months']),
                'total_interes' => floatval($itemLoan['total_interes']),
                'month_interes' => floatval($itemLoan['month_interes']),
                'final_amount' => floatval($itemLoan['final_amount']),
                'final_amount_with_interes' => floatval($itemLoan['final_amount_with_interes']),
                'monthly_payment' => floatval($itemLoan['final_amount']),
                'start_date' => now(),
                'end_date' => now()->addMonths($key),
                'currency' => Currency::BOB,
                'status' => LoanStatusEnum::ACTIVE,
            ]);
            for ($i = 1; $i <= $loanCreated->term_months; $i++) {
                $installmentJson = $this->fileUploadService->readJson('data_seeder/installments.json');

                LoanInstallment::create([
                    'loan_id' => $loanCreated->id,
                    'installment_number' => $key+1,
                    'amount_due' => $loanCreated->monthly_payment,
                    'amount_paid' => 0,
                    'due_date' => now()->addMonths($i),
                    'status' => LoanInstallmentStatusEnum::PENDING,
                    'capital' => floatval($installmentJson[$key]['total_installment']),
                    'operation_credit'     => floatval($installmentJson[$key]['operation_credit']), // FK al préstamo
                    'balance'              => floatval($installmentJson[$key]['balance']), // Saldo antes del pag)o
                    'monthly_term'         => floatval($installmentJson[$key]['monthly_term']),
                    'annual_rate'          => floatval($installmentJson[$key]['annual_rate']),
                    'fixed_installment'    => floatval($installmentJson[$key]['fixed_installment']),
                    'interest'             => floatval($installmentJson[$key]['interest']),
                    'capital_amortization' => floatval($installmentJson[$key]['capital_amortization']),
                    'insurance'            => floatval($installmentJson[$key]['insurance']),
                    'total_installment'    => floatval($installmentJson[$key]['total_installment']),
                    'remaining_balance'    => floatval($installmentJson[$key]['remaining_balance']),
                ]);
            }
        }
    }

    private function loanCreateFactory(): void
    {
        Loan::factory()
            ->count(10)
            ->create()
            ->each(function ($loan) {
                for ($i = 1; $i <= $loan->term_months; $i++) {
                    $balance = fake()->randomFloat(2, 5000, 50000); // Saldo inicial
                    $annualRate = fake()->randomFloat(2, 5, 20); // Tasa Anual
                    $monthlyTerm = fake()->numberBetween(6, 60); // Plazo mensual
            
                    // Cuota fija estimada (simplificada)
                    $fixedInstallment = $balance / $monthlyTerm;
            
                    // Simulación de desglose de la cuota
                    $interest = $fixedInstallment * $annualRate / 100 / 12; // interés mensual aproximado
                    $capitalAmortization = $fixedInstallment - $interest;
                    $insurance = fake()->randomFloat(2, 10, 50); // Seguro desgravamen
                    $totalInstallment = $fixedInstallment + $insurance;
                    $remainingBalance = $balance - $capitalAmortization;


                    LoanInstallment::create([
                        'loan_id' => $loan->id,
                        'installment_number' => $i,
                        'amount_due' => $loan->monthly_payment,
                        'amount_paid' => 0,
                        'due_date' => now()->addMonths($i),
                        'status' => 'pending',
                        'capital' => fake()->randomFloat(2, 10, 100),
                        'interest' => fake()->randomFloat(2, 5, 50),
                        'insurance' => fake()->randomFloat(2, 1, 10),
                        'operation_credit'     => round($balance, 2), // FK al préstamo
                        'balance'              => round($balance, 2), // Saldo antes del pago
                        'monthly_term'         => $monthlyTerm,
                        'annual_rate'          => round($annualRate, 2),
                        'fixed_installment'    => round($fixedInstallment, 2),
                        'interest'             => round($interest, 2),
                        'capital_amortization' => round($capitalAmortization, 2),
                        'insurance'            => round($insurance, 2),
                        'total_installment'    => round($totalInstallment, 2),
                        'remaining_balance'    => round($remainingBalance, 2),
                    ]);
                }
            });
    }
}
