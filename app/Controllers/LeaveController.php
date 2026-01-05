<?php

declare(strict_types=1);

namespace App\Controllers;

use Conduit\Http\Request;
use Conduit\Http\JsonResponse;
use App\Models\LeaveRequest;
use App\Models\Employee;
use App\Events\LeaveApprovedEvent;
use App\Events\LeaveRejectedEvent;
use App\Jobs\SendLeaveNotification;
use Conduit\Validation\ValidationSchema;
use Conduit\Validation\SchemaType\StringType;
use Conduit\Validation\SchemaType\NumberType;

class LeaveController {

    public function index(Request $request): JsonResponse {
        if (!authorize('leaves.view')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $user = $request->getAttribute('user');
        $query = LeaveRequest::query()->with(['employee']);

        // Employee sees only their own
        if ($user->hasRole('employee') && !$user->hasRole(['admin', 'hr_manager', 'dept_manager'])) {
            $employee = $user->employee()->first();
            if ($employee) {
                $query->where('employee_id', '=', $employee->id);
            }
        }

        $leaves = $query->orderBy('created_at', 'DESC')->get();

        return new JsonResponse(['data' => $leaves->toArray()]);
    }

    public function store(Request $request): JsonResponse {
        if (!authorize('leaves.create')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $schema = ValidationSchema::create()
            ->field('leave_type', (new StringType())->required())
            ->field('start_date', (new StringType())->required())
            ->field('end_date', (new StringType())->required())
            ->field('reason', (new StringType())->min(10));

        $result = $schema->validate($request->all());

        if ($result->fails()) {
            return new JsonResponse(['error' => 'Validation failed', 'errors' => $result->getErrors()], 422);
        }

        $user = $request->getAttribute('user');
        $employee = $user->employee()->first();

        if (!$employee) {
            return new JsonResponse(['error' => 'Employee profile not found'], 404);
        }

        $totalDays = LeaveRequest::calculateDays($request->input('start_date'), $request->input('end_date'));

        if (!$employee->canTakeLeave($totalDays)) {
            return new JsonResponse(['error' => 'Insufficient leave balance'], 400);
        }

        $leave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => $request->input('leave_type'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'total_days' => $totalDays,
            'reason' => $request->input('reason'),
            'status' => 'pending',
        ]);

        SendLeaveNotification::dispatch($leave->id, 'submitted');

        logger()->info('Leave request created', ['leave_id' => $leave->id]);

        return new JsonResponse(['data' => $leave], 201);
    }

    public function approve(int $id, Request $request): JsonResponse {
        if (!authorize('leaves.approve')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $leave = LeaveRequest::with(['employee'])->find($id);

        if (!$leave) {
            return new JsonResponse(['error' => 'Leave request not found'], 404);
        }

        if ($leave->status !== 'pending') {
            return new JsonResponse(['error' => 'Leave request already processed'], 400);
        }

        $user = $request->getAttribute('user');
        $approver = $user->employee()->first();

        $leave->approve($approver->id);
        $leave->employee->deductLeave($leave->total_days);

        event(new LeaveApprovedEvent($leave));

        logger()->info('Leave approved', ['leave_id' => $id, 'approver_id' => $approver->id]);

        return new JsonResponse(['data' => $leave]);
    }

    public function reject(int $id, Request $request): JsonResponse {
        if (!authorize('leaves.reject')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $leave = LeaveRequest::find($id);

        if (!$leave) {
            return new JsonResponse(['error' => 'Leave request not found'], 404);
        }

        if ($leave->status !== 'pending') {
            return new JsonResponse(['error' => 'Leave request already processed'], 400);
        }

        $user = $request->getAttribute('user');
        $approver = $user->employee()->first();

        $reason = $request->input('reason', 'No reason provided');

        $leave->reject($approver->id, $reason);

        event(new LeaveRejectedEvent($leave));

        logger()->info('Leave rejected', ['leave_id' => $id, 'approver_id' => $approver->id]);

        return new JsonResponse(['data' => $leave]);
    }
}
