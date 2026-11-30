<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class EmployeePortalController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $employee = Employee::where('user_id', $user->id)->first()
            ?? Employee::where('email', $user->email)->first();

        $weeklyHours  = 0.0;
        $monthlyHours = 0.0;

        if ($employee) {
            $weekStart  = Carbon::now()->startOfWeek()->toDateString();
            $weekEnd    = Carbon::now()->endOfWeek()->toDateString();
            $monthStart = Carbon::now()->startOfMonth()->toDateString();
            $monthEnd   = Carbon::now()->endOfMonth()->toDateString();

            $weeklyHours = round((float) Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->sum('total_hours'), 2);

            $monthlyHours = round((float) Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('total_hours'), 2);
        }

        return view('employee.dashboard', compact('user', 'employee', 'weeklyHours', 'monthlyHours'));
    }
}