<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BreakTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID7-1
     */
    public function test_休憩ボタンが正しく機能する(): void
    {

        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('休憩入');

        $this->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee('休憩中');
    }

    /**
     * テストケース ID7-2
     */
    public function test_休憩は一日に何回でもできる(): void
    {

        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('休憩入');

        $this->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);

        $this->get('/attendance')->assertSee('休憩入');
    }

    /**
     * テストケース ID7-3
     */
    public function test_休憩戻ボタンが正しく機能する(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('休憩入');

        $this->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee('休憩戻');

        $this->post('/attendance', ['action' => 'break_out']);

        $this->get('/attendance')->assertSee('出勤中');
    }

    /**
     * テストケース ID7-4
     */
    public function test_休憩戻は一日に何回でもできる(): void
    {

        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->get('/attendance')->assertSee('休憩入');

        $this->post('/attendance', ['action' => 'break_in']);
        $this->post('/attendance', ['action' => 'break_out']);
        $this->post('/attendance', ['action' => 'break_in']);

        $this->get('/attendance')->assertSee('休憩戻');
    }

    /**
     * テストケース ID7-5
     */
    public function test_休憩時刻が勤怠一覧画面で確認できる(): void
    {
        // 休憩の長さを30分に固定するため、時刻を2回ずらす
        $this->travelTo(Carbon::create(2026, 12, 17, 12, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->post('/attendance', ['action' => 'break_in']);

        $this->travelTo(Carbon::create(2026, 12, 17, 12, 30));
        $this->post('/attendance', ['action' => 'break_out']);

        $this->get('/attendance/list')->assertSee('0:30');
    }
}
