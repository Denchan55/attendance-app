<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * マイ勤怠レポート(直近6か月の労働時間・残業時間の集計と、今月の異常検知)を表示する
     *
     * @param  Request  $request  ログイン中のユーザーを取り出すためのリクエスト
     * @return View マイ勤怠レポート画面
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $from = now()->startOfMonth()->subMonths(5);
        $to = now()->endOfMonth();

        $records = $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            // 労働時間を出せないため、退勤していない勤怠は集計から除外する
            ->whereNotNull('clock_out')
            ->orderBy('date')
            ->get();

        $days = $records->map(function ($record) {
            $work = intdiv($record->totalWorkSeconds(), 60);

            return [
                'work' => $work,
                'overtime' => max(0, $work - 480),
                'month' => Carbon::parse($record->date)->format('Y-m'),
            ];
        });

        $totalWork = $days->sum('work');
        $count = $days->count();

        $summary = [
            'total_work_minutes' => $totalWork,
            'total_overtime_minutes' => $days->sum('overtime'),
            'avg_work_minutes' => $count > 0 ? intdiv($totalWork, $count) : 0,
        ];
        $monthlyTrend = $days
            ->groupBy('month')
            ->map(fn ($group, $month) => [
                'month' => $month,
                'work_minutes' => $group->sum('work'),
                'overtime_minutes' => $group->sum('overtime'),
            ])
            ->values();

        $thisMonthRecords = $records->filter(
            fn ($record) => Carbon::parse($record->date)->format('Y-m') === now()->format('Y-m')
        );

        $anomalies = [
            'late_count' => $thisMonthRecords->filter(fn ($record) => $record->clock_in > '09:00:00')->count(),
            'early_leave_count' => $thisMonthRecords->filter(fn ($record) => $record->clock_out < '18:00:00')->count(),
            'long_work_count' => $thisMonthRecords->filter(fn ($record) => $record->totalWorkSeconds() > 10 * 60 * 60)->count(),
        ];

        return view('reports.index', [
            'summary' => $summary,
            'monthly_trend' => $monthlyTrend,
            'anomalies' => $anomalies,
        ]);
    }
}
