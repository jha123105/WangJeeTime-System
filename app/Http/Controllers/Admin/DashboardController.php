<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today     = Carbon::today()->toDateString();
        $todayName = Carbon::today()->format('l');
        $weekStart = Carbon::now()->startOfWeek()->toDateString();
        $weekEnd   = Carbon::now()->endOfWeek()->toDateString();

        $totalEmployees  = Employee::count();
        $presentToday    = Attendance::whereDate('date', $today)->where('status', 'present')->count();
        $lateToday       = Attendance::whereDate('date', $today)->where('status', 'late')->count();
        $weeklyHours     = round((float) Attendance::whereBetween('date', [$weekStart, $weekEnd])->sum('total_hours'), 2);

        // Q7: List of employees who are LATE today
        $lateEmployees = Attendance::with('employee')
            ->whereDate('date', $today)
            ->where('status', 'late')
            ->orderBy('time_in')
            ->get();

        // Q7: List of employees scheduled today who have NOT clocked in (ABSENT today)
        $loggedTodayIds = Attendance::whereDate('date', $today)->pluck('employee_id')->toArray();

        $absentEmployees = Employee::whereHas('schedules', function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            })
            ->whereNotIn('id', $loggedTodayIds)
            ->orderBy('full_name')
            ->get();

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
            'weeklyHours',
            'lateEmployees',
            'absentEmployees',
            'chartLabels',
            'presentTrend',
            'lateTrend'
        ));
    }
}