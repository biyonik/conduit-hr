<?php

declare(strict_types=1);

namespace App\Events;

use Conduit\Events\Event;
use App\Models\LeaveRequest;

class LeaveApprovedEvent extends Event {
    public function __construct(
        public LeaveRequest $leaveRequest
    ) {}
}
