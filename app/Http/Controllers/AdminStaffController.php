<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportAttendanceRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStaffController extends Controller
{
    /**
     * 一般ユーザーの一覧を表示する
     */
    public function index(): View
    {
        $users = User::where('admin_status', false)->orderBy('id')->get();

        return view('admin.staff-list', [
            'users' => $users,
        ]);
    }

    public function attendance(Request $request, int $id): View
    {
        $user = User::where('admin_status', false)->findOrFail($id);

        $date = Carbon::parse($request->query('date', now()->format('Y-m')).'-01');

        $formattedAttendanceRecords = $this->monthlyRows($user, $date);

        return view('admin.staff-attendance-list', [
            'user' => $user,
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
            'date' => $date,
            'nextMonth' => $date->copy()->addMonth()->format('Y-m'),
            'previousMonth' => $date->copy()->subMonth()->format('Y-m'),
        ]);
    }

    /**
     * 指定した月の、1日ごとの勤怠を、画面表示用の配列にして返す(勤怠のない日は、空欄)
     *
     * @param  User  $user  対象のスタッフ
     * @param  Carbon  $date  対象の月(月初)
     * @return array<int, array<string, mixed>>
     */
    private function monthlyRows(User $user, Carbon $date): array
    {
        $records = $user->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()])
            ->get()
            ->keyBy('date');

        $formattedAttendanceRecords = [];

        for ($i = 0; $i < $date->daysInMonth; $i++) {
            $day = $date->copy()->addDays($i);
            $record = $records->get($day->toDateString());
            $isFinished = $record && $record->clock_out;

            $formattedAttendanceRecords[] = [
                'id' => $record ? $record->id : null,
                'date' => $day->locale('ja')->isoFormat('MM/DD(ddd)'),
                'clock_in' => $record ? substr($record->clock_in, 0, 5) : '',
                'clock_out' => $isFinished ? substr($record->clock_out, 0, 5) : '',
                'total_break_time' => $record ? gmdate('H:i:s', $record->totalBreakSeconds()) : '',
                'total_time' => $isFinished ? gmdate('H:i:s', $record->totalWorkSeconds()) : '',
            ];
        }

        return $formattedAttendanceRecords;
    }

    /**
     * スタッフ1人の、指定した月の勤怠を、CSV としてダウンロードさせる。
     *
     * 先頭に BOM を付けて、Excel での文字化けを防ぐ。
     */
    public function export(ExportAttendanceRequest $request): StreamedResponse
    {
        $user = User::where('admin_status', false)->findOrFail($request->input('user_id'));
        $yearMonth = $request->input('year_month');
        $date = Carbon::parse($yearMonth.'-01');
        $rows = $this->monthlyRows($user, $date);
        $filename = 'attendance_'.$user->id.'_'.$yearMonth.'.csv';

        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'w');

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['日付', '出勤', '退勤', '休憩', '合計']);

            foreach ($rows as $row) {
                fputcsv($stream, [
                    $row['date'],
                    $row['clock_in'],
                    $row['clock_out'],
                    $row['total_break_time'] ? Carbon::parse($row['total_break_time'])->format('G:i') : '',
                    $row['total_time'] ? Carbon::parse($row['total_time'])->format('G:i') : '',
                ]);
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
