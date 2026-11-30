<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        $query = Employee::onlyTrashed()->latest('deleted_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        $archivedEmployees = $query->paginate(15)->withQueryString();
        $archivedCount     = Employee::onlyTrashed()->count();

        return view('admin.archives.index', compact(
            'archivedEmployees',
            'archivedCount',
            'search'
        ));
    }

    public function restore($id)
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        $employee->restore();

        return back()->with('success', "{$employee->full_name} has been restored to active employees.");
    }

    public function forceDelete($id)
    {
        $employee = Employee::onlyTrashed()->findOrFail($id);
        $name     = $employee->full_name;
        $employee->forceDelete();

        return back()->with('success', "{$name} has been permanently deleted.");
    }
}