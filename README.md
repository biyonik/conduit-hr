# ConduitHR - Human Resources Management System

**Built with Conduit Framework**

A comprehensive HR management system demonstrating ALL features of the Conduit PHP Framework including RBAC, Queue, Events, Cache, Storage, Mail, Logging, and Validation.

---

## 🎯 Features

### Core Modules
- **Employee Management** - Full CRUD with department assignment
- **Leave Management** - Request, approve/reject workflow with email notifications
- **Document Management** - Upload/download employee documents with RBAC
- **Payroll** - Automated salary calculation, payslip generation & delivery
- **Announcements** - Company-wide and department-specific announcements
- **Dashboard** - Real-time statistics with caching

### Framework Features Demonstrated

| Feature | Usage in ConduitHR |
|---------|-------------------|
| **RBAC** | 4 roles with department/ownership policies, field restrictions (salary) |
| **Database/ORM** | 7 models with relationships (hasMany, belongsTo, belongsToMany) |
| **Queue** | Payroll calculation, PDF generation, email sending (4 jobs) |
| **Events** | EmployeeHired, LeaveApproved, LeaveRejected (3 events + listeners) |
| **Cache** | Employee listings, dashboard stats |
| **Storage** | Document uploads, payslip PDFs |
| **Mail** | Welcome emails, leave notifications, payslip delivery |
| **Logging** | Audit trail for all operations |
| **Validation** | Form validation using ValidationSchema |
| **Middleware** | Authentication, RBAC permissions |
| **CLI Commands** | Payroll calculation, seeding |

---

## 📦 Installation

### Requirements
- PHP 8.1+
- MySQL 5.7+
- Composer

### Steps

```bash
# Clone repository
git clone https://github.com/YOUR_USERNAME/conduit-hr.git
cd conduit-hr

# Install dependencies
composer install

# Configure environment
cp .env.example .env
# Edit .env with your database credentials

# Run migrations
php conduit migrate

# Seed RBAC data
php conduit db:seed HRRBACSeeder

# Start queue worker (in background)
php conduit queue:work &

# Start development server
php -S localhost:8000 -t public
```

---

## 👥 User Roles

| Role | Permissions |
|------|------------|
| **Admin** | Full access to everything |
| **HR Manager** | Manage all employees, payroll, documents, approve leaves |
| **Department Manager** | Manage own department employees, approve team leaves |
| **Employee** | View own data, request leaves, upload documents, view own payslip |

---

## 🔑 API Endpoints

### Authentication
```bash
POST /api/auth/login
```

### Employees
```bash
GET    /api/employees              # List employees
POST   /api/employees              # Create employee
GET    /api/employees/{id}         # View employee
PUT    /api/employees/{id}         # Update employee
DELETE /api/employees/{id}         # Terminate employee
```

### Leave Requests
```bash
GET  /api/leaves                   # List leaves
POST /api/leaves                   # Request leave
PUT  /api/leaves/{id}/approve      # Approve leave
PUT  /api/leaves/{id}/reject       # Reject leave
```

### Payroll
```bash
GET  /api/payroll                  # List payroll records
POST /api/payroll/calculate        # Calculate monthly payroll (queued)
GET  /api/payroll/{id}/payslip     # Get payslip
```

---

## 🎭 RBAC Examples

### Table-Level Authorization
```php
if (!authorize('employees.view')) {
    return new JsonResponse(['error' => 'Forbidden'], 403);
}
```

### Record-Level Authorization (Ownership)
```php
// Employee can only update their own leave request
if (!authorize('leaves.update', $leaveRequest)) {
    return new JsonResponse(['error' => 'Forbidden'], 403);
}
```

### Field-Level Restrictions
```php
// Salary field hidden from Department Managers and Employees
if (!authorize('employees.view_salary')) {
    unset($data['salary']);
}
```

---

## ⚙️ Queue Jobs

### Calculate Monthly Payroll
```bash
php conduit payroll:calculate --month=202601
```

This queues:
1. `CalculateMonthlyPayroll` - Calculate salary for all employees
2. `GeneratePayslipPDF` - Generate PDF for each employee
3. `SendPayslipEmail` - Email payslip to employees

### Process Queue
```bash
php conduit queue:work
```

---

## 📊 Events & Listeners

| Event | Listeners | Action |
|-------|-----------|--------|
| `EmployeeHiredEvent` | `SendWelcomeEmailListener` | Send welcome email |
| `LeaveApprovedEvent` | `NotifyLeaveApprovalListener` | Queue approval notification |
| `LeaveRejectedEvent` | `NotifyLeaveRejectionListener` | Queue rejection notification |

