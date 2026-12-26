<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdminApplicationController extends Controller
{
    /**
     * 修正申請の詳細(承認画面)を表示する
     */
    public function show(int $id): View
    {
        $application = Application::with(['attendanceRecord.user', 'proposalBreaks'])
            ->findOrFail($id);

        return view('admin.admin-application-detail', [
            'application' => $application,
            'user' => $application->user,
        ]);
    }

    /**
     * 修正申請を承認し、勤怠に反映する
     */
    public function approve(int $id): RedirectResponse
    {
        $application = Application::with(['attendanceRecord', 'proposalBreaks'])->findOrFail($id);

        // すでに承認済みなら、何もせず、承認画面へ戻す
        if ($application->approval_status !== '承認待ち') {
            return redirect('/stamp_correction_request/approve/'.$id);
        }

        DB::transaction(function () use ($application) {
            $record = $application->attendanceRecord;

            // 1. 勤怠を、申請の内容に更新する
            $record->update([
                'clock_in' => $application->new_clock_in,
                'clock_out' => $application->new_clock_out,
                'comment' => $application->comment,
            ]);

            // 2. 休憩を、全部消して、申請の休憩で作り直す
            $record->breaks()->delete();

            foreach ($application->proposalBreaks as $break) {
                $record->breaks()->create([
                    'break_in' => $break->break_in,
                    'break_out' => $break->break_out,
                ]);
            }

            // 3. 申請を、承認済みにする
            $application->approval_status = '承認済み';
            $application->save();
        });

        return redirect('/stamp_correction_request/approve/'.$id);
    }
}
