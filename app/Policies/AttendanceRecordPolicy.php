<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AttendanceRecordPolicy
{
    public function before(User $user, string $ability): ?bool
{
    if ($user->auth) {
        return true;
    }

    return null;
}

public function update(User $user, AttendanceRecord $attendanceRecord): bool
{
    return $user->id === $attendanceRecord->user->id;
}

public function delete(User $user, AttendanceRecord $attendanceRecord): bool
{
    return $user->id === $attendanceRecord->user ->id;
}
}