---

## 🗄️ Database Schema

- **departments** - Company departments
- **employees** - Employee records with salary (field-restricted)
- **leave_requests** - Leave applications with approval workflow
- **documents** - Employee document uploads
- **payroll** - Monthly payroll records with payslip paths
- **announcements** - Company announcements

---

## 🧪 Testing Scenarios

### Scenario 1: New Employee Onboarding
```bash
# HR Manager creates employee
curl -X POST http://localhost:8000/api/employees \
  -H "Authorization: Bearer HR_MANAGER_TOKEN" \
  -d '{
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@company.com",
    "department_id": 1,
    "position": "Software Engineer",
    "hire_date": "2026-01-15",
    "salary": 15000
  }'

# Event triggered: EmployeeHiredEvent
# Listener: SendWelcomeEmailListener
# Email queued: Welcome to ConduitHR!
```

### Scenario 2: Leave Request Workflow
```bash
# Employee requests leave
curl -X POST http://localhost:8000/api/leaves \
  -H "Authorization: Bearer EMPLOYEE_TOKEN" \
  -d '{
    "leave_type": "annual",
    "start_date": "2026-02-10",
    "end_date": "2026-02-14",
    "reason": "Family vacation"
  }'

# Queue job: SendLeaveNotification (to manager)

# Manager approves
curl -X PUT http://localhost:8000/api/leaves/1/approve \
  -H "Authorization: Bearer MANAGER_TOKEN"

# Event triggered: LeaveApprovedEvent
# Listener: NotifyLeaveApprovalListener
# Queue job: SendLeaveNotification (to employee)
# Leave balance deducted
```

### Scenario 3: Monthly Payroll
```bash
# HR Manager triggers payroll calculation
curl -X POST http://localhost:8000/api/payroll/calculate \
  -H "Authorization: Bearer HR_MANAGER_TOKEN" \
  -d '{"month": 202601}'

# Queue jobs triggered (for each employee):
# 1. CalculateMonthlyPayroll
# 2. GeneratePayslipPDF
# 3. SendPayslipEmail

# Employee downloads payslip
curl http://localhost:8000/api/payroll/1/payslip \
  -H "Authorization: Bearer EMPLOYEE_TOKEN"
```

---

## 🔒 Security Features

- **RBAC** - Role-based access control with 4 levels
- **Ownership Policies** - Users can only edit their own resources
- **Department Scoping** - Managers see only their department
- **Field Restrictions** - Salary hidden from unauthorized users
- **SQL Injection Prevention** - Prepared statements
- **Input Validation** - ValidationSchema on all inputs
- **Audit Logging** - All sensitive operations logged

---

## 📝 Caching Strategy

```php
// Employee listings - 10 minutes
cache()->remember('employees_list', 600, fn() => Employee::active()->get());

// Department statistics - 5 minutes
cache()->remember('dept_stats', 300, fn() => $this->calculateStats());

// Cache invalidation on updates
cache()->delete('employees_list');
```

---

## 🚀 Production Deployment

### Queue Worker (Supervisor)
```ini
[program:conduit-hr-queue]
command=php /path/to/conduit-hr/conduit queue:work
autostart=true
autorestart=true
user=www-data
```

### Cron Jobs
```bash
# Calculate payroll on 1st of each month
0 0 1 * * php /path/to/conduit-hr/conduit payroll:calculate
```

---

## 🛠️ Built With

- **Conduit Framework** - Modern PHP framework
- **PHP 8.1** - Latest PHP features
- **MySQL** - Relational database
- **No external dependencies** - Everything built-in!

---

## 📚 Documentation

- `/docs` - Full framework documentation
- `/docs/guides/rbac-complete-guide.md` - Complete RBAC guide

---

## 🤝 Contributing

This is a demonstration project. Feel free to fork and adapt for your needs!

---

## 📄 License

MIT License

---

## 🎉 Summary

ConduitHR demonstrates **EVERY** feature of the Conduit Framework:
- ✅ Database & ORM (7 models, relationships)
- ✅ RBAC (4 roles, policies, field restrictions)
- ✅ Queue (4 jobs)
- ✅ Events (3 events + listeners)
- ✅ Cache (employee lists, stats)
- ✅ Storage (documents, payslips)
- ✅ Mail (welcome, notifications)
- ✅ Logging (audit trail)
- ✅ Validation (all forms)
- ✅ Middleware (auth, RBAC)
- ✅ CLI Commands

**NO ASSUMPTIONS - 100% Real Conduit Framework Features!**

Built by Claude with love ❤️
