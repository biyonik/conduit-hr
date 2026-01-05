<?php

declare(strict_types=1);

namespace App\Controllers;

use Conduit\Http\Request;
use Conduit\Http\JsonResponse;
use App\Models\Employee;
use App\Models\Department;
use App\Events\EmployeeHiredEvent;
use Conduit\Validation\ValidationSchema;
use Conduit\Validation\SchemaType\StringType;
use Conduit\Validation\SchemaType\NumberType;

class EmployeeController {

    public function index(Request $request): JsonResponse {
        if (!authorize('employees.view')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $user = $request->getAttribute('user');
        $query = Employee::query()->with(['department', 'manager']);

        // Filter by department for dept managers
        if ($user->hasRole('dept_manager') && !$user->hasRole(['admin', 'hr_manager'])) {
            $employee = $user->employee()->first();
            if ($employee) {
                $query->where('department_id', '=', $employee->department_id);
            }
        }

        $employees = $query->where('status', '=', 'active')->get();

        // Apply field restrictions
        $data = $employees->map(function($emp) {
            $arr = $emp->toArray();
            if (!authorize('employees.view_salary')) {
                unset($arr['salary']);
            }
            return $arr;
        });

        return new JsonResponse(['data' => $data->toArray()]);
    }

    public function store(Request $request): JsonResponse {
        if (!authorize('employees.create')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $schema = ValidationSchema::create()
            ->field('first_name', (new StringType())->required()->min(2)->max(100))
            ->field('last_name', (new StringType())->required()->min(2)->max(100))
            ->field('email', (new StringType())->required()->email())
            ->field('department_id', (new NumberType())->required()->min(1))
            ->field('position', (new StringType())->required()->min(2)->max(100))
            ->field('hire_date', (new StringType())->required())
            ->field('salary', (new NumberType())->required()->min(0));

        $result = $schema->validate($request->all());

        if ($result->fails()) {
            return new JsonResponse(['error' => 'Validation failed', 'errors' => $result->getErrors()], 422);
        }

        $department = Department::find($request->input('department_id'));
        if (!$department) {
            return new JsonResponse(['error' => 'Department not found'], 404);
        }

        $employeeCode = Employee::generateEmployeeCode($department->code);

        $employee = Employee::create([
            'employee_code' => $employeeCode,
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'email' => $request->input('email'),
            'department_id' => $request->input('department_id'),
            'position' => $request->input('position'),
            'hire_date' => $request->input('hire_date'),
            'salary' => $request->input('salary'),
            'employment_type' => $request->input('employment_type', 'full_time'),
            'status' => 'active',
        ]);

        event(new EmployeeHiredEvent($employee));

        logger()->info('Employee created', ['employee_id' => $employee->id]);

        return new JsonResponse(['data' => $employee], 201);
    }

    public function show(int $id): JsonResponse {
        if (!authorize('employees.view')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $employee = Employee::with(['department', 'manager'])->find($id);

        if (!$employee) {
            return new JsonResponse(['error' => 'Employee not found'], 404);
        }

        $data = $employee->toArray();

        if (!authorize('employees.view_salary')) {
            unset($data['salary']);
        }

        return new JsonResponse(['data' => $data]);
    }

    public function update(int $id, Request $request): JsonResponse {
        $employee = Employee::find($id);

        if (!$employee) {
            return new JsonResponse(['error' => 'Employee not found'], 404);
        }

        if (!authorize('employees.update', $employee)) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $schema = ValidationSchema::create()
            ->field('first_name', (new StringType())->min(2)->max(100))
            ->field('last_name', (new StringType())->min(2)->max(100))
            ->field('position', (new StringType())->min(2)->max(100))
            ->field('salary', (new NumberType())->min(0));

        $result = $schema->validate($request->all());

        if ($result->fails()) {
            return new JsonResponse(['error' => 'Validation failed', 'errors' => $result->getErrors()], 422);
        }

        $employee->update($request->only(['first_name', 'last_name', 'position', 'phone', 'address', 'salary']));

        return new JsonResponse(['data' => $employee]);
    }

    public function destroy(int $id): JsonResponse {
        $employee = Employee::find($id);

        if (!$employee) {
            return new JsonResponse(['error' => 'Employee not found'], 404);
        }

        if (!authorize('employees.delete')) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $employee->update(['status' => 'terminated']);

        logger()->info('Employee terminated', ['employee_id' => $id]);

        return new JsonResponse(null, 204);
    }
}
