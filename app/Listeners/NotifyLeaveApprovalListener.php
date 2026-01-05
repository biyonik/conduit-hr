<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LeaveApprovedEvent;
use App\Jobs\SendLeaveNotification;

class NotifyLeaveApprovalListener {
    public function handle(LeaveApprovedEvent $event): void {
        SendLeaveNotification::dispatch($event->leaveRequest->id, 'approved');

        logger()->info('Leave approval notification queued', [
            'leave_id' => $event->leaveRequest->id,
        ]);
    }
}
