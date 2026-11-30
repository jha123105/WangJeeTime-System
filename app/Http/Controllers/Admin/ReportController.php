<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate, $status, $period] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status)
            ->latest('date')
            ->latest('time_in')
            ->paginate(20)
            ->withQueryString();

        $summaryQuery = $this->queryLogs($startDate, $endDate, $status);

        $summary = [
            'total_logs'  => (clone $summaryQuery)->count(),
            'present'     => (clone $summaryQuery)->where('status', 'present')->count(),
            'late'        => (clone $summaryQuery)->where('status', 'late')->count(),
            'total_hours' => round((float) (clone $summaryQuery)->sum('total_hours'), 2),
        ];

        return view('admin.reports.index', compact('logs', 'startDate', 'endDate', 'status', 'period', 'summary'));
    }

    public function exportCsv(Request $request)
    {
        [$startDate, $endDate, $status] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status)
            ->orderBy('date')
            ->orderBy('time_in')
            ->get();

        $filename = "wangjeetime-attendance-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens columns and characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Employee Name', 'Position', 'Date', 'Time In', 'Time Out', 'Total Hours', 'Method', 'Status']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->employee->full_name ?? 'N/A',
                    $log->employee->position ?? 'N/A',
                    $log->date->format('Y-m-d'),
                    $log->time_in ? $log->time_in->format('h:i:s A') : '-',
                    $log->time_out ? $log->time_out->format('h:i:s A') : '-',
                    number_format((float) $log->total_hours, 2),
                    strtoupper($log->method),
                    $log->status === 'present' ? 'ON TIME' : strtoupper($log->status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        [$startDate, $endDate, $status] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status)
            ->orderBy('date')
            ->orderBy('time_in')
            ->get();

        $summary = [
            'total_logs'  => $logs->count(),
            'present'     => $logs->where('status', 'present')->count(),
            'late'        => $logs->where('status', 'late')->count(),
            'total_hours' => round((float) $logs->sum('total_hours'), 2),
        ];

        $pdf = Pdf::loadView('admin.reports.pdf', compact('logs', 'startDate', 'endDate', 'status', 'summary'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("wangjeetime-attendance-{$startDate}-to-{$endDate}.pdf");
    }

    private function resolveFilters(Request $request): array
    {
        $period = (string) ($request->input('period') ?? '');
        $status = (string) ($request->input('status') ?? '');

        if ($period === 'daily') {
            $startDate = Carbon::today()->toDateString();
            $endDate   = Carbon::today()->toDateString();
        } elseif ($period === 'weekly') {
            $startDate = Carbon::now()->startOfWeek()->toDateString();
            $endDate   = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($period === 'monthly') {
            $startDate = Carbon::now()->startOfMonth()->toDateString();
            $endDate   = Carbon::now()->endOfMonth()->toDateString();
        } else {
            $startDate = $request->input('start_date') ?: Carbon::now()->startOfMonth()->toDateString();
            $endDate   = $request->input('end_date') ?: Carbon::today()->toDateString();
        }

        return [$startDate, $endDate, $status, $period];
    }

    private function queryLogs(string $startDate, string $endDate, ?string $status = '')
    {
        return Attendance::with('employee')
            ->whereBetween('date', [$startDate, $endDate])
            ->when(in_array($status, ['present', 'late']), fn ($q) => $q->where('status', $status));
    }
}