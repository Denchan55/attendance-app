<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockInTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID6-1
     */
    public function test_出勤ボタンが正しく機能する(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('出勤');

        $this->post('/attendance', ['action' => 'clock_in']);

        $this->get('/attendance')->assertSee('出勤中');
    }

    /**
     * テストケース ID6-2
     */
    public function test_出勤は一日一回のみできる(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 18, 30));
        $user = User::factory()->create();
        AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $response = $this->get('/attendance');

        $response->assertSee('退勤済');
        $response->assertDontSee('出勤');
    }

    /**
     * テストケース ID6-3
     */
    public function test_出勤時刻が勤怠一覧画面で確認できる(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/attendance', ['action' => 'clock_in']);

        $this->get('/attendance/list')->assertSee('09:30');
    }
}
