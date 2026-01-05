<?php

declare(strict_types=1);

namespace App\Jobs;

use Conduit\Queue\Job;
use App\Models\Payroll;

class SendPayslipEmail extends Job {
    protected int $maxAttempts = 3;
    protected int $retryDelay = 120;

    public function __construct(
        private int $payrollId
    ) {}

    public function handle(): void {
        $payroll = Payroll::with(['employee'])->find($this->payrollId);

        if (!$payroll) {
            logger()->error('Payroll not found for email', ['payroll_id' => $this->payrollId]);
            return;
        }

        $employee = $payroll->employee;

        if (!$payroll->payslip_path) {
            logger()->error('Payslip PDF not generated yet', ['payroll_id' => $this->payrollId]);
            throw new \Exception('Payslip PDF not ready');
        }

        logger()->info('Sending payslip email', [
            'payroll_id' => $this->payrollId,
            'employee_id' => $employee->id,
            'email' => $employee->email,
        ]);

        $subject = "Your Payslip for " . Payroll::formatMonth($payroll->month);

        $body = "
            <h2>Payslip for " . Payroll::formatMonth($payroll->month) . "</h2>
            <p>Dear {$employee->getFullName()},</p>
            <p>Your payslip for " . Payroll::formatMonth($payroll->month) . " is ready.</p>
            <p><strong>Net Salary:</strong> " . number_format($payroll->net_salary, 2) . " TL</p>
            <p>You can download your detailed payslip from the HR portal.</p>
            <p>Thank you!</p>
            <hr>
            <p style='font-size: 12px; color: #666;'>
                This is an automated message from ConduitHR.
            </p>
        ";

        mail_queue($employee->email, $subject, $body);

        logger()->info('Payslip email sent', [
            'payroll_id' => $this->payrollId,
            'employee_email' => $employee->email,
        ]);
    }

    public function failed(\Throwable $exception): void {
        logger()->error('Failed to send payslip email', [
            'payroll_id' => $this->payrollId,
            'error' => $exception->getMessage(),
        ]);
    }
}
