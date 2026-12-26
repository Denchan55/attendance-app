<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID12-1
     */
    public function test_その日になされた全ユーザーの勤怠情報が正確に確認できる(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $userA = User::factory()->create(['name' => 'テスト太郎']);
        $userB = User::factory()->create(['name' => 'テスト次郎']);
        AttendanceRecord::factory()->create(['user_id' => $userA->id, 'date' => '2026-12-17', 'clock_in' => '08:20:00', 'clock_out' => '17:10:00']);
        AttendanceRecord::factory()->create(['user_id' => $userB->id, 'date' => '2026-12-17', 'clock_in' => '09:30:00', 'clock_out' => '18:00:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/admin/attendance/list');

        $response->assertSee('テスト太郎');
        $response->assertSee('08:20');
        $response->assertSee('17:10');
        $response->assertSee('テスト次郎');
        $response->assertSee('09:30');
        $response->assertSee('18:00');

    }

    /**
     * テストケース ID12-2
     */
    public function test_遷移した際に現在の日付が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17', 'clock_in' => '08:20:00', 'clock_out' => '17:10:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/admin/attendance/list');

        $response->assertSee('2026/12/17');
        $response->assertSee('08:20');
        $response->assertSee('17:10');

    }

    /**
     * テストケース ID12-3
     */
    public function test_前日を押下した時に前の日の勤怠情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17', 'clock_in' => '09:20:00', 'clock_out' => '18:10:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-16', 'clock_in' => '08:20:00', 'clock_out' => '17:10:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $this->get('/admin/attendance/list')->assertSee('?date=2026-12-16');
        $response = $this->get('/admin/attendance/list'.'?date=2026-12-16');

        $response->assertSee('2026/12/16');
        $response->assertSee('08:20');
        $response->assertSee('17:10');
        $response->assertDontSee('09:20');
    }

    /**
     * テストケース ID12-4
     */
    public function test_翌日を押下した時に次の日の勤怠情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-17', 'clock_in' => '09:20:00', 'clock_out' => '18:10:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-18', 'clock_in' => '08:20:00', 'clock_out' => '17:10:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $this->get('/admin/attendance/list')->assertSee('?date=2026-12-18');
        $response = $this->get('/admin/attendance/list'.'?date=2026-12-18');

        $response->assertSee('2026/12/18');
        $response->assertSee('08:20');
        $response->assertSee('17:10');
        $response->assertDontSee('09:20');
    }
}
