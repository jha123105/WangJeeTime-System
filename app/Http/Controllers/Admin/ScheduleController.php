<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ScheduleController extends Controller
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

    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        $employees = Employee::with('schedules')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('position', 'like', "%{$search}%");
                });
            })
            ->orderBy('full_name')
            ->get();

        // All active employees for Bulk Assign & Copy modals
        $allEmployees = Employee::with('schedules')->orderBy('full_name')->get();

        $defaultGrace = class_exists(Setting::class) && Schema::hasTable('settings')
            ? (int) Setting::getValue('grace_period_minutes', 15)
            : 15;

        $totalAssignedSlots = Schedule::whereIn('employee_id', $allEmployees->pluck('id'))->count();

        return view('admin.schedules.index', [
            'employees'          => $employees,
            'allEmployees'       => $allEmployees,
            'daysOfWeek'         => $this->daysOfWeek,
            'search'             => $search,
            'defaultGrace'       => $defaultGrace,
            'totalAssignedSlots' => $totalAssignedSlots,
        ]);
    }

    public function store(Request $request)
    {
        // Support clearing a single cell from the Quick Cell Editor modal
        if ($request->input('action') === 'clear') {
            $request->validate([
                'employee_ids'   => ['required', 'array', 'size:1'],
                'employee_ids.*' => ['exists:employees,id'],
                'days'           => ['required', 'array', 'size:1'],
                'days.*'         => ['in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            ]);

            Schedule::where('employee_id', $request->employee_ids[0])
                ->whereRaw('LOWER(day_of_week) = ?', [strtolower($request->days[0])])
                ->delete();

            return back()->with('success', "Rest day set for {$request->days[0]}.");
        }

        $validated = $request->validate([
            'employee_ids'         => ['required', 'array', 'min:1'],
            'employee_ids.*'       => ['exists:employees,id'],
            'days'                 => ['required', 'array', 'min:1'],
            'days.*'               => ['in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time'           => ['required', 'date_format:H:i'],
            'end_time'             => ['required', 'date_format:H:i'],
            'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
        ], [
            'employee_ids.required' => 'Select at least one employee.',
            'days.required'         => 'Select at least one day of the week.',
        ]);

        $graceValue = $validated['grace_period_minutes'] ?? 15;
        $hasGraceMinutesCol = Schema::hasColumn('schedules', 'grace_period_minutes');
        $hasGraceCol        = Schema::hasColumn('schedules', 'grace_period');

        $count = 0;

        foreach ($validated['employee_ids'] as $employeeId) {
            foreach ($validated['days'] as $day) {
                $attributes = [
                    'start_time' => $validated['start_time'],
                    'end_time'   => $validated['end_time'],
                ];

                if ($hasGraceMinutesCol) {
                    $attributes['grace_period_minutes'] = $graceValue;
                } elseif ($hasGraceCol) {
                    $attributes['grace_period'] = $graceValue;
                }

                // Remove case-variant duplicates if any exist before upserting
                Schedule::where('employee_id', $employeeId)
                    ->whereRaw('LOWER(day_of_week) = ?', [strtolower($day)])
                    ->where('day_of_week', '!=', $day)
                    ->delete();

                Schedule::updateOrCreate(
                    [
                        'employee_id' => $employeeId,
                        'day_of_week' => $day,
                    ],
                    $attributes
                );

                $count++;
            }
        }

        $empTotal = count($validated['employee_ids']);
        $dayTotal = count($validated['days']);

        return back()->with('success', "Updated {$count} shift slot(s) across {$empTotal} employee(s) and {$dayTotal} day(s).");
    }

    public function copy(Request $request)
    {
        $validated = $request->validate([
            'source_employee_id'   => ['required', 'exists:employees,id'],
            'target_employee_ids'  => ['required', 'array', 'min:1'],
            'target_employee_ids.*'=> ['exists:employees,id', 'different:source_employee_id'],
        ], [
            'source_employee_id.required'  => 'Choose an employee whose schedule you want to copy.',
            'target_employee_ids.required' => 'Select at least one employee to receive the copied schedule.',
        ]);

        $sourceSchedules = Schedule::where('employee_id', $validated['source_employee_id'])->get();

        if ($sourceSchedules->isEmpty()) {
            return back()->with('error', 'The selected source employee has no shifts assigned to copy.');
        }

        $hasGraceMinutesCol = Schema::hasColumn('schedules', 'grace_period_minutes');
        $hasGraceCol        = Schema::hasColumn('schedules', 'grace_period');

        foreach ($validated['target_employee_ids'] as $targetId) {
            Schedule::where('employee_id', $targetId)->delete();

            foreach ($sourceSchedules as $item) {
                $payload = [
                    'employee_id' => $targetId,
                    'day_of_week' => $item->day_of_week,
                    'start_time'  => $item->start_time,
                    'end_time'    => $item->end_time,
                ];

                if ($hasGraceMinutesCol) {
                    $payload['grace_period_minutes'] = $item->grace_period_minutes ?? 15;
                } elseif ($hasGraceCol) {
                    $payload['grace_period'] = $item->grace_period ?? 15;
                }

                Schedule::create($payload);
            }
        }

        $sourceName  = Employee::find($validated['source_employee_id'])->full_name ?? 'Employee';
        $targetCount = count($validated['target_employee_ids']);

        return back()->with('success', "Copied {$sourceName}'s weekly schedule to {$targetCount} employee(s).");
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'Shift removed.');
    }
}