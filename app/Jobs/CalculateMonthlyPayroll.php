<?php

declare(strict_types=1);

namespace App\Jobs;

use Conduit\Queue\Job;
use App\Models\Employee;
use App\Models\Payroll;

class CalculateMonthlyPayroll extends Job {
    protected int $maxAttempts = 3;

    public function __construct(
        private int $month, // YYYYMM format
        private ?int $departmentId = null
    ) {}

    public function handle(): void {
        logger()->info('Starting monthly payroll calculation', [
            'month' => $this->month,
            'department_id' => $this->departmentId,
        ]);

        $query = Employee::where('status', '=', 'active');

        if ($this->departmentId) {
            $query->where('department_id', '=', $this->departmentId);
        }

        $employees = $query->get();

        $processed = 0;
        $failed = 0;

        foreach ($employees as $employee) {
            try {
                // Check if payroll already exists
                $existing = Payroll::where('employee_id', '=', $employee->id)
                    ->where('month', '=', $this->month)
                    ->first();

                if ($existing) {
                    logger()->warning('Payroll already exists', [
                        'employee_id' => $employee->id,
                        'month' => $this->month,
                    ]);
                    continue;
                }

                // Calculate payroll
                $baseSalary = $employee->salary;
                $bonuses = $this->calculateBonuses($employee);
                $deductions = $this->calculateDeductions($employee);
                $tax = $this->calculateTax($baseSalary + $bonuses);
                $netSalary = $baseSalary + $bonuses - $deductions - $tax;

                // Create payroll record
                $payroll = Payroll::create([
                    'employee_id' => $employee->id,
                    'month' => $this->month,
                    'base_salary' => $baseSalary,
                    'bonuses' => $bonuses,
                    'deductions' => $deductions,
                    'tax' => $tax,
                    'net_salary' => $netSalary,
                    'status' => 'pending',
                ]);

                // Queue PDF generation
                GeneratePayslipPDF::dispatch($payroll->id);

                $processed++;

            } catch (\Exception $e) {
                $failed++;
                logger()->error('Failed to calculate payroll for employee', [
                    'employee_id' => $employee->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        logger()->info('Monthly payroll calculation completed', [
            'month' => $this->month,
            'processed' => $processed,
            'failed' => $failed,
        ]);
    }

    private function calculateBonuses(Employee $employee): float {
        // Example: 10% bonus for managers
        if ($employee->subordinates()->count() > 0) {
            return $employee->salary * 0.10;
        }

        return 0.0;
    }

    private function calculateDeductions(Employee $employee): float {
        // Example: Social security contribution (14%)
        return $employee->salary * 0.14;
    }

    private function calculateTax(float $grossSalary): float {
        // Progressive tax calculation (simplified)
        if ($grossSalary <= 10000) {
            return $grossSalary * 0.15;
        } elseif ($grossSalary <= 25000) {
            return 1500 + ($grossSalary - 10000) * 0.20;
        } else {
            return 4500 + ($grossSalary - 25000) * 0.27;
        }
    }

    public function failed(\Throwable $exception): void {
        logger()->critical('Monthly payroll calculation failed completely', [
            'month' => $this->month,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
