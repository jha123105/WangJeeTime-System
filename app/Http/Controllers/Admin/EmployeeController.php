<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $employees = Employee::with('user')
            ->when($search, function ($query, $search) {
                $query->where('full_name', 'like', "%{$search}%")
                      ->orWhere('position', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.employees.index', compact('employees', 'search'));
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
                'name'     => $validated['full_name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'employee',
            ]);

            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('employee-photos', 'public')
                : null;

            Employee::create([
                'user_id'        => $user->id,
                'full_name'      => $validated['full_name'],
                'position'       => $validated['position'],
                'contact_number' => $validated['contact_number'],
                'date_hired'     => $validated['date_hired'],
                'qr_code'        => Employee::generateUniqueQr(),
                'pin_code'       => Employee::generateUniquePin(),
                'photo_path'     => $photoPath,
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee added with unique QR code and 4-digit PIN.');
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'full_name'      => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email,' . $employee->user_id],
            'position'       => ['required', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'date_hired'     => ['required', 'date'],
            'photo'          => ['nullable', 'image', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated, $request, $employee) {
            $employee->user->update([
                'name'  => $validated['full_name'],
                'email' => $validated['email'],
            ]);

            if ($request->hasFile('photo')) {
                $employee->photo_path = $request->file('photo')->store('employee-photos', 'public');
            }

            $employee->update([
                'full_name'      => $validated['full_name'],
                'position'       => $validated['position'],
                'contact_number' => $validated['contact_number'],
                'date_hired'     => $validated['date_hired'],
                'photo_path'     => $employee->photo_path,
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', 'Employee profile updated successfully.');
    }

    // Archive employee & revoke login access (Soft Delete)
    public function archive(Employee $employee)
    {
        DB::transaction(function () use ($employee) {
            $employee->user->delete();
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