<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $range  = $request->get('range', 'today');
        $status = $request->get('status', '');
        $search = $request->get('search', '');
        $date   = $request->get('date', '');

        $query = Attendance::with('employee')
            ->orderByDesc('date')
            ->orderByDesc('time_in');

        // Date Range Filtering
        if ($range === 'today') {
            $query->whereDate('date', Carbon::today());
        } elseif ($range === 'week') {
            $query->whereBetween('date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        } elseif ($range === 'month') {
            $query->whereMonth('date', Carbon::now()->month)
                  ->whereYear('date', Carbon::now()->year);
        } elseif ($range === 'custom' && $date) {
            $query->whereDate('date', $date);
        }

        // Status Filtering
        if (in_array($status, ['present', 'late'])) {
            $query->where('status', $status);
        }

        // Employee Name Search
        if (!empty($search)) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%");
            });
        }

        $attendances = $query->paginate(15)->withQueryString();

        return view('admin.attendance.index', compact(
            'attendances',
            'range',
            'status',
            'search',
            'date'
        ));
    }

    public function log(Request $request)
    {
        $request->validate([
            'method' => 'required|in:qr,pin',
            'code'   => 'required|string',
        ]);

        $method = $request->input('method');
        $code   = trim($request->input('code'));

        // Find employee by QR code or 4-digit PIN (supports either 'pin_code' or 'pin' column)
        if ($method === 'qr') {
            $employee = Employee::where('qr_code', $code)->first();
        } else {
            $pinColumn = Schema::hasColumn('employees', 'pin_code') ? 'pin_code' : 'pin';
            $employee  = Employee::where($pinColumn, $code)->first();
        }

        if (!$employee) {
            $label = $method === 'qr' ? 'QR ID' : 'PIN';
            return back()->with('error', "Invalid {$label}. No matching employee found.");
        }

        $now   = Carbon::now();
        $today = $now->toDateString();

        // Check if employee already has a log for today
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        // 1st Scan / PIN: Record Time In using today's assigned Schedule & Grace Period
        if (!$attendance) {
            $dayOfWeek = $now->format('l');

            $schedule = Schedule::where('employee_id', $employee->id)
                ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayOfWeek)])
                ->first();

            $defaultGrace = class_exists(Setting::class) && Schema::hasTable('settings')
                ? (int) Setting::getValue('grace_period_minutes', 15)
                : 15;

            if ($schedule) {
                $graceMinutes = (int) ($schedule->grace_period_minutes ?? $schedule->grace_period ?? $defaultGrace);
                $shiftStart   = Carbon::parse($today . ' ' . Carbon::parse($schedule->start_time)->format('H:i:s'));
                $graceCutoff  = $shiftStart->copy()->addMinutes($graceMinutes);

                if ($now->gt($graceCutoff)) {
                    $status      = 'late';
                    $lateMins    = (int) round($shiftStart->diffInMinutes($now));
                    $lateDisplay = $this->formatDuration($lateMins);
                    $statusLabel = "Late ({$lateDisplay}) — Shift: {$shiftStart->format('h:i A')}";
                } else {
                    $status      = 'present';
                    $statusLabel = "On Time — Shift: {$shiftStart->format('h:i A')}";
                }
            } else {
                // Allow clock-in on unscheduled/flexible days without falsely flagging as late
                $status      = 'present';
                $statusLabel = "On Time — Unscheduled ({$dayOfWeek})";
            }

            $createPayload = [
                'employee_id' => $employee->id,
                'date'        => $today,
                'time_in'     => $now,
                'method'      => $method,
                'status'      => $status,
                'total_hours' => 0,
            ];

            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $createPayload['undertime_minutes'] = 0;
            }

            Attendance::create($createPayload);

            return back()->with('success', "Time In recorded for {$employee->full_name} ({$now->format('h:i A')} • {$statusLabel}).");
        }

        // 2nd Scan / PIN: Record Time Out & Auto-Calculate Total Hours + Undertime
        if (is_null($attendance->time_out)) {
            $timeIn       = Carbon::parse($attendance->time_in);
            $workedMins   = max(0, (int) round($timeIn->diffInMinutes($now)));
            $totalHours   = round($workedMins / 60, 2);

            $dayOfWeek = $now->format('l');
            $schedule  = Schedule::where('employee_id', $employee->id)
                ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayOfWeek)])
                ->first();

            $undertimeMinutes = 0;
            if ($schedule && !empty($schedule->end_time)) {
                $shiftEnd = Carbon::parse($today . ' ' . Carbon::parse($schedule->end_time)->format('H:i:s'));
                if ($now->lt($shiftEnd)) {
                    $undertimeMinutes = (int) round($now->diffInMinutes($shiftEnd));
                }
            }

            $updatePayload = [
                'time_out'    => $now,
                'total_hours' => $totalHours,
            ];

            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $updatePayload['undertime_minutes'] = $undertimeMinutes;
            }

            $attendance->update($updatePayload);

            $undertimeNote = $undertimeMinutes > 0
                ? ' • Undertime: ' . $this->formatDuration($undertimeMinutes)
                : '';

            return back()->with('success', "Time Out recorded for {$employee->full_name} ({$now->format('h:i A')} • Total: {$totalHours} hrs{$undertimeNote}).");
        }

        // Already completed Time In and Time Out today
        return back()->with('error', "{$employee->full_name} has already timed in and timed out today.");
    }

    private function formatDuration(int $totalMinutes): string
    {
        if ($totalMinutes >= 60) {
            $hours   = intdiv($totalMinutes, 60);
            $minutes = $totalMinutes % 60;
            return $minutes > 0 ? "{$hours}h {$minutes}m" : "{$hours}h";
        }

        return "{$totalMinutes}m";
    }
}