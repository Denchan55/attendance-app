<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $from = now()->startOfMonth()->subMonths(7);
        $to = now()->endOfMonth();

        $records = $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('clock_out')
            ->get();

        $days = $records->map(function ($record) {
            $work = intdiv($record->totalWorkSeconds(), 60);

            return [
                'work' => $work,
                'overtime' => max(0, $work - 480),
            ];
        });

        $totalWork = $days->sum('work');
        $count = $days->count();

        $summary = [
            'total_work_minutes' => $totalWork,
            'total_overtime_minutes' => $days->sum('overtime'),
            'avg_work_minutes' => $count > 0 ? intdiv($totalWork, $count) : 0,
        ];

        dd($summary);
    }
}