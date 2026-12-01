<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Services\AttendanceRuleEngine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        // Trigger Auto-Absent check for scheduled shifts whose end_time has passed
        AttendanceRuleEngine::syncTodayAutoAbsents();

        $range  = (string) $request->get('range', 'today');
        $status = (string) $request->get('status', '');
        $search = trim((string) $request->get('search', ''));
        $date   = (string) $request->get('date', '');

        $today   = Carbon::today();
        $dateCol = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';

        $query = Attendance::with(['employee' => function ($q) {
            $q->withTrashed();
        }]);

        // Date / Range Filter
        if ($date !== '') {
            $range = 'custom';
            $query->whereDate($dateCol, $date);
        } elseif ($range === 'today') {
            $query->where(function ($q) use ($today, $dateCol) {
                $q->whereDate($dateCol, $today);
                if ($dateCol !== 'created_at') {
                    $q->orWhere(function ($sub) use ($today) {
                        $sub->whereNull('time_in')
                            ->whereDate('created_at', $today);
                    });
                }
            });
        } elseif ($range === 'week') {
            $query->whereBetween($dateCol, [
                Carbon::now()->startOfWeek()->toDateString(),
                Carbon::now()->endOfWeek()->toDateString(),
            ]);
        } elseif ($range === 'month') {
            $query->whereMonth($dateCol, Carbon::now()->month)
                  ->whereYear($dateCol, Carbon::now()->year);
        }

        // Status Filter
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        // Search Filter
        if ($search !== '') {
            $term = '%' . mb_strtolower($search) . '%';
            $query->whereHas('employee', function ($eq) use ($term) {
                $eq->withTrashed()->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(full_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(qr_code) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(pin_code) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(position) LIKE ?', [$term]);
                });
            });
        }

        $attendances = $query->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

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
        $rawCode = trim((string) (
            $request->input('code')
            ?? $request->input('qr_code')
            ?? $request->input('pin_code')
            ?? $request->input('pin')
            ?? ''
        ));

        $method = strtolower(trim((string) $request->input('method', '')));

        if ($rawCode === '') {
            return $this->respond($request, false, 'Please scan a QR code or enter a 4-digit PIN.');
        }

        if ($method === '') {
            $method = (ctype_digit($rawCode) && strlen($rawCode) === 4) ? 'pin' : 'qr';
        }

        $normalizedQr = strtoupper($rawCode);

        // 1. Lookup Active Employee based on QR or 4-Digit PIN (preserving leading zeros)
        if ($method === 'pin') {
            $employee = Employee::whereRaw('TRIM(pin_code) = ?', [$rawCode])->first();
        } else {
            $employee = Employee::whereRaw('UPPER(TRIM(qr_code)) = ?', [$normalizedQr])
                ->orWhereRaw('TRIM(pin_code) = ?', [$rawCode])
                ->first();
        }

        // 2. Check Archived Employees or Invalid Code (TC-ATT-07)
        if (!$employee) {
            $archivedEmployee = Employee::onlyTrashed()
                ->where(function ($q) use ($method, $normalizedQr, $rawCode) {
                    if ($method === 'pin') {
                        $q->whereRaw('TRIM(pin_code) = ?', [$rawCode]);
                    } else {
                        $q->whereRaw('UPPER(TRIM(qr_code)) = ?', [$normalizedQr])
                          ->orWhereRaw('TRIM(pin_code) = ?', [$rawCode]);
                    }
                })
                ->first();

            if ($archivedEmployee) {
                return $this->respond(
                    $request,
                    false,
                    "Access denied: {$archivedEmployee->full_name} is archived/inactive."
                );
            }

            $label = $method === 'pin' ? "PIN ({$rawCode})" : "QR code ({$rawCode})";
            return $this->respond($request, false, "Invalid {$label}. Employee not found.");
        }

        $now             = Carbon::now();
        $today           = $now->copy()->startOfDay();
        $dateCol         = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';
        $cooldownSeconds = AttendanceRuleEngine::getSettingInt(['scan_cooldown_seconds', 'cooldown_seconds', 'scan_cooldown'], 60);
        $defaultGrace    = AttendanceRuleEngine::getSettingInt(['default_grace_period', 'grace_period_minutes', 'grace_period'], 15);

        // 3. Find Today's Latest Attendance Record
        $todayLog = Attendance::where('employee_id', $employee->id)
            ->where(function ($q) use ($today, $dateCol) {
                $q->whereDate($dateCol, $today);
                if ($dateCol !== 'created_at') {
                    $q->orWhere(function ($sub) use ($today) {
                        $sub->whereNull('time_in')
                            ->whereDate('created_at', $today);
                    });
                }
            })
            ->latest('id')
            ->first();

        $isAutoAbsentPlaceholder = $todayLog
            && strtolower((string) $todayLog->status) === 'absent'
            && is_null($todayLog->time_out)
            && (is_null($todayLog->time_in) || (float) ($todayLog->total_hours ?? 0) === 0.0);

        // 4. Duplicate Scan Cooldown Check (TC-ATT-03)
        if ($todayLog && !$isAutoAbsentPlaceholder) {
            $lastAction = !is_null($todayLog->time_out)
                ? (AttendanceRuleEngine::parseTimestamp($todayLog, 'time_out', $today) ?? $todayLog->updated_at)
                : (AttendanceRuleEngine::parseTimestamp($todayLog, 'time_in', $today) ?? $todayLog->created_at);

            if ($lastAction) {
                $elapsedSeconds = (int) abs($lastAction->diffInSeconds($now, false));

                if ($elapsedSeconds < $cooldownSeconds) {
                    $waitSeconds = max(1, $cooldownSeconds - $elapsedSeconds);
                    return $this->respond(
                        $request,
                        false,
                        "Duplicate scan blocked for {$employee->full_name}. Please wait {$waitSeconds} second(s) before scanning again."
                    );
                }
            }
        }

        // 5. Look up Today's Schedule (null if Unscheduled / Verbal agreement)
        $dayName  = $now->format('l');
        $schedule = Schedule::where('employee_id', $employee->id)
            ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayName)])
            ->first();

        // =====================================================================
        // CASE A: TIME IN
        // =====================================================================
        if (!$todayLog || $isAutoAbsentPlaceholder) {
            $eval = AttendanceRuleEngine::evaluateTimeIn($now, $schedule, $defaultGrace);

            $data = [
                'employee_id' => $employee->id,
                'time_in'     => $now,
                'time_out'    => null,
                'status'      => $eval['status'],
            ];

            if (Schema::hasColumn('attendances', 'date')) {
                $data['date'] = $today->toDateString();
            }
            if (Schema::hasColumn('attendances', 'method')) {
                $data['method'] = $method;
            } elseif (Schema::hasColumn('attendances', 'scan_method')) {
                $data['scan_method'] = $method;
            }
            if (Schema::hasColumn('attendances', 'late_minutes')) {
                $data['late_minutes'] = $eval['late_minutes'];
            }
            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $data['undertime_minutes'] = 0;
            }
            if (Schema::hasColumn('attendances', 'total_hours')) {
                $data['total_hours'] = 0;
            }

            if ($isAutoAbsentPlaceholder) {
                $todayLog->update($data);
                $attendance = $todayLog->fresh();
            } else {
                $attendance = Attendance::create($data);
            }

            $statusLabel = match (true) {
                !$eval['is_scheduled']     => 'PRESENT (Unscheduled / Verbal)',
                $eval['status'] === 'late' => "LATE ({$eval['late_minutes']} min(s) late)",
                default                    => 'PRESENT (On Time)',
            };

            return $this->respond(
                $request,
                true,
                "TIME IN recorded for {$employee->full_name} at {$now->format('h:i:s A')} — {$statusLabel}.",
                $attendance
            );
        }

        // =====================================================================
        // CASE B: TIME OUT
        // =====================================================================
        if (is_null($todayLog->time_out)) {
            $timeIn  = AttendanceRuleEngine::parseTimestamp($todayLog, 'time_in', $today) ?? $now;
            $outEval = AttendanceRuleEngine::evaluateTimeOut(
                $timeIn,
                $now,
                $schedule,
                (string) ($todayLog->status ?? 'present')
            );

            $updates = [
                'time_out' => $now,
                'status'   => $outEval['status'],
            ];

            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $updates['undertime_minutes'] = $outEval['undertime_minutes'];
            }
            if (Schema::hasColumn('attendances', 'total_hours')) {
                $updates['total_hours'] = $outEval['total_hours'];
            }

            $todayLog->update($updates);

            $statusLabel = match (true) {
                !$outEval['is_scheduled']         => "PRESENT (Unscheduled) • Worked: {$outEval['total_hours']} hrs",
                $outEval['undertime_minutes'] > 0 => "UNDERTIME ({$outEval['undertime_minutes']} min(s) early) • Worked: {$outEval['total_hours']} hrs",
                $outEval['status'] === 'late'     => "LATE • Worked: {$outEval['total_hours']} hrs",
                default                           => "PRESENT • Worked: {$outEval['total_hours']} hrs",
            };

            return $this->respond(
                $request,
                true,
                "TIME OUT recorded for {$employee->full_name} at {$now->format('h:i:s A')} — {$statusLabel}.",
                $todayLog->fresh()
            );
        }

        // =====================================================================
        // CASE C: ALREADY COMPLETED TODAY'S SHIFT
        // =====================================================================
        $inStr  = AttendanceRuleEngine::parseTimestamp($todayLog, 'time_in', $today)?->format('h:i A') ?? '—';
        $outStr = AttendanceRuleEngine::parseTimestamp($todayLog, 'time_out', $today)?->format('h:i A') ?? '—';

        return $this->respond(
            $request,
            false,
            "{$employee->full_name} has already completed today's shift (In: {$inStr}, Out: {$outStr})."
        );
    }

    public function scan(Request $request)
    {
        return $this->log($request);
    }

    public function pin(Request $request)
    {
        return $this->log($request);
    }

    public function store(Request $request)
    {
        return $this->log($request);
    }

    private function respond(Request $request, bool $success, string $message, $attendance = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'    => $success,
                'status'     => $success ? 'success' : 'error',
                'message'    => $message,
                'attendance' => $attendance,
            ], $success ? 200 : 422);
        }

        $redirectUrl = Route::has('admin.attendance')
            ? route('admin.attendance')
            : url('/admin/attendance');

        return redirect($redirectUrl)->with($success ? 'success' : 'error', $message);
    }
}