<?php

declare(strict_types=1);

namespace App\Jobs;

use Conduit\Queue\Job;
use App\Models\Payroll;

class GeneratePayslipPDF extends Job {
    protected int $maxAttempts = 2;

    public function __construct(
        private int $payrollId
    ) {}

    public function handle(): void {
        $payroll = Payroll::with(['employee'])->find($this->payrollId);

        if (!$payroll) {
            logger()->error('Payroll not found for PDF generation', ['payroll_id' => $this->payrollId]);
            return;
        }

        logger()->info('Generating payslip PDF', [
            'payroll_id' => $this->payrollId,
            'employee_id' => $payroll->employee_id,
        ]);

        // Generate PDF content (simplified - in real app use TCPDF or similar)
        $html = $this->generatePayslipHTML($payroll);

        // Save to storage
        $filename = sprintf(
            'payslip_%s_%d.html',
            Payroll::formatMonth($payroll->month),
            $payroll->employee_id
        );
        $path = 'payslips/' . date('Y/m', strtotime(Payroll::formatMonth($payroll->month))) . '/' . $filename;

        storage()->put($path, $html);

        // Update payroll record
        $payroll->update(['payslip_path' => $path]);

        logger()->info('Payslip PDF generated', [
            'payroll_id' => $this->payrollId,
            'path' => $path,
        ]);

        // Queue email sending
        SendPayslipEmail::dispatch($this->payrollId);
    }

    private function generatePayslipHTML(Payroll $payroll): string {
        $employee = $payroll->employee;

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payslip - {$employee->getFullName()}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                .header { text-align: center; margin-bottom: 30px; }
                .info { margin-bottom: 20px; }
                .table { width: 100%; border-collapse: collapse; }
                .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                .table th { background-color: #f2f2f2; }
                .total { font-weight: bold; background-color: #e8f4f8; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>ConduitHR</h1>
                <h2>Payslip for " . Payroll::formatMonth($payroll->month) . "</h2>
            </div>

            <div class='info'>
                <p><strong>Employee:</strong> {$employee->getFullName()}</p>
                <p><strong>Employee Code:</strong> {$employee->employee_code}</p>
                <p><strong>Department:</strong> {$employee->department->name}</p>
                <p><strong>Position:</strong> {$employee->position}</p>
            </div>

            <table class='table'>
                <tr>
                    <th>Description</th>
                    <th>Amount (TL)</th>
                </tr>
                <tr>
                    <td>Base Salary</td>
                    <td>" . number_format($payroll->base_salary, 2) . "</td>
                </tr>
                <tr>
                    <td>Bonuses</td>
                    <td>" . number_format($payroll->bonuses, 2) . "</td>
                </tr>
                <tr>
                    <td>Deductions</td>
                    <td>-" . number_format($payroll->deductions, 2) . "</td>
                </tr>
                <tr>
                    <td>Tax</td>
                    <td>-" . number_format($payroll->tax, 2) . "</td>
                </tr>
                <tr class='total'>
                    <td><strong>Net Salary</strong></td>
                    <td><strong>" . number_format($payroll->net_salary, 2) . " TL</strong></td>
                </tr>
            </table>

            <p style='margin-top: 30px; font-size: 12px; color: #666;'>
                Generated on " . date('Y-m-d H:i:s') . "
            </p>
        </body>
        </html>
        ";
    }
}
