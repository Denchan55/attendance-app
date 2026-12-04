<?php

namespace App\Http\Controllers;

use App\Models\Application;

class AdminApplicationController extends Controller
{
    /**
     * 修正申請の詳細(承認画面)を表示する
     */
    public function show(int $id)
    {
        $application = Application::with(['attendanceRecord.user', 'proposalBreaks'])
            ->findOrFail($id);

        return view('admin.admin-application-detail', [
            'application' => $application,
            'user' => $application->user,
        ]);
    }
}