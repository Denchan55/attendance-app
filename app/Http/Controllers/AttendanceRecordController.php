<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠詳細を表示する
     */
    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        if ($user->admin_status) {
            return $this->showForAdmin($id);
        }
        $record = $user->attendanceRecords()->with('breaks')->findOrFail($id);
        $application = $record->applications()
            ->with('proposalBreaks')
            ->where('approval_status', '承認待ち')
            ->first();

        if ($application) {
            $clockIn = $application->new_clock_in;
            $clockOut = $application->new_clock_out;
            $breaks = $application->proposalBreaks;
            $comment = $application->comment;
        } else {
            $clockIn = $record->clock_in;
            $clockOut = $record->clock_out;
            $breaks = $record->breaks;
            $comment = $record->comment;
        }

        $date = Carbon::parse($record->date);

        $data = [
            'id' => $record->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('n月j日'),
            'clock_in' => $clockIn ? substr($clockIn, 0, 5) : '',
            'clock_out' => $clockOut ? substr($clockOut, 0, 5) : '',
            'breaks' => $breaks->map(fn ($break) => [
                'break_in' => substr($break->break_in, 0, 5),
                'break_out' => $break->break_out ? substr($break->break_out, 0, 5) : '',
            ])->all(),
            'comment' => $comment,
            'application' => $application,
        ];

        return view('user.user-detail', [
            'user' => $user,
            'data' => $data,
        ]);

    }

    /**
     * 管理者向けの勤怠詳細(誰の勤怠でも開ける)
     */
    private function showForAdmin(int $id): View
    {
        $record = AttendanceRecord::with(['user', 'breaks'])->findOrFail($id);
        $date = Carbon::parse($record->date);

        $attendanceRecord = [
            'id' => $record->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('n月j日'),
            'clock_in' => $record->clock_in ? substr($record->clock_in, 0, 5) : '',
            'clock_out' => $record->clock_out ? substr($record->clock_out, 0, 5) : '',
            'breaks' => $record->breaks->map(fn ($break) => [
                'break_in' => substr($break->break_in, 0, 5),
                'break_out' => $break->break_out ? substr($break->break_out, 0, 5) : '',
            ])->all(),
            'comment' => $record->comment,
        ];

        return view('admin.admin-detail', [
            'user' => $record->user,
            'attendanceRecord' => $attendanceRecord,
        ]);
    }

    /**
     * 修正申請を受け付ける
     */
    public function store(AttendanceCorrectRequest $request, int $id): RedirectResponse
    {
        if ($request->user()->admin_status) {
            return $this->updateAsAdmin($request, $id);
        }

        $record = $request->user()->attendanceRecords()->findOrFail($id);

        $hasPending = $record->applications()
            ->where('approval_status', '承認待ち')
            ->exists();

        if ($hasPending) {
            return redirect('/attendance/'.$id);
        }

        $data = $request->validated();

        DB::transaction(function () use ($record, $data) {
            $application = $record->applications()->create([
                'new_date' => $record->date,
                'new_clock_in' => $data['new_clock_in'],
                'new_clock_out' => $data['new_clock_out'],
                'comment' => $data['comment'],
            ]);

            foreach ($data['new_break_in'] ?? [] as $index => $breakIn) {
                $breakOut = $data['new_break_out'][$index] ?? null;

                if ($breakIn === null && $breakOut === null) {
                    continue;
                }

                $application->proposalBreaks()->create([
                    'break_in' => $breakIn,
                    'break_out' => $breakOut,
                ]);
            }
        });

        return redirect('/attendance/'.$id);
    }

    /**
     * 管理者が勤怠を直接修正する(申請は作らない)
     */
    private function updateAsAdmin(AttendanceCorrectRequest $request, int $id): RedirectResponse
    {
        $record = AttendanceRecord::findOrFail($id);
        $validated = $request->validated();

        DB::transaction(function () use ($record, $validated) {
            $record->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
            ]);

            $record->breaks()->delete();

            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            foreach ($breakIns as $i => $breakIn) {
                if ($breakIn === null || $breakIn === '') {
                    continue;
                }

                $record->breaks()->create([
                    'break_in' => $breakIn,
                    'break_out' => $breakOuts[$i] ?? null,
                ]);
            }
        });

        return redirect('/admin/attendance/list?date='.Carbon::parse($record->date)->format('Y-m-d'));
    }
}
