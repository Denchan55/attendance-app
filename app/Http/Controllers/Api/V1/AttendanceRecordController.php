<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttendanceRecord;
use App\Http\Resources\AttendanceRecordResource;

class AttendanceRecordController extends Controller
{
        public function index()
{
    $attendanceRecords = AttendanceRecord::with('user')
        ->latest('date')
        ->paginate(20);

    return AttendanceRecordResource::collection($attendanceRecords);
}
public function show(AttendanceRecord $attendanceRecord)
{
    $attendanceRecord->load('user', 'breaks', 'applications');

    return new AttendanceRecordResource($attendanceRecord);
}
}
