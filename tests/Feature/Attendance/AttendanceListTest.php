<?php

namespace Tests\Feature\Attendance;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID9-1
     */
    public function test_自分が行った勤怠情報が全て表示されている(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-01', 'clock_in' => '08:00:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '09:00:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-15', 'clock_in' => '11:30:00']);
        $this->actingAs($user);

        $response = $this->get('/attendance/list');

        $response->assertSee('08:00');
        $response->assertSee('09:00');
        $response->assertSee('11:30');
    }

    /**
     * テストケース ID9-2
     */
    public function test_勤怠一覧画面に遷移した際に現在の月が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/attendance/list')->assertSee('2026/12');
    }

    /**
     * テストケース ID9-3
     */
    public function test_前月を押下した時に表示月の前月の情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-11-05', 'clock_in' => '08:20:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '10:45:00']);
        $this->actingAs($user);

        $this->get('/attendance/list')->assertSee('?date=2026-11');

        $response = $this->get('/attendance/list?date=2026-11');

        $response->assertSee('2026/11');
        $response->assertSee('08:20');
        $response->assertDontSee('10:45');
    }

    /**
     * テストケース ID9-4
     */
    // シートの題名は「前月」だが、期待挙動に合わせて「翌月」を確認する
    public function test_翌月を押下した時に表示月の翌月の情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '10:45:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2027-01-08', 'clock_in' => '09:40:00']);
        $this->actingAs($user);

        $this->get('/attendance/list')->assertSee('?date=2027-01');

        $response = $this->get('/attendance/list?date=2027-01');

        $response->assertSee('2027/01');
        $response->assertSee('09:40');
        $response->assertDontSee('10:45');
    }

    /**
     * テストケース ID9-5
     */
    public function test_詳細を押下するとその日の勤怠詳細画面に遷移する(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10']);
        $this->actingAs($user);

        $this->get('/attendance/list')->assertSee('/attendance/'.$record->id);

        $this->get('/attendance/'.$record->id)
            ->assertOk()
            ->assertSee('12月10日');
    }
}
