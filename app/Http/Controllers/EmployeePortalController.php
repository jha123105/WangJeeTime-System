<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Fluent;

class EmployeePortalController extends Controller
{
    public function index()
    {
        $employee = $this->currentEmployee();
        $today    = Carbon::today();
        $dayName  = $today->format('l');
        $dateCol  = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';

        // Today's Schedule
        $todaySchedule = Schedule::where('employee_id', $employee->id)
            ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayName)])
            ->first();

        // Today's Attendance Log
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate($dateCol, $today)
            ->latest('id')
            ->first();

        // Weekly & Monthly Hours
        $weekStart  = $today->copy()->startOfWeek();
        $monthStart = $today->copy()->startOfMonth();

        $weeklyLogs = Attendance::where('employee_id', $employee->id)
            ->whereDate($dateCol, '>=', $weekStart)
            ->get();

        $monthlyLogs = Attendance::where('employee_id', $employee->id)
            ->whereDate($dateCol, '>=', $monthStart)
            ->get();

        $weeklyHours  = $this->calculateTotalHours($weeklyLogs);
        $monthlyHours = $this->calculateTotalHours($monthlyLogs);

        // Separated Late & Absent Counters (This Month)
        $lateCount = $monthlyLogs->filter(
            fn ($log) => strtolower((string) ($log->status ?? '')) === 'late' || ($log->late_minutes ?? 0) > 0
        )->count();

        $absentCount = $monthlyLogs->filter(
            fn ($log) => strtolower((string) ($log->status ?? '')) === 'absent'
        )->count();

        // Recent Attendance History
        $recentAttendances = Attendance::where('employee_id', $employee->id)
            ->orderByDesc($dateCol)
            ->orderByDesc('id')
            ->take(10)
            ->get();

        // Weekly Schedules
        $schedules = Schedule::where('employee_id', $employee->id)->get();

        return view('employee.dashboard', compact(
            'employee',
            'todaySchedule',
            'todayAttendance',
            'weeklyHours',
            'monthlyHours',
            'lateCount',
            'absentCount',
            'recentAttendances',
            'schedules'
        ));
    }

    public function schedule()
    {
        $employee          = $this->currentEmployee();
        $schedules         = Schedule::where('employee_id', $employee->id)->get();
        $assignedDaysCount = $schedules->count();
        $daysOfWeek        = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $scheduleMap       = $schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
        $weekStart         = Carbon::now()->startOfWeek();

        // Build Mon–Sun weekly roster
        $weeklyRoster = collect($daysOfWeek)->map(function ($day, $index) use ($weekStart, $scheduleMap) {
            $dateObj        = $weekStart->copy()->addDays($index);
            $slot           = $scheduleMap->get(strtolower($day));
            $startFormatted = $slot ? Carbon::parse($slot->start_time)->format('h:i A') : null;
            $endFormatted   = $slot ? Carbon::parse($slot->end_time)->format('h:i A') : null;
            $rangeFormatted = $slot ? "{$startFormatted} – {$endFormatted}" : 'Rest Day';
            $graceMins      = $slot ? (int) ($slot->grace_period_minutes ?? 15) : 0;
            $durationHours  = $slot
                ? round(Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time)) / 60, 1)
                : 0;

            return new Fluent([
                'day_name'      => $day,
                'day'           => $day,
                'short_day'     => substr($day, 0, 3),
                'date'          => $dateObj->format('M d'),
                'date_label'    => $dateObj->format('M d, Y'),
                'is_today'      => $dateObj->isToday(),
                'has_shift'     => (bool) $slot,
                'is_assigned'   => (bool) $slot,
                'is_rest'       => !$slot,
                'schedule'      => $slot,
                'start_time'    => $startFormatted,
                'end_time'      => $endFormatted,
                'shift_time'    => $rangeFormatted,
                'time_range'    => $rangeFormatted,
                'grace_period'  => $slot ? "{$graceMins} mins" : '—',
                'grace_minutes' => $graceMins,
                'hours'         => $durationHours,
                'duration'      => $slot ? number_format($durationHours, 1) . ' hrs' : '—',
                'status'        => $slot ? 'Scheduled' : 'Rest Day',
            ]);
        });

        // Find Next Upcoming Shift (Today through the next 7 days)
        $nextShift = null;
        $now       = Carbon::now();

        for ($i = 0; $i < 7; $i++) {
            $checkDate = $now->copy()->addDays($i);
            $dayKey    = strtolower($checkDate->format('l'));
            $slot      = $scheduleMap->get($dayKey);

            if ($slot) {
                $shiftStart = Carbon::parse($checkDate->toDateString() . ' ' . $slot->start_time);
                $shiftEnd   = Carbon::parse($checkDate->toDateString() . ' ' . $slot->end_time);

                if ($i === 0 && $now->greaterThan($shiftEnd)) {
                    continue;
                }

                $badge = match ($i) {
                    0       => 'Today',
                    1       => 'Tomorrow',
                    default => $checkDate->format('l'),
                };

                $timeString = $shiftStart->format('h:i A') . ' – ' . $shiftEnd->format('h:i A');

                $nextShift = new Fluent([
                    'badge'      => $badge,
                    'day'        => $checkDate->format('l, M d'),
                    'day_name'   => $checkDate->format('l'),
                    'date'       => $checkDate->format('M d, Y'),
                    'time'       => $timeString,
                    'shift_time' => $timeString,
                    'start_time' => $shiftStart->format('h:i A'),
                    'end_time'   => $shiftEnd->format('h:i A'),
                ]);
                break;
            }
        }

        return view('employee.schedule', compact(
            'employee',
            'schedules',
            'weeklyRoster',
            'assignedDaysCount',
            'nextShift',
            'daysOfWeek',
            'scheduleMap'
        ));
    }

    public function attendance(Request $request)
    {
        $employee = $this->currentEmployee();
        $dateCol  = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';
        $period   = $request->get('period', 'week'); // 'week', 'month', 'all'
        $status   = $request->get('status', 'all');  // 'all', 'on_time', 'late', 'absent', 'undertime'

        $baseQuery = Attendance::where('employee_id', $employee->id);

        if ($period === 'week') {
            $baseQuery->whereDate($dateCol, '>=', Carbon::today()->startOfWeek());
        } elseif ($period === 'month') {
            $baseQuery->whereDate($dateCol, '>=', Carbon::today()->startOfMonth());
        }

        // Summary counters for the selected period
        $periodLogs  = (clone $baseQuery)->get();
        $totalHours  = $this->calculateTotalHours($periodLogs);
        $presentDays = $periodLogs->filter(fn ($l) => strtolower((string) ($l->status ?? '')) !== 'absent')->count();
        $lateCount   = $periodLogs->filter(fn ($l) => strtolower((string) ($l->status ?? '')) === 'late' || ($l->late_minutes ?? 0) > 0)->count();
        $absentCount = $periodLogs->filter(fn ($l) => strtolower((string) ($l->status ?? '')) === 'absent')->count();
        $onTimeCount = $periodLogs->filter(function ($l) {
            $st = strtolower((string) ($l->status ?? 'on_time'));
            return $st !== 'late' && $st !== 'absent' && ($l->late_minutes ?? 0) <= 0;
        })->count();

        $summary = [
            'total_days'  => $presentDays,
            'on_time'     => $onTimeCount,
            'late'        => $lateCount,
            'absent'      => $absentCount,
            'total_hours' => number_format($totalHours, 1),
        ];

        // Apply status filter
        if ($status !== 'all') {
            $baseQuery->whereRaw('LOWER(status) = ?', [strtolower($status)]);
        }

        $attendances = $baseQuery
            ->orderByDesc($dateCol)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $logs = $attendances;

        return view('employee.attendance', compact(
            'employee',
            'attendances',
            'logs',
            'period',
            'status',
            'summary',
            'totalHours',
            'presentDays',
            'lateCount',
            'absentCount'
        ));
    }

    public function settings()
    {
        $employee = $this->currentEmployee();
        $user     = auth()->user();

        return view('employee.settings', compact('employee', 'user'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', 'Your account password has been updated successfully.');
    }

    private function currentEmployee(): Employee
    {
        $employee = Employee::where('user_id', auth()->id())->first();

        abort_if(!$employee, 403, 'No employee profile is linked to this account.');

        return $employee;
    }

    private function calculateTotalHours($logs): float
    {
        $minutes = $logs->sum(function ($log) {
            if (!empty($log->total_hours)) {
                return (float) $log->total_hours * 60;
            }
            if ($log->time_in && $log->time_out) {
                return Carbon::parse($log->time_in)->diffInMinutes(Carbon::parse($log->time_out));
            }
            return 0;
        });

        return round($minutes / 60, 2);
    }
}