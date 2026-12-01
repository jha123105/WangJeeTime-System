<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $view   = $request->get('view', 'active'); // 'active' or 'archived'

        $userHasSoftDeletes = method_exists(User::class, 'bootSoftDeletes');

        $query = $view === 'archived'
            ? Employee::onlyTrashed()
            : Employee::query();

        // Include soft-deleted user record when viewing archived employees so login email still shows
        $query->with(['user' => function ($uq) use ($userHasSoftDeletes) {
            if ($userHasSoftDeletes) {
                $uq->withTrashed();
            }
        }]);

        if ($search !== '') {
            $term = '%' . mb_strtolower($search) . '%';

            $query->where(function ($q) use ($term, $userHasSoftDeletes) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(position) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(qr_code) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(pin_code) LIKE ?', [$term]);

                if (Schema::hasColumn('employees', 'contact_number')) {
                    $q->orWhereRaw('LOWER(COALESCE(contact_number, "")) LIKE ?', [$term]);
                }

                if (Schema::hasColumn('employees', 'email')) {
                    $q->orWhereRaw('LOWER(COALESCE(email, "")) LIKE ?', [$term]);
                }

                $q->orWhereHas('user', function ($uq) use ($term, $userHasSoftDeletes) {
                    if ($userHasSoftDeletes) {
                        $uq->withTrashed();
                    }
                    $uq->where(function ($sub) use ($term) {
                        $sub->whereRaw('LOWER(email) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(name) LIKE ?', [$term]);
                    });
                });
            });
        }

        $employees     = $query->orderBy('full_name')->paginate(15)->withQueryString();
        $activeCount   = Employee::count();
        $archivedCount = Employee::onlyTrashed()->count();

        return view('admin.employees.index', compact(
            'employees',
            'search',
            'view',
            'activeCount',
            'archivedCount'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name'      => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email'],
            'password'       => ['required', 'string', 'min:6'],
            'position'       => ['required', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'date_hired'     => ['required', 'date'],
            'photo'          => ['nullable', 'image', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name'     => trim($validated['full_name']),
                'email'    => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'role'     => 'employee',
            ]);

            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('employee-photos', 'public')
                : null;

            Employee::create([
                'user_id'        => $user->id,
                'full_name'      => trim($validated['full_name']),
                'position'       => trim($validated['position']),
                'contact_number' => $validated['contact_number'] ?? null,
                'date_hired'     => $validated['date_hired'],
                'qr_code'        => Employee::generateUniqueQr(),
                'pin_code'       => Employee::generateUniquePin(),
                'photo_path'     => $photoPath,
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee added with unique QR code, 4-digit PIN, and portal login.');
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'full_name'      => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email,' . $employee->user_id],
            'password'       => ['nullable', 'string', 'min:6'],
            'position'       => ['required', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'date_hired'     => ['required', 'date'],
            'photo'          => ['nullable', 'image', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated, $request, $employee) {
            if ($employee->user) {
                $userUpdates = [
                    'name'  => trim($validated['full_name']),
                    'email' => strtolower(trim($validated['email'])),
                ];
                if (!empty($validated['password'])) {
                    $userUpdates['password'] = Hash::make($validated['password']);
                }
                $employee->user->update($userUpdates);
            }

            if ($request->hasFile('photo')) {
                $employee->photo_path = $request->file('photo')->store('employee-photos', 'public');
            }

            $employee->update([
                'full_name'      => trim($validated['full_name']),
                'position'       => trim($validated['position']),
                'contact_number' => $validated['contact_number'] ?? null,
                'date_hired'     => $validated['date_hired'],
                'photo_path'     => $employee->photo_path,
            ]);
        });

        $msg = !empty($validated['password'])
            ? "Updated {$employee->full_name} and set their new login password."
            : 'Employee profile updated successfully.';

        return redirect()->route('admin.employees.index')
            ->with('success', $msg);
    }

    // Archive employee & revoke login access (Soft Delete)
    public function archive(Employee $employee)
    {
        DB::transaction(function () use ($employee) {
            if ($employee->user) {
                $employee->user->delete();
            }
            $employee->delete();
        });

        return redirect()->route('admin.employees.index')
            ->with('success', "{$employee->full_name} has been archived and login access revoked.");
    }

    // Generate Printable PDF ID Card
    public function printIdCard(Employee $employee)
    {
        $qrSvg = base64_encode(
            QrCode::format('svg')->size(150)->margin(1)->generate($employee->qr_code)
        );

        $pdf = Pdf::loadView('admin.employees.id-card-pdf', [
            'employee' => $employee,
            'qrSvg'    => $qrSvg,
        ])->setPaper([0, 0, 260, 410], 'portrait');

        return $pdf->stream("ID-Card-{$employee->qr_code}.pdf");
    }
}