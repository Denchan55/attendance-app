<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID10-1
     */
    public function test_勤怠詳細画面の名前がログインユーザーの氏名になっている(): void
    {
        $user = User::factory()->create(['name' => 'テスト太郎']);
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance/'.$record->id)->assertSee('テスト太郎');
    }

    /**
     * テストケース ID10-2
     */
    public function test_勤怠詳細画面の日付が選択した日付になっている(): void
    {
        // 今日と違う年にして、勤怠の年が出ていることを確かめる
        $this->travelTo(Carbon::create(2025, 12, 17, 9, 0));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17']);
        $this->actingAs($user);

        $response = $this->get('/attendance/'.$record->id);

        $response->assertSee('2026年');
        $response->assertSee('12月17日');
    }

    /**
     * テストケース ID10-3
     */
    public function test_出勤・退勤にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17', 'clock_in' => '08:30:00', 'clock_out' => '17:45:00']);
        $this->actingAs($user);

        $response = $this->get('/attendance/'.$record->id);

        $response->assertSee('08:30');
        $response->assertSee('17:45');
    }

    /**
     * テストケース ID10-4
     */
    public function test_休憩にて記されている時間がログインユーザーの打刻と一致している(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17']);
        $record->breaks()->create(['break_in' => '12:00:00', 'break_out' => '12:45:00']);
        $this->actingAs($user);

        $response = $this->get('/attendance/'.$record->id);

        $response->assertSee('12:00');
        $response->assertSee('12:45');
    }
}
