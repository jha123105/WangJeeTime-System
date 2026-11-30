<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class EmployeePortalController extends Controller
{
    private array $daysOfWeek = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday',
    ];

    public function index()
    {
        $user     = Auth::user();
        $employee = $this->resolveEmployee($user);

        $weeklyHours     = 0.0;
        $monthlyHours    = 0.0;
        $nextShift       = null;
        $todayAttendance = null;
        $recentLogs      = collect();

        if ($employee) {
            $now        = Carbon::now();
            $today      = $now->toDateString();
            $weekStart  = $now->copy()->startOfWeek()->toDateString();
            $weekEnd    = $now->copy()->endOfWeek()->toDateString();
            $monthStart = $now->copy()->startOfMonth()->toDateString();
            $monthEnd   = $now->copy()->endOfMonth()->toDateString();

            $weeklyHours = round((float) Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->sum('total_hours'), 2);

            $monthlyHours = round((float) Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('total_hours'), 2);

            $todayAttendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->first();

            $recentLogs = Attendance::where('employee_id', $employee->id)
                ->orderByDesc('date')
                ->orderByDesc('time_in')
                ->limit(3)
                ->get();

            $nextShift = $this->findNextShift($employee->id, $now);
        }

        return view('employee.dashboard', compact(
            'user',
            'employee',
            'weeklyHours',
            'monthlyHours',
            'nextShift',
            'todayAttendance',
            'recentLogs'
        ));
    }

    public function schedule()
    {
        $user         = Auth::user();
        $employee     = $this->resolveEmployee($user);
        $now          = Carbon::now();
        $todayName    = $now->format('l');
        $defaultGrace = $this->getDefaultGrace();

        $schedulesByDay = collect();
        $nextShift      = null;

        if ($employee) {
            $schedulesByDay = Schedule::where('employee_id', $employee->id)
                ->get()
                ->keyBy(fn ($s) => strtolower($s->day_of_week));

            $nextShift = $this->findNextShift($employee->id, $now);
        }

        $weekStart = $now->copy()->startOfWeek();
        $weeklyRoster = collect($this->daysOfWeek)->map(function ($day, $index) use ($schedulesByDay, $weekStart, $todayName, $defaultGrace) {
            $dateObj = $weekStart->copy()->addDays($index);
            $shift   = $schedulesByDay->get(strtolower($day));

            return [
                'day_name'        => $day,
                'short_day'       => substr($day, 0, 3),
                'date_formatted'  => $dateObj->format('M d, Y'),
                'is_today'        => strtolower($day) === strtolower($todayName),
                'has_shift'       => (bool) $shift,
                'start_formatted' => $shift ? Carbon::parse($shift->start_time)->format('h:i A') : null,
                'end_formatted'   => $shift ? Carbon::parse($shift->end_time)->format('h:i A') : null,
                'grace_minutes'   => $shift ? (int) ($shift->grace_period_minutes ?? $shift->grace_period ?? $defaultGrace) : null,
            ];
        });

        $assignedDaysCount = $weeklyRoster->where('has_shift', true)->count();

        return view('employee.schedule', compact(
            'user',
            'employee',
            'weeklyRoster',
            'assignedDaysCount',
            'nextShift'
        ));
    }

    public function attendance(Request $request)
    {
        $user     = Auth::user();
        $employee = $this->resolveEmployee($user);
        $period   = $request->get('period', 'month');
        $status   = $request->get('status', '');

        $summary = [
            'total_days'  => 0,
            'on_time'     => 0,
            'late'        => 0,
            'total_hours' => 0.0,
        ];

        if (!$employee) {
            $logs = Attendance::whereRaw('1 = 0')->paginate(15);
            return view('employee.attendance', compact('user', 'employee', 'logs', 'period', 'status', 'summary'));
        }

        $baseQuery = Attendance::where('employee_id', $employee->id);

        if ($period === 'week') {
            $baseQuery->whereBetween('date', [
                Carbon::now()->startOfWeek()->toDateString(),
                Carbon::now()->endOfWeek()->toDateString(),
            ]);
        } elseif ($period === 'month') {
            $baseQuery->whereBetween('date', [
                Carbon::now()->startOfMonth()->toDateString(),
                Carbon::now()->endOfMonth()->toDateString(),
            ]);
        }

        if (in_array($status, ['present', 'late'], true)) {
            $baseQuery->where('status', $status);
        }

        $summary = [
            'total_days'  => (clone $baseQuery)->count(),
            'on_time'     => (clone $baseQuery)->where('status', 'present')->count(),
            'late'        => (clone $baseQuery)->where('status', 'late')->count(),
            'total_hours' => round((float) (clone $baseQuery)->sum('total_hours'), 2),
        ];

        $logs = (clone $baseQuery)
            ->orderByDesc('date')
            ->orderByDesc('time_in')
            ->paginate(15)
            ->withQueryString();

        return view('employee.attendance', compact(
            'user',
            'employee',
            'logs',
            'period',
            'status',
            'summary'
        ));
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->with('error', 'Your current password is incorrect.');
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    private function findNextShift(int $employeeId, Carbon $now): ?array
    {
        $schedules = Schedule::where('employee_id', $employeeId)
            ->get()
            ->keyBy(fn ($s) => strtolower($s->day_of_week));

        if ($schedules->isEmpty()) {
            return null;
        }

        $defaultGrace = $this->getDefaultGrace();

        for ($offset = 0; $offset <= 7; $offset++) {
            $candidate = $now->copy()->addDays($offset);
            $dayKey    = strtolower($candidate->format('l'));
            $shift     = $schedules->get($dayKey);

            if (!$shift || empty($shift->start_time) || empty($shift->end_time)) {
                continue;
            }

            $shiftEnd = Carbon::parse($candidate->toDateString() . ' ' . Carbon::parse($shift->end_time)->format('H:i:s'));

            // If checking today and today's shift already ended, keep looking for the next day's shift
            if ($offset === 0 && $now->gte($shiftEnd)) {
                continue;
            }

            $badge = match ($offset) {
                0       => 'Today',
                1       => 'Tomorrow',
                default => 'Upcoming',
            };

            return [
                'badge'           => $badge,
                'day_name'        => $candidate->format('l'),
                'date_formatted'  => $candidate->format('M d, Y'),
                'start_formatted' => Carbon::parse($shift->start_time)->format('h:i A'),
                'end_formatted'   => Carbon::parse($shift->end_time)->format('h:i A'),
                'grace_minutes'   => (int) ($shift->grace_period_minutes ?? $shift->grace_period ?? $defaultGrace),
            ];
        }

        return null;
    }

    private function resolveEmployee($user): ?Employee
    {
        if (!$user) {
            return null;
        }

        if (Schema::hasColumn('employees', 'user_id')) {
            $byUserId = Employee::where('user_id', $user->id)->first();
            if ($byUserId) {
                return $byUserId;
            }
        }

        if (Schema::hasColumn('employees', 'email') && !empty($user->email)) {
            $byEmail = Employee::where('email', $user->email)->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        return Employee::where('full_name', $user->name)->first();
    }

    private function getDefaultGrace(): int
    {
        if (class_exists(Setting::class) && Schema::hasTable('settings')) {
            return (int) Setting::getValue('grace_period_minutes', 15);
        }

        return 15;
    }
}