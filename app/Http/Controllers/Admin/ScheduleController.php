<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Services\AttendanceRuleEngine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        AttendanceRuleEngine::syncTodayAutoAbsents();

        $search = trim((string) $request->get('search', ''));

        $employees = Employee::with('schedules')
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(full_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(position) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(qr_code) LIKE ?', [$term]);
                });
            })
            ->orderBy('full_name')
            ->get();

        $allEmployees = Employee::with('schedules')
            ->orderBy('full_name')
            ->get();

        $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $weekStart  = Carbon::now()->startOfWeek(Carbon::MONDAY);

        $weekDaysMeta = collect($daysOfWeek)->map(function ($day, $idx) use ($weekStart) {
            $date = $weekStart->copy()->addDays($idx);
            return [
                'name'        => $day,
                'short'       => substr($day, 0, 3),
                'date_label'  => $date->format('M d'),
                'is_today'    => $date->isToday(),
                'is_tomorrow' => $date->isTomorrow(),
                'is_sunday'   => $day === 'Sunday',
            ];
        })->values()->all();

        $todayName = Carbon::now()->format('l');
        $todayScheduledCount = $allEmployees->filter(function ($emp) use ($todayName) {
            return $emp->schedules->contains(
                fn ($s) => strtolower($s->day_of_week) === strtolower($todayName)
            );
        })->count();

        return view('admin.schedules.index', compact(
            'employees',
            'allEmployees',
            'daysOfWeek',
            'weekDaysMeta',
            'todayName',
            'todayScheduledCount',
            'search'
        ));
    }

    public function store(Request $request)
    {
        $mode        = $request->input('mode', 'daily_dispatch');
        $hasGraceCol = Schema::hasColumn('schedules', 'grace_period_minutes');

        // =====================================================================
        // MODE 1: SINGLE CELL QUICK EDIT
        // =====================================================================
        if ($mode === 'single_cell') {
            $validated = $request->validate([
                'employee_id'          => ['required', 'exists:employees,id'],
                'day_of_week'          => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
                'is_rest'              => ['nullable', 'boolean'],
                'start_time'           => ['required_unless:is_rest,1', 'nullable'],
                'end_time'             => ['required_unless:is_rest,1', 'nullable', 'after:start_time'],
                'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            ], [
                'end_time.after' => 'Shift end time must be later than start time.',
            ]);

            $employee = Employee::findOrFail($validated['employee_id']);
            $day      = $validated['day_of_week'];

            if ($request->boolean('is_rest')) {
                Schedule::where('employee_id', $employee->id)
                    ->where('day_of_week', $day)
                    ->delete();

                AttendanceRuleEngine::recalculateTodayForEmployee($employee->id);

                return $this->redirectToIndex()
                    ->with('success', "{$employee->full_name} set to Rest Day on {$day}.");
            }

            $attributes = [
                'start_time' => $validated['start_time'],
                'end_time'   => $validated['end_time'],
            ];

            if ($hasGraceCol) {
                $attributes['grace_period_minutes'] = (int) ($validated['grace_period_minutes'] ?? 15);
            }

            Schedule::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'day_of_week' => $day,
                ],
                $attributes
            );

            AttendanceRuleEngine::recalculateTodayForEmployee($employee->id);

            $startFmt = Carbon::parse($validated['start_time'])->format('g:i A');
            $endFmt   = Carbon::parse($validated['end_time'])->format('g:i A');

            return $this->redirectToIndex()
                ->with('success', "Updated {$employee->full_name}'s {$day} shift to {$startFmt} – {$endFmt}.");
        }

        // =====================================================================
        // MODE 2: PER-EMPLOYEE FULL WEEK EDITOR
        // =====================================================================
        if ($mode === 'employee_week') {
            $validated = $request->validate([
                'employee_id'          => ['required', 'exists:employees,id'],
                'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
                'week'                 => ['required', 'array'],
            ]);

            $employee  = Employee::findOrFail($validated['employee_id']);
            $graceMins = (int) ($validated['grace_period_minutes'] ?? 15);
            $daysList  = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

            foreach ($daysList as $day) {
                $dayInput = $validated['week'][$day] ?? [];
                if (!empty($dayInput['active'])) {
                    $st = $dayInput['start_time'] ?? null;
                    $et = $dayInput['end_time'] ?? null;
                    if (!$st || !$et || strtotime($et) <= strtotime($st)) {
                        return back()->with('error', "Invalid shift hours on {$day}: End time must be after start time.");
                    }
                }
            }

            DB::transaction(function () use ($employee, $validated, $daysList, $hasGraceCol, $graceMins) {
                foreach ($daysList as $day) {
                    $dayInput = $validated['week'][$day] ?? [];

                    if (!empty($dayInput['active'])) {
                        $attributes = [
                            'start_time' => $dayInput['start_time'],
                            'end_time'   => $dayInput['end_time'],
                        ];
                        if ($hasGraceCol) {
                            $attributes['grace_period_minutes'] = $graceMins;
                        }

                        Schedule::updateOrCreate(
                            [
                                'employee_id' => $employee->id,
                                'day_of_week' => $day,
                            ],
                            $attributes
                        );
                    } else {
                        Schedule::where('employee_id', $employee->id)
                            ->where('day_of_week', $day)
                            ->delete();
                    }
                }
            });

            AttendanceRuleEngine::recalculateTodayForEmployee($employee->id);

            return $this->redirectToIndex()
                ->with('success', "Saved full weekly schedule for {$employee->full_name}.");
        }

        // =====================================================================
        // MODE 3: DAILY DISPATCH / BULK ASSIGN
        // =====================================================================
        $validated = $request->validate([
            'employee_ids'         => ['required', 'array', 'min:1'],
            'employee_ids.*'       => ['exists:employees,id'],
            'days'                 => ['required', 'array', 'min:1'],
            'days.*'               => ['in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time'           => ['required'],
            'end_time'             => ['required', 'after:start_time'],
            'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'replace_unselected'   => ['nullable', 'boolean'],
        ], [
            'employee_ids.required' => 'Select at least one employee for this shift.',
            'employee_ids.min'      => 'Select at least one employee for this shift.',
            'days.required'         => 'Select at least one day.',
            'days.min'              => 'Select at least one day.',
            'end_time.after'        => 'Shift end time must be later than start time.',
        ]);

        $graceMins = (int) ($validated['grace_period_minutes'] ?? 15);

        DB::transaction(function () use ($validated, $request, $hasGraceCol, $graceMins) {
            if ($request->boolean('replace_unselected')) {
                Schedule::whereIn('day_of_week', $validated['days'])
                    ->whereNotIn('employee_id', $validated['employee_ids'])
                    ->delete();
            }

            foreach ($validated['employee_ids'] as $employeeId) {
                foreach ($validated['days'] as $day) {
                    $attributes = [
                        'start_time' => $validated['start_time'],
                        'end_time'   => $validated['end_time'],
                    ];

                    if ($hasGraceCol) {
                        $attributes['grace_period_minutes'] = $graceMins;
                    }

                    Schedule::updateOrCreate(
                        [
                            'employee_id' => $employeeId,
                            'day_of_week' => $day,
                        ],
                        $attributes
                    );
                }
            }
        });

        // Recalculate today's attendance for all active employees
        Employee::pluck('id')->each(
            fn ($empId) => AttendanceRuleEngine::recalculateTodayForEmployee((int) $empId)
        );

        $empCount = count($validated['employee_ids']);
        $dayLabel = implode(', ', $validated['days']);

        return $this->redirectToIndex()
            ->with('success', "Dispatched {$empCount} employee(s) for {$dayLabel}.");
    }

    public function copy(Request $request)
    {
        $copyMode    = $request->input('copy_mode', 'day');
        $hasGraceCol = Schema::hasColumn('schedules', 'grace_period_minutes');

        // =====================================================================
        // COPY MODE A: CLEAR WEEK OR SINGLE EMPLOYEE SCHEDULE
        // =====================================================================
        if ($copyMode === 'clear') {
            $employeeId = $request->input('employee_id');

            if ($employeeId) {
                $emp = Employee::findOrFail($employeeId);
                Schedule::where('employee_id', $emp->id)->delete();
                AttendanceRuleEngine::recalculateTodayForEmployee($emp->id);

                return $this->redirectToIndex()
                    ->with('success', "Cleared all scheduled shifts for {$emp->full_name}.");
            }

            Schedule::query()->delete();
            Employee::pluck('id')->each(
                fn ($empId) => AttendanceRuleEngine::recalculateTodayForEmployee((int) $empId)
            );

            return $this->redirectToIndex()
                ->with('success', 'All weekly shifts have been cleared for a fresh schedule.');
        }

        // =====================================================================
        // COPY MODE B: COPY ONE DAY'S CREW TO OTHER DAY(S)
        // =====================================================================
        if ($copyMode === 'day') {
            $validated = $request->validate([
                'source_day'    => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
                'target_days'   => ['required', 'array', 'min:1'],
                'target_days.*' => ['in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday', 'different:source_day'],
            ], [
                'source_day.required'  => 'Select a source day to copy from.',
                'target_days.required' => 'Select at least one target day to copy onto.',
                'target_days.min'      => 'Select at least one target day to copy onto.',
            ]);

            $sourceSlots = Schedule::where('day_of_week', $validated['source_day'])->get();

            if ($sourceSlots->isEmpty()) {
                return $this->redirectToIndex()
                    ->with('error', "No employees are scheduled on {$validated['source_day']} to copy.");
            }

            DB::transaction(function () use ($validated, $sourceSlots, $hasGraceCol) {
                foreach ($validated['target_days'] as $targetDay) {
                    Schedule::where('day_of_week', $targetDay)->delete();

                    foreach ($sourceSlots as $slot) {
                        $data = [
                            'employee_id' => $slot->employee_id,
                            'day_of_week' => $targetDay,
                            'start_time'  => $slot->start_time,
                            'end_time'    => $slot->end_time,
                        ];

                        if ($hasGraceCol) {
                            $data['grace_period_minutes'] = $slot->grace_period_minutes ?? 15;
                        }

                        Schedule::create($data);
                    }
                }
            });

            Employee::pluck('id')->each(
                fn ($empId) => AttendanceRuleEngine::recalculateTodayForEmployee((int) $empId)
            );

            $targetList = implode(', ', $validated['target_days']);

            return $this->redirectToIndex()
                ->with('success', "Copied {$validated['source_day']}'s roster ({$sourceSlots->count()} staff) to {$targetList}.");
        }

        // =====================================================================
        // COPY MODE C: COPY EMPLOYEE'S WEEKLY SCHEDULE TO OTHER EMPLOYEES
        // =====================================================================
        $validated = $request->validate([
            'source_employee_id'    => ['required', 'exists:employees,id'],
            'target_employee_ids'   => ['required', 'array', 'min:1'],
            'target_employee_ids.*' => ['exists:employees,id', 'different:source_employee_id'],
        ], [
            'source_employee_id.required'  => 'Select a source employee to copy from.',
            'target_employee_ids.required' => 'Select at least one employee to receive the copied schedule.',
            'target_employee_ids.min'      => 'Select at least one employee to receive the copied schedule.',
        ]);

        $sourceEmployee  = Employee::findOrFail($validated['source_employee_id']);
        $sourceSchedules = Schedule::where('employee_id', $sourceEmployee->id)->get();

        if ($sourceSchedules->isEmpty()) {
            return $this->redirectToIndex()
                ->with('error', "{$sourceEmployee->full_name} has no assigned shifts to copy.");
        }

        DB::transaction(function () use ($validated, $sourceSchedules, $hasGraceCol) {
            foreach ($validated['target_employee_ids'] as $targetId) {
                Schedule::where('employee_id', $targetId)->delete();

                foreach ($sourceSchedules as $slot) {
                    $data = [
                        'employee_id' => $targetId,
                        'day_of_week' => $slot->day_of_week,
                        'start_time'  => $slot->start_time,
                        'end_time'    => $slot->end_time,
                    ];

                    if ($hasGraceCol) {
                        $data['grace_period_minutes'] = $slot->grace_period_minutes ?? 15;
                    }

                    Schedule::create($data);
                }
            }
        });

        foreach ($validated['target_employee_ids'] as $targetId) {
            AttendanceRuleEngine::recalculateTodayForEmployee((int) $targetId);
        }

        $targetCount = count($validated['target_employee_ids']);

        return $this->redirectToIndex()
            ->with('success', "Copied {$sourceEmployee->full_name}'s schedule to {$targetCount} employee(s).");
    }

    public function destroy(Schedule $schedule)
    {
        $employeeId   = (int) $schedule->employee_id;
        $employeeName = $schedule->employee?->full_name ?? 'Employee';
        $dayName      = $schedule->day_of_week;

        $schedule->delete();
        AttendanceRuleEngine::recalculateTodayForEmployee($employeeId);

        return $this->redirectToIndex()
            ->with('success', "Removed {$dayName} shift for {$employeeName}.");
    }

    private function redirectToIndex()
    {
        if (Route::has('admin.schedules.index')) {
            return redirect()->route('admin.schedules.index');
        }

        if (Route::has('admin.schedules')) {
            return redirect()->route('admin.schedules');
        }

        return redirect('/admin/schedules');
    }
}