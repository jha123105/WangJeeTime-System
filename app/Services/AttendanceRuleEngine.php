<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceRuleEngine
{
    /**
     * Automatically mark active employees with a scheduled shift today as 'absent'
     * once their shift end_time has passed and they have no attendance record.
     */
    public static function syncTodayAutoAbsents(): int
    {
        $now     = Carbon::now();
        $today   = $now->copy()->startOfDay();
        $dayName = $now->format('l');
        $dateCol = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';

        $scheduledToday = Schedule::with('employee')
            ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayName)])
            ->get();

        if ($scheduledToday->isEmpty()) {
            return 0;
        }

        $timeInNullable = self::isColumnNullable('attendances', 'time_in');
        $absentStatus   = self::resolveAllowedStatus('absent', 'late');
        $markedCount    = 0;

        foreach ($scheduledToday as $schedule) {
            $employee = $schedule->employee;

            if (!$employee || $employee->trashed()) {
                continue;
            }

            $shiftEnd = Carbon::parse($today->toDateString() . ' ' . $schedule->end_time);

            // Only trigger Auto-Absent after the scheduled shift end_time has passed
            if ($now->lessThanOrEqualTo($shiftEnd)) {
                continue;
            }

            $exists = Attendance::where('employee_id', $employee->id)
                ->where(function ($q) use ($today, $dateCol) {
                    $q->whereDate($dateCol, $today);
                    if ($dateCol !== 'created_at') {
                        $q->orWhere(function ($sub) use ($today) {
                            $sub->whereNull('time_in')
                                ->whereDate('created_at', $today);
                        });
                    }
                })
                ->exists();

            if ($exists) {
                continue;
            }

            $data = [
                'employee_id' => $employee->id,
                'time_in'     => $timeInNullable ? null : $shiftEnd,
                'time_out'    => null,
                'status'      => $absentStatus,
            ];

            if (Schema::hasColumn('attendances', 'date')) {
                $data['date'] = $today->toDateString();
            }
            if (Schema::hasColumn('attendances', 'method')) {
                $data['method'] = 'system';
            }
            if (Schema::hasColumn('attendances', 'late_minutes')) {
                $data['late_minutes'] = 0;
            }
            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $data['undertime_minutes'] = 0;
            }
            if (Schema::hasColumn('attendances', 'total_hours')) {
                $data['total_hours'] = 0;
            }

            Attendance::create($data);
            $markedCount++;
        }

        return $markedCount;
    }

    /**
     * Evaluate Time-In against today's schedule (if assigned) or treat as Verbal/Unscheduled.
     */
    public static function evaluateTimeIn(Carbon $timeIn, ?Schedule $schedule, int $defaultGrace = 15): array
    {
        if (!$schedule) {
            return [
                'status'       => self::resolveAllowedStatus('unscheduled', 'present'),
                'late_minutes' => 0,
                'is_scheduled' => false,
            ];
        }

        $shiftStart = Carbon::parse($timeIn->toDateString() . ' ' . $schedule->start_time);
        $graceMins  = (int) ($schedule->grace_period_minutes ?? $defaultGrace);
        $lateCutoff = $shiftStart->copy()->addMinutes($graceMins);

        if ($timeIn->greaterThan($lateCutoff)) {
            return [
                'status'       => 'late',
                'late_minutes' => max(1, (int) abs($shiftStart->diffInMinutes($timeIn))),
                'is_scheduled' => true,
            ];
        }

        return [
            'status'       => 'present',
            'late_minutes' => 0,
            'is_scheduled' => true,
        ];
    }

    /**
     * Evaluate Time-Out against today's schedule (if assigned) or compute pure worked hours.
     */
    public static function evaluateTimeOut(
        Carbon $timeIn,
        Carbon $timeOut,
        ?Schedule $schedule,
        string $arrivalStatus = 'present'
    ): array {
        $workedMinutes = max(0, (int) abs($timeIn->diffInMinutes($timeOut)));
        $totalHours    = round($workedMinutes / 60, 2);

        if (!$schedule) {
            return [
                'status'            => self::resolveAllowedStatus('unscheduled', 'present'),
                'undertime_minutes' => 0,
                'total_hours'       => $totalHours,
                'is_scheduled'      => false,
            ];
        }

        $shiftEnd = Carbon::parse($timeOut->toDateString() . ' ' . $schedule->end_time);

        if ($timeOut->lessThan($shiftEnd)) {
            $preservedArrival = strtolower($arrivalStatus) === 'late' ? 'late' : 'present';
            return [
                'status'            => self::resolveAllowedStatus('undertime', $preservedArrival),
                'undertime_minutes' => max(1, (int) abs($timeOut->diffInMinutes($shiftEnd))),
                'total_hours'       => $totalHours,
                'is_scheduled'      => true,
            ];
        }

        $preservedArrival = strtolower($arrivalStatus) === 'late' ? 'late' : 'present';

        return [
            'status'            => $preservedArrival,
            'undertime_minutes' => 0,
            'total_hours'       => $totalHours,
            'is_scheduled'      => true,
        ];
    }

    /**
     * Recalculate today's attendance log for an employee after their schedule is added, edited, or cleared.
     */
    public static function recalculateTodayForEmployee(int $employeeId): void
    {
        $today   = Carbon::today();
        $dayName = $today->format('l');
        $dateCol = Schema::hasColumn('attendances', 'date') ? 'date' : 'time_in';

        $todayLog = Attendance::where('employee_id', $employeeId)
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

        $schedule = Schedule::where('employee_id', $employeeId)
            ->whereRaw('LOWER(day_of_week) = ?', [strtolower($dayName)])
            ->first();

        if (!$todayLog) {
            if ($schedule) {
                self::syncTodayAutoAbsents();
            }
            return;
        }

        $isAutoAbsentPlaceholder = strtolower((string) $todayLog->status) === 'absent'
            && is_null($todayLog->time_out)
            && (is_null($todayLog->time_in) || (float) ($todayLog->total_hours ?? 0) === 0.0);

        if ($isAutoAbsentPlaceholder) {
            if (!$schedule) {
                $todayLog->delete();
            } else {
                $shiftEnd = Carbon::parse($today->toDateString() . ' ' . $schedule->end_time);
                if (Carbon::now()->lessThanOrEqualTo($shiftEnd)) {
                    $todayLog->delete();
                }
            }
            return;
        }

        $timeIn = self::parseTimestamp($todayLog, 'time_in', $today);
        if (!$timeIn) {
            return;
        }

        $defaultGrace = self::getSettingInt(['default_grace_period', 'grace_period_minutes', 'grace_period'], 15);
        $inEval       = self::evaluateTimeIn($timeIn, $schedule, $defaultGrace);

        $updates = [
            'status' => $inEval['status'],
        ];

        if (Schema::hasColumn('attendances', 'late_minutes')) {
            $updates['late_minutes'] = $inEval['late_minutes'];
        }

        $timeOut = self::parseTimestamp($todayLog, 'time_out', $today);
        if ($timeOut) {
            $outEval           = self::evaluateTimeOut($timeIn, $timeOut, $schedule, $inEval['status']);
            $updates['status'] = $outEval['status'];

            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $updates['undertime_minutes'] = $outEval['undertime_minutes'];
            }
            if (Schema::hasColumn('attendances', 'total_hours')) {
                $updates['total_hours'] = $outEval['total_hours'];
            }
        } else {
            if (Schema::hasColumn('attendances', 'undertime_minutes')) {
                $updates['undertime_minutes'] = 0;
            }
        }

        $todayLog->update($updates);
    }

    public static function parseTimestamp(Attendance $log, string $column, Carbon $fallbackDate): ?Carbon
    {
        $raw = $log->getRawOriginal($column);
        if (empty($raw)) {
            return null;
        }

        if (strlen(trim((string) $raw)) <= 8) {
            $datePart = $log->getRawOriginal('date') ?: $fallbackDate->toDateString();
            return Carbon::parse(trim((string) $datePart) . ' ' . trim((string) $raw));
        }

        return Carbon::parse($raw);
    }

    public static function getSettingInt(array $keys, int $default): int
    {
        if (!Schema::hasTable('settings')) {
            return $default;
        }

        if (Schema::hasColumn('settings', 'key') && Schema::hasColumn('settings', 'value')) {
            foreach ($keys as $key) {
                $row = DB::table('settings')->where('key', $key)->first();
                if ($row && is_numeric($row->value)) {
                    return (int) $row->value;
                }
            }
        }

        $firstRow = DB::table('settings')->first();
        if ($firstRow) {
            foreach ($keys as $col) {
                if (isset($firstRow->{$col}) && is_numeric($firstRow->{$col})) {
                    return (int) $firstRow->{$col};
                }
            }
        }

        return $default;
    }

    public static function resolveAllowedStatus(string $desired, string $fallback = 'present'): string
    {
        try {
            $col = DB::select("SHOW COLUMNS FROM attendances LIKE 'status'");
            if (!empty($col) && isset($col[0]->Type)) {
                $type = strtolower((string) $col[0]->Type);
                if (str_starts_with($type, 'enum(') && !str_contains($type, "'" . strtolower($desired) . "'")) {
                    return $fallback;
                }
            }
        } catch (\Throwable $e) {
            // Non-MySQL driver allows arbitrary strings
        }

        return $desired;
    }

    private static function isColumnNullable(string $table, string $column): bool
    {
        try {
            $col = DB::select("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
            if (!empty($col) && isset($col[0]->Null)) {
                return strtoupper((string) $col[0]->Null) === 'YES';
            }
        } catch (\Throwable $e) {
            // Default to nullable
        }

        return true;
    }
}