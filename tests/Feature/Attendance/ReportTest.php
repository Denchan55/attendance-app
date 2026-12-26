<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID20-1
     */
    public function test_ゲストはレポートにアクセスできない(): void
    {
        $response = $this->get('/attendance/report');

        $response->assertRedirect('/login');
    }

    /**
     * テストケース ID20-2
     */
    public function test_認証ユーザーの統計情報が正しく計算される(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->addDay()->toDateString(),
            'clock_in' => '10:00:00',
            'clock_out' => '17:00:00',
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'clock_in' => '08:00:00',
            'clock_out' => '20:00:00',
        ]);

        $response = $this->actingAs($user)->get('/attendance/report');

        $response->assertStatus(200)
            ->assertViewHas('summary', [
                'total_work_minutes' => 1680,
                'total_overtime_minutes' => 300,
                'avg_work_minutes' => 560,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 1,
                'early_leave_count' => 1,
                'long_work_count' => 1,
            ])
            ->assertViewHas('monthly_trend', fn ($trend) => $trend->toArray() === [[
                'month' => now()->format('Y-m'),
                'work_minutes' => 1680,
                'overtime_minutes' => 300,
            ]]);
    }

    /**
     * テストケース ID20-3
     */
    public function test_勤怠記録がないユーザーでも安全に処理される(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance/report');

        $response->assertStatus(200)
            ->assertViewHas('summary', [
                'total_work_minutes' => 0,
                'total_overtime_minutes' => 0,
                'avg_work_minutes' => 0,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 0,
                'early_leave_count' => 0,
                'long_work_count' => 0,
            ])
            ->assertViewHas('monthly_trend', fn ($trend) => $trend->isEmpty());
    }
}
