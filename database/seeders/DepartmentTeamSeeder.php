<?php

namespace Database\Seeders;

use App\Models\Employee\Employee;
use App\Models\Master\Designation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data: seeds 10 employees under every existing department — 1 Manager,
 * 1 Team Lead, and 8 regular employees — each with a working login. Everyone
 * except the Manager reports directly to the Manager, so leave and
 * shift-change approvals route straight to the Manager.
 * Safe to re-run: skips any emp_id/email it already created.
 */
class DepartmentTeamSeeder extends Seeder
{
    private const COMPANY_ID = 1;
    private const LOCATION_ID = 2;
    private const CREATED_BY = 1;
    private const EMAIL_DOMAIN = 'hrms-seed.test';

    private const FIRST_NAMES = [
        'Arjun', 'Divya', 'Karthik', 'Meera', 'Rahul', 'Sneha', 'Vishnu', 'Anjali', 'Suresh', 'Lakshmi',
        'Pranav', 'Nithya', 'Vignesh', 'Deepa', 'Harish', 'Priya', 'Manoj', 'Swathi', 'Anand', 'Revathi',
    ];

    private const LAST_NAMES = [
        'Menon', 'Nair', 'Pillai', 'Varma', 'Kumar', 'Iyer', 'Namboothiri', 'Panicker', 'Warrier', 'Raj',
    ];

    /** Designations already present in masters_designation, used for the 8 regular employees. */
    private const EMPLOYEE_DESIGNATIONS = [
        'Content Developer',
        'Design Developer',
        'Software Analyst',
        'Process Analyst',
        'MIS Officer',
        'Section Officer',
        'Senior Officer',
        'Corporate Executive',
    ];

    public function run(): void
    {
        $departments = DB::table('masters_department')->where('trash', 'NO')->get(['id', 'department_name']);

        if ($departments->isEmpty()) {
            $this->command?->warn('No departments found — nothing to seed.');
            return;
        }

        $managerRoleId = $this->roleId('Manager');
        $teamLeaderRoleId = $this->roleId('Team Leader');
        $employeeRoleId = $this->roleId('Employee');

        $teamLeadDesignation = Designation::firstOrCreate(
            ['designation_name' => 'Team Lead'],
            ['des_code' => '', 'created_by' => self::CREATED_BY]
        )->designation_name;

        $shiftIds = DB::table('masters_shift')->where('trash', 'NO')->pluck('id')->all();

        $employeeModel = new Employee();
        $userModel = new User();
        $nameCursor = 0;

        foreach ($departments as $department) {
            $this->command?->info("Seeding 10 employees for department: {$department->department_name}");

            $managerEmpId = null;

            for ($position = 1; $position <= 10; $position++) {
                $empId = sprintf('EMP-D%02d-%02d', $department->id, $position);

                if (DB::table('masters_employee')->where('emp_id', $empId)->exists()) {
                    // Already seeded on a previous run — keep the hierarchy pointer in sync and skip.
                    if ($position === 1) {
                        $managerEmpId = $empId;
                    }
                    continue;
                }

                // Leave/shift-change approval is routed via reporting_manager, so everyone
                // except the Manager reports straight to the Manager, who is the sole approver.
                [$designation, $roleId, $reportingManagerEmpId, $employeeStatus] = match ($position) {
                    1 => ['Manager', $managerRoleId, null, 'Confirmed'],
                    2 => [$teamLeadDesignation, $teamLeaderRoleId, $managerEmpId, 'Confirmed'],
                    default => [
                        self::EMPLOYEE_DESIGNATIONS[($position - 3) % count(self::EMPLOYEE_DESIGNATIONS)],
                        $employeeRoleId,
                        $managerEmpId,
                        $position % 2 === 0 ? 'Confirmed' : 'Probation',
                    ],
                };

                [$firstName, $lastName] = $this->nextName($nameCursor++);
                $empName = "{$firstName} {$lastName}";
                $email = strtolower("{$firstName}.{$lastName}.d{$department->id}{$position}@" . self::EMAIL_DOMAIN);
                $mobile = '9' . str_pad((string) (($department->id * 100) + $position), 9, '0', STR_PAD_LEFT);
                $shift = $shiftIds[($position - 1) % max(count($shiftIds), 1)] ?? null;

                $employee = $employeeModel->storeEmployee([
                    'emp_id' => $empId,
                    'emp_name' => $empName,
                    'gender' => $position % 2 === 0 ? 'Female' : 'Male',
                    'email' => $email,
                    'mobile_no' => $mobile,
                    'joining_date' => now()->subDays(random_int(60, 900))->format('Y-m-d'),
                    'company' => self::COMPANY_ID,
                    'location' => self::LOCATION_ID,
                    'shift' => $shift,
                    'department' => $department->id,
                    'designation' => $designation,
                    'employee_type' => 'Permanent',
                    'employee_status' => $employeeStatus,
                    'reporting_manager' => $reportingManagerEmpId,
                    'user_role' => (string) $roleId,
                ], self::CREATED_BY);

                $loginId = $userModel->storeForEmployee($employee, self::CREATED_BY);
                $employeeModel->updateUserId($empId, $loginId);

                if ($position === 1) {
                    $managerEmpId = $empId;
                }
            }
        }

        $this->command?->info('Done. Login password for every seeded employee is "User@<emp_id>".');
    }

    private function roleId(string $roleName): ?int
    {
        return DB::table('template_user_role')->where('role_name', $roleName)->value('id');
    }

    /** @return array{0: string, 1: string} */
    private function nextName(int $cursor): array
    {
        // Step the last name by a value coprime with its pool size so it
        // varies within and across departments instead of staying fixed
        // for 20 consecutive hires.
        $first = self::FIRST_NAMES[$cursor % count(self::FIRST_NAMES)];
        $last = self::LAST_NAMES[($cursor * 7) % count(self::LAST_NAMES)];

        return [$first, $last];
    }
}
