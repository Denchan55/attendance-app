<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID5-1
     */
    public function test_勤務外の場合勤怠ステータスが正しく表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('勤務外');
    }

    /**
     * テストケース ID5-2
     */
    public function test_出勤中の場合勤怠ステータスが正しく表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('出勤中');
    }

    /**
     * テストケース ID5-3
     */
    public function test_休憩中の場合勤怠ステータスが正しく表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $record->breaks()->create(['break_in' => '12:00:00']);
        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('休憩中');
    }

    /**
     * テストケース ID5-4
     */
    public function test_退勤済の場合勤怠ステータスが正しく表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
        $user = User::factory()->create();
        AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('退勤済');
    }
}
