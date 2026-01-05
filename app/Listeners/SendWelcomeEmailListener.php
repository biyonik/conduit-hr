<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\EmployeeHiredEvent;

class SendWelcomeEmailListener {
    public function handle(EmployeeHiredEvent $event): void {
        $employee = $event->employee;

        $subject = "Welcome to ConduitHR!";
        $body = "
            <h2>Welcome {$employee->getFullName()}!</h2>
            <p>We're excited to have you join our team.</p>
            <p><strong>Employee Code:</strong> {$employee->employee_code}</p>
            <p><strong>Department:</strong> {$employee->department->name}</p>
            <p><strong>Position:</strong> {$employee->position}</p>
            <p>Your HR portal account will be created shortly.</p>
        ";

        mail_queue($employee->email, $subject, $body);

        logger()->info('Welcome email queued', ['employee_id' => $employee->id]);
    }
}
