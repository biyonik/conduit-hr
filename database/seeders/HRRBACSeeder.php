<?php

declare(strict_types=1);

namespace Database\Seeders;

use Conduit\Authorization\Models\Role;
use Conduit\Authorization\Models\Permission;
use Conduit\Authorization\Models\PermissionPolicy;
use Conduit\Authorization\Models\FieldRestriction;

class HRRBACSeeder {
    public function run(): void {
        echo "🎭 Setting up RBAC for ConduitHR...\n\n";

        // 1. Create Roles
        echo "Creating roles...\n";

        $admin = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'System administrator with full access',
        ]);

        $hrManager = Role::create([
            'name' => 'HR Manager',
            'slug' => 'hr_manager',
            'description' => 'HR Manager - manages all employees, payroll, and HR operations',
        ]);

        $deptManager = Role::create([
            'name' => 'Department Manager',
            'slug' => 'dept_manager',
            'description' => 'Department Manager - manages own department and team',
        ]);

        $employee = Role::create([
            'name' => 'Employee',
            'slug' => 'employee',
            'description' => 'Regular employee',
        ]);

        echo "✅ Roles created: Admin, HR Manager, Department Manager, Employee\n\n";

        // 2. Create Permissions
        echo "Creating permissions...\n";

        // Employee permissions
        $viewEmployees = Permission::createOrGet('employees', 'view', 'View employees');
        $createEmployees = Permission::createOrGet('employees', 'create', 'Create employees');
        $updateEmployees = Permission::createOrGet('employees', 'update', 'Update employees');
        $deleteEmployees = Permission::createOrGet('employees', 'delete', 'Delete employees');
        $viewSalary = Permission::createOrGet('employees', 'view_salary', 'View salary information');

        // Leave permissions
        $viewLeaves = Permission::createOrGet('leaves', 'view', 'View leave requests');
        $createLeaves = Permission::createOrGet('leaves', 'create', 'Create leave requests');
        $approveLeaves = Permission::createOrGet('leaves', 'approve', 'Approve leave requests');
        $rejectLeaves = Permission::createOrGet('leaves', 'reject', 'Reject leave requests');

        // Document permissions
        $viewDocuments = Permission::createOrGet('documents', 'view', 'View documents');
        $uploadDocuments = Permission::createOrGet('documents', 'upload', 'Upload documents');
        $deleteDocuments = Permission::createOrGet('documents', 'delete', 'Delete documents');

        // Payroll permissions
        $viewPayroll = Permission::createOrGet('payroll', 'view', 'View payroll');
        $managePayroll = Permission::createOrGet('payroll', 'manage', 'Manage payroll');
        $processPayroll = Permission::createOrGet('payroll', 'process', 'Process payroll');

        // Announcement permissions
        $viewAnnouncements = Permission::createOrGet('announcements', 'view', 'View announcements');
        $createAnnouncements = Permission::createOrGet('announcements', 'create', 'Create announcements');
        $manageAnnouncements = Permission::createOrGet('announcements', 'manage', 'Manage announcements');

        // Department permissions
        $manageDepartments = Permission::createOrGet('departments', 'manage', 'Manage departments');

        echo "✅ Permissions created\n\n";

        // 3. Assign Permissions to Roles
        echo "Assigning permissions to roles...\n";

        // Admin - Full access
        $admin->givePermissionTo([
            $viewEmployees, $createEmployees, $updateEmployees, $deleteEmployees, $viewSalary,
            $viewLeaves, $createLeaves, $approveLeaves, $rejectLeaves,
            $viewDocuments, $uploadDocuments, $deleteDocuments,
            $viewPayroll, $managePayroll, $processPayroll,
            $viewAnnouncements, $createAnnouncements, $manageAnnouncements,
            $manageDepartments,
        ]);
        echo "✅ Admin: Full access\n";

        // HR Manager - All HR operations
        $hrManager->givePermissionTo([
            $viewEmployees, $createEmployees, $updateEmployees, $deleteEmployees, $viewSalary,
            $viewLeaves, $approveLeaves, $rejectLeaves,
            $viewDocuments, $uploadDocuments, $deleteDocuments,
            $viewPayroll, $managePayroll, $processPayroll,
            $viewAnnouncements, $createAnnouncements, $manageAnnouncements,
            $manageDepartments,
        ]);
        echo "✅ HR Manager: Full HR access\n";

        // Department Manager - Own department
        $deptManager->givePermissionTo([
            $viewEmployees, $updateEmployees,
            $viewLeaves, $approveLeaves, $rejectLeaves,
            $viewDocuments,
            $viewAnnouncements, $createAnnouncements,
        ]);

        // Department-scoped policies for Department Manager
        PermissionPolicy::createDepartmentPolicy($viewEmployees->id, 'department_id', 90);
        PermissionPolicy::createDepartmentPolicy($updateEmployees->id, 'department_id', 90);

        echo "✅ Department Manager: Department-scoped access\n";

        // Employee - Limited access
        $employee->givePermissionTo([
            $viewEmployees,
            $viewLeaves, $createLeaves,
            $viewDocuments, $uploadDocuments,
            $viewPayroll,
            $viewAnnouncements,
        ]);

        // Ownership policies for Employee
        PermissionPolicy::createOwnershipPolicy($createLeaves->id, 'employee_id', 100);
        PermissionPolicy::createOwnershipPolicy($uploadDocuments->id, 'employee_id', 100);
        PermissionPolicy::createOwnershipPolicy($viewPayroll->id, 'employee_id', 100);

        echo "✅ Employee: Self-service access\n\n";

        // 4. Field Restrictions
        echo "Setting field restrictions...\n";

        // Salary field - only HR Manager and Admin can see
        FieldRestriction::create([
            'permission_id' => $viewEmployees->id,
            'field_name' => 'salary',
            'restriction_type' => 'hidden',
        ]);

        echo "✅ Field restriction: Salary hidden from Department Managers and Employees\n\n";

        echo "🎉 RBAC setup completed successfully!\n";
    }
}
