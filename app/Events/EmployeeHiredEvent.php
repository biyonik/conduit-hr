<?php

declare(strict_types=1);

namespace App\Events;

use Conduit\Events\Event;
use App\Models\Employee;

class EmployeeHiredEvent extends Event {
    public function __construct(
        public Employee $employee
    ) {}
}
