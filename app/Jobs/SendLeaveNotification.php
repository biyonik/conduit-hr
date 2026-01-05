<?php

declare(strict_types=1);

namespace App\Jobs;

use Conduit\Queue\Job;
use App\Models\LeaveRequest;

class SendLeaveNotification extends Job {
    protected int $maxAttempts = 3;
    protected int $retryDelay = 60;

    public function __construct(
        private int $leaveRequestId,
        private string $notificationType // 'submitted', 'approved', 'rejected'
    ) {}

    public function handle(): void {
        $leave = LeaveRequest::with(['employee', 'employee.user', 'employee.manager'])->find($this->leaveRequestId);

        if (!$leave) {
            logger()->error('Leave request not found', ['leave_id' => $this->leaveRequestId]);
            return;
        }

        $employee = $leave->employee;

        switch ($this->notificationType) {
            case 'submitted':
                $this->notifyManager($leave);
                break;

            case 'approved':
                $this->notifyEmployeeApproved($leave);
                break;

            case 'rejected':
                $this->notifyEmployeeRejected($leave);
                break;
        }

        logger()->info('Leave notification sent', [
            'leave_id' => $this->leaveRequestId,
            'type' => $this->notificationType,
        ]);
    }

    private function notifyManager(LeaveRequest $leave): void {
        $employee = $leave->employee;
        $manager = $employee->manager;

        if (!$manager || !$manager->user) {
            logger()->warning('Manager not found for leave notification', ['employee_id' => $employee->id]);
            return;
        }

        $subject = "Leave Request from {$employee->getFullName()}";
        $body = "
            <h2>New Leave Request</h2>
            <p><strong>Employee:</strong> {$employee->getFullName()}</p>
            <p><strong>Leave Type:</strong> {$leave->leave_type}</p>
            <p><strong>Period:</strong> {$leave->start_date} to {$leave->end_date}</p>
            <p><strong>Total Days:</strong> {$leave->total_days}</p>
            <p><strong>Reason:</strong> {$leave->reason}</p>
            <p>Please review and approve/reject this request.</p>
        ";

        mail_queue($manager->email, $subject, $body);
    }

    private function notifyEmployeeApproved(LeaveRequest $leave): void {
        $employee = $leave->employee;

        if (!$employee->user) {
            return;
        }

        $subject = "Leave Request Approved";
        $body = "
            <h2>Your Leave Request has been Approved</h2>
            <p>Dear {$employee->getFullName()},</p>
            <p>Your leave request has been approved.</p>
            <p><strong>Leave Type:</strong> {$leave->leave_type}</p>
            <p><strong>Period:</strong> {$leave->start_date} to {$leave->end_date}</p>
            <p><strong>Total Days:</strong> {$leave->total_days}</p>
            <p>Have a great time!</p>
        ";

        mail_queue($employee->email, $subject, $body);
    }

    private function notifyEmployeeRejected(LeaveRequest $leave): void {
        $employee = $leave->employee;

        if (!$employee->user) {
            return;
        }

        $subject = "Leave Request Rejected";
        $body = "
            <h2>Your Leave Request has been Rejected</h2>
            <p>Dear {$employee->getFullName()},</p>
            <p>Unfortunately, your leave request has been rejected.</p>
            <p><strong>Leave Type:</strong> {$leave->leave_type}</p>
            <p><strong>Period:</strong> {$leave->start_date} to {$leave->end_date}</p>
            <p><strong>Reason:</strong> {$leave->rejection_reason}</p>
            <p>Please contact your manager for more information.</p>
        ";

        mail_queue($employee->email, $subject, $body);
    }

    public function failed(\Throwable $exception): void {
        logger()->error('Failed to send leave notification', [
            'leave_id' => $this->leaveRequestId,
            'type' => $this->notificationType,
            'error' => $exception->getMessage(),
        ]);
    }
}
