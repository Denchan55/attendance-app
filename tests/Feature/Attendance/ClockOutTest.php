<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockOutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID8-1
     */
    public function test_退勤ボタンが正しく機能する(): void
    {
        // シートの「勤務中」は、機能要件の「出勤中」に合わせる
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('出勤中');

        $this->post('/attendance', ['action' => 'clock_out']);

        $this->get('/attendance')->assertSee('退勤');
    }

    /**
     * テストケース ID8-2
     */
    public function test_退勤時刻が勤怠一覧画面で確認できる(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/attendance', ['action' => 'clock_in']);

        $this->travelTo(Carbon::create(2026, 12, 17, 18, 0));
        $this->post('/attendance', ['action' => 'clock_out']);

        $this->get('/attendance/list')->assertSee('18:00');
    }
}
