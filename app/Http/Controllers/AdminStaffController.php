<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AdminStaffController extends Controller
{
    public function index()
    {
        $users = User::where('admin_status', false)->orderBy('id')->get();

        return view('admin.staff-list', [
            'users' => $users,
        ]);
    }

    public function attendance(Request $request, int $id)
{
    $user = User::where('admin_status', false)->findOrFail($id);

    $date = Carbon::parse($request->query('date', now()->format('Y-m')) . '-01');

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
}