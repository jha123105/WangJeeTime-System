<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now       = Carbon::now();
        $today     = $now->toDateString();
        $todayName = $now->format('l');
        $weekStart = $now->copy()->startOfWeek()->toDateString();
        $weekEnd   = $now->copy()->endOfWeek()->toDateString();

        $totalEmployees = Employee::count();
        $presentToday   = Attendance::whereDate('date', $today)->where('status', 'present')->count();
        $weeklyHours    = round((float) Attendance::whereBetween('date', [$weekStart, $weekEnd])->sum('total_hours'), 2);

        // 1. LATE TODAY (Clocked in past their scheduled grace period)
        $lateEmployees = Attendance::with(['employee.schedules' => function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            }])
            ->whereDate('date', $today)
            ->where('status', 'late')
            ->orderBy('time_in')
            ->get()
            ->map(function ($log) use ($today) {
                $schedule = $log->employee?->schedules?->first();
                $log->late_display = null;

                if ($schedule && !empty($schedule->start_time) && $log->time_in) {
                    $shiftStart = Carbon::parse($today . ' ' . Carbon::parse($schedule->start_time)->format('H:i:s'));
                    $timeIn     = Carbon::parse($log->time_in);

                    if ($timeIn->gt($shiftStart)) {
                        $totalMins = (int) round($shiftStart->diffInMinutes($timeIn));

                        if ($totalMins >= 60) {
                            $hrs  = intdiv($totalMins, 60);
                            $mins = $totalMins % 60;
                            $log->late_display = $mins > 0 ? "{$hrs}h {$mins}m late" : "{$hrs}h late";
                        } else {
                            $log->late_display = "{$totalMins}m late";
                        }
                    }
                }

                return $log;
            });

        // 2. ABSENT TODAY (Scheduled today, shift start time has passed, and no Time In recorded)
        $loggedTodayIds = Attendance::whereDate('date', $today)->pluck('employee_id')->toArray();

        $absentEmployees = Employee::with(['schedules' => function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            }])
            ->whereHas('schedules', function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            })
            ->whereNotIn('id', $loggedTodayIds)
            ->orderBy('full_name')
            ->get()
            ->filter(function ($employee) use ($today, $now) {
                $schedule = $employee->schedules->first();
                if (!$schedule || empty($schedule->start_time)) {
                    return false;
                }

                $shiftStart = Carbon::parse($today . ' ' . Carbon::parse($schedule->start_time)->format('H:i:s'));
                $employee->today_schedule = $schedule;

                return $now->gte($shiftStart);
            })
            ->values();

        $lateToday   = $lateEmployees->count();
        $absentToday = $absentEmployees->count();

        // Last 7 days trend chart
        $chartLabels  = [];
        $presentTrend = [];
        $lateTrend    = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $chartLabels[]  = $day->format('M d');
            $presentTrend[] = Attendance::whereDate('date', $day->toDateString())->where('status', 'present')->count();
            $lateTrend[]    = Attendance::whereDate('date', $day->toDateString())->where('status', 'late')->count();
        }

        return view('admin.dashboard', compact(
            'totalEmployees',
            'presentToday',
            'lateToday',
            'absentToday',
            'weeklyHours',
            'lateEmployees',
            'absentEmployees',
            'chartLabels',
            'presentTrend',
            'lateTrend'
        ));
    }
}