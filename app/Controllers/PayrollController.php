<?php

declare(strict_types=1);

namespace App\Controllers;

use Conduit\Http\Request;
use Conduit\Http\JsonResponse;
use App\Models\Payroll;
use App\Jobs\CalculateMonthlyPayroll;

class PayrollController {

    public function index(Request $request): JsonResponse {
        if (!authorize('payroll.view')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $user = $request->getAttribute('user');
        $query = Payroll::query()->with(['employee']);

        // Employee sees only their own
        if (!$user->hasRole(['admin', 'hr_manager'])) {
            $employee = $user->employee()->first();
            if ($employee) {
                $query->where('employee_id', '=', $employee->id);
            }
        }

        $payrolls = $query->orderBy('month', 'DESC')->get();

        return new JsonResponse(['data' => $payrolls->toArray()]);
    }

    public function calculateMonthly(Request $request): JsonResponse {
        if (!authorize('payroll.process')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $month = (int) $request->input('month');

        if (!$month || $month < 100000 || $month > 999999) {
            return new JsonResponse(['error' => 'Invalid month format (use YYYYMM)'], 400);
        }

        CalculateMonthlyPayroll::dispatch($month);

        logger()->info('Payroll calculation queued', ['month' => $month]);

        return new JsonResponse(['message' => 'Payroll calculation started in background'], 202);
    }

    public function getPayslip(int $id): JsonResponse {
        if (!authorize('payroll.view')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $payroll = Payroll::find($id);

        if (!$payroll) {
            return new JsonResponse(['error' => 'Payroll not found'], 404);
        }

        if (!$payroll->payslip_path) {
            return new JsonResponse(['error' => 'Payslip not generated yet'], 404);
        }

        $fullPath = storage_path($payroll->payslip_path);

        if (!file_exists($fullPath)) {
            return new JsonResponse(['error' => 'Payslip file not found'], 404);
        }

        return new JsonResponse([
            'data' => [
                'payroll_id' => $payroll->id,
                'month' => Payroll::formatMonth($payroll->month),
                'payslip_url' => '/storage/' . $payroll->payslip_path,
            ],
        ]);
    }
}
