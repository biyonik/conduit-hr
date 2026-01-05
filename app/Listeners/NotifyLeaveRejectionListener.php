<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LeaveRejectedEvent;
use App\Jobs\SendLeaveNotification;

class NotifyLeaveRejectionListener {
    public function handle(LeaveRejectedEvent $event): void {
        SendLeaveNotification::dispatch($event->leaveRequest->id, 'rejected');

        logger()->info('Leave rejection notification queued', [
            'leave_id' => $event->leaveRequest->id,
        ]);
    }
}
