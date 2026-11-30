<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default System Settings
        if (class_exists(Setting::class) && Schema::hasTable('settings')) {
            Setting::setValue('company_name', 'Wangjee Agribiotech');
            Setting::setValue('grace_period_minutes', 15);
            Setting::setValue('scan_cooldown_minutes', 5);
            Setting::setValue('timezone', 'Asia/Manila');
        }

        // 2. Admin Login Account
        $adminData = [
            'name'     => 'Wangjee Admin',
            'password' => Hash::make('password'),
        ];
        if (Schema::hasColumn('users', 'role')) {
            $adminData['role'] = 'admin';
        }
        User::firstOrCreate(['email' => 'admin@wangjee.com'], $adminData);

        // Inspect actual MySQL columns on `employees`
        $dbColumns = collect(DB::select('DESCRIBE employees'))->keyBy('Field');
        $pinColumn = $dbColumns->has('pin_code') ? 'pin_code' : 'pin';

        // 3. Dummy Employees (7 Active + 1 Archived)
        $staffList = [
            [
                'full_name'  => 'Maria Clara Santos',
                'position'   => 'Senior Agronomist',
                'email'      => 'mcsantos@wangjee.com',
                'qr_code'    => 'WJ-2026-100001',
                'pin'        => '1111',
                'date_hired' => '2024-03-15',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Jose Rizalino Reyes',
                'position'   => 'Microbiology Lab Analyst',
                'email'      => 'jrreyes@wangjee.com',
                'qr_code'    => 'WJ-2026-100002',
                'pin'        => '2222',
                'date_hired' => '2024-06-01',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Angela Mae Bautista',
                'position'   => 'Quality Control Specialist',
                'email'      => 'ambautista@wangjee.com',
                'qr_code'    => 'WJ-2026-100003',
                'pin'        => '3333',
                'date_hired' => '2024-08-19',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Mark Anthony Mendoza',
                'position'   => 'Field Operations Supervisor',
                'email'      => 'mamendoza@wangjee.com',
                'qr_code'    => 'WJ-2026-100004',
                'pin'        => '4444',
                'date_hired' => '2023-11-10',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'start'      => '06:00',
                'end'        => '15:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Katrina Joy Villanueva',
                'position'   => 'Tissue Culture Technician',
                'email'      => 'kjvillanueva@wangjee.com',
                'qr_code'    => 'WJ-2026-100005',
                'pin'        => '5555',
                'date_hired' => '2025-01-14',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Carlo Miguel Navarro',
                'position'   => 'Supply & Cold-Chain Officer',
                'email'      => 'cmnavarro@wangjee.com',
                'qr_code'    => 'WJ-2026-100006',
                'pin'        => '6666',
                'date_hired' => '2025-04-07',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start'      => '10:00',
                'end'        => '19:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Bea Patricia Aquino',
                'position'   => 'Research & Development Associate',
                'email'      => 'bpaquino@wangjee.com',
                'qr_code'    => 'WJ-2026-100007',
                'pin'        => '7777',
                'date_hired' => '2025-09-02',
                'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => false,
            ],
            [
                'full_name'  => 'Rafael Luis Mercado',
                'position'   => 'Former Greenhouse Aide',
                'email'      => 'rlmercado@wangjee.com',
                'qr_code'    => 'WJ-2026-100008',
                'pin'        => '8888',
                'date_hired' => '2024-02-01',
                'days'       => [],
                'start'      => '08:00',
                'end'        => '17:00',
                'archived'   => true,
            ],
        ];

        $hasGraceMinutesCol = Schema::hasColumn('schedules', 'grace_period_minutes');
        $hasGraceCol        = Schema::hasColumn('schedules', 'grace_period');
        $activeEmployees    = [];

        foreach ($staffList as $item) {
            $userPayload = [
                'name'     => $item['full_name'],
                'password' => Hash::make('password'),
            ];
            if (Schema::hasColumn('users', 'role')) {
                $userPayload['role'] = 'employee';
            }
            $user = User::firstOrCreate(['email' => $item['email']], $userPayload);

            $empPayload = [
                'full_name'  => $item['full_name'],
                'position'   => $item['position'],
                $pinColumn   => $item['pin'],
                'date_hired' => $item['date_hired'],
            ];

            if ($dbColumns->has('user_id')) {
                $empPayload['user_id'] = $user->id;
            }
            if ($dbColumns->has('email')) {
                $empPayload['email'] = $item['email'];
            }
            if ($dbColumns->has('department')) {
                $empPayload['department'] = 'Agribiotech Operations';
            }

            // Auto-fill any other NOT NULL columns without defaults
            foreach ($dbColumns as $field => $colInfo) {
                if (
                    array_key_exists($field, $empPayload) ||
                    in_array($field, ['id', 'qr_code', 'created_at', 'updated_at', 'deleted_at'], true) ||
                    $colInfo->Null === 'YES' ||
                    $colInfo->Default !== null ||
                    str_contains((string) $colInfo->Extra, 'auto_increment')
                ) {
                    continue;
                }

                $type = strtolower((string) $colInfo->Type);
                if (str_contains($type, 'date') || str_contains($type, 'time')) {
                    $empPayload[$field] = $item['date_hired'];
                } elseif (str_contains($type, 'int') || str_contains($type, 'decimal') || str_contains($type, 'float')) {
                    $empPayload[$field] = 0;
                } else {
                    $empPayload[$field] = 'N/A';
                }
            }

            $employee = Employee::unguarded(function () use ($item, $empPayload) {
                return Employee::withTrashed()->updateOrCreate(
                    ['qr_code' => $item['qr_code']],
                    $empPayload
                );
            });

            if ($item['archived']) {
                if (!$employee->trashed()) {
                    $employee->delete();
                }
                continue;
            }

            if ($employee->trashed()) {
                $employee->restore();
            }

            $activeEmployees[] = $employee;

            // 4. Assign Weekly Schedules
            foreach ($item['days'] as $day) {
                $schedPayload = [
                    'start_time' => $item['start'],
                    'end_time'   => $item['end'],
                ];
                if ($hasGraceMinutesCol) {
                    $schedPayload['grace_period_minutes'] = 15;
                } elseif ($hasGraceCol) {
                    $schedPayload['grace_period'] = 15;
                }

                Schedule::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'day_of_week' => $day,
                    ],
                    $schedPayload
                );
            }
        }

        // 5. Past 6 Days of Attendance Logs
        for ($daysAgo = 6; $daysAgo >= 1; $daysAgo--) {
            $dateObj = Carbon::today()->subDays($daysAgo);
            if ($dateObj->isSunday()) {
                continue;
            }

            $dateStr = $dateObj->toDateString();

            foreach ($activeEmployees as $idx => $emp) {
                $isLate  = (($daysAgo + $idx) % 4 === 0);
                $timeIn  = Carbon::parse($dateStr . ' 08:00:00')->addMinutes($isLate ? 24 : -6);
                $timeOut = Carbon::parse($dateStr . ' 17:02:00');
                $hours   = round($timeIn->diffInMinutes($timeOut) / 60, 2);

                Attendance::updateOrCreate(
                    [
                        'employee_id' => $emp->id,
                        'date'        => $dateStr,
                    ],
                    [
                        'time_in'     => $timeIn,
                        'time_out'    => $timeOut,
                        'total_hours' => $hours,
                        'method'      => $idx % 3 === 0 ? 'pin' : 'qr',
                        'status'      => $isLate ? 'late' : 'present',
                    ]
                );
            }
        }

        // 6. Today's Live Logs
        $todayStr = Carbon::today()->toDateString();

        if (isset($activeEmployees[0])) {
            $in  = Carbon::parse($todayStr . ' 07:52:00');
            $out = Carbon::parse($todayStr . ' 17:01:00');
            Attendance::updateOrCreate(
                ['employee_id' => $activeEmployees[0]->id, 'date' => $todayStr],
                [
                    'time_in'     => $in,
                    'time_out'    => $out,
                    'total_hours' => round($in->diffInMinutes($out) / 60, 2),
                    'method'      => 'qr',
                    'status'      => 'present',
                ]
            );
        }

        if (isset($activeEmployees[1])) {
            Attendance::updateOrCreate(
                ['employee_id' => $activeEmployees[1]->id, 'date' => $todayStr],
                [
                    'time_in'     => Carbon::parse($todayStr . ' 08:28:00'),
                    'time_out'    => null,
                    'total_hours' => 0,
                    'method'      => 'pin',
                    'status'      => 'late',
                ]
            );
        }

        if (isset($activeEmployees[2])) {
            Attendance::updateOrCreate(
                ['employee_id' => $activeEmployees[2]->id, 'date' => $todayStr],
                [
                    'time_in'     => Carbon::parse($todayStr . ' 07:58:00'),
                    'time_out'    => null,
                    'total_hours' => 0,
                    'method'      => 'qr',
                    'status'      => 'present',
                ]
            );
        }

        if (isset($activeEmployees[3])) {
            $in  = Carbon::parse($todayStr . ' 06:22:00');
            $out = Carbon::parse($todayStr . ' 15:05:00');
            Attendance::updateOrCreate(
                ['employee_id' => $activeEmployees[3]->id, 'date' => $todayStr],
                [
                    'time_in'     => $in,
                    'time_out'    => $out,
                    'total_hours' => round($in->diffInMinutes($out) / 60, 2),
                    'method'      => 'qr',
                    'status'      => 'late',
                ]
            );
        }
    }
}