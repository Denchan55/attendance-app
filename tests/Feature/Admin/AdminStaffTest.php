<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID14-1
     */
    public function test_管理者ユーザーが全一般ユーザーの氏名メールアドレスを確認できる(): void
    {
        User::factory()->create(['name' => 'テスト太郎', 'email' => 'taro@example.com']);
        User::factory()->create(['name' => 'テスト次郎', 'email' => 'jiro@example.com']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/admin/staff/list');

        $response->assertSee('テスト太郎');
        $response->assertSee('taro@example.com');
        $response->assertSee('テスト次郎');
        $response->assertSee('jiro@example.com');
    }

    /**
     * テストケース ID14-2
     */
    public function test_ユーザーの勤怠情報が正しく表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-01', 'clock_in' => '08:00:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '09:30:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-15', 'clock_in' => '11:30:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/admin/attendance/staff/'.$user->id);

        $response->assertSee('08:00');
        $response->assertSee('09:30');
        $response->assertSee('11:30');
    }

    /**
     * テストケース ID14-3
     */
    public function test_前月を押下した時に表示月の前月の情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-11-05', 'clock_in' => '08:20:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '10:45:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $this->get('/admin/attendance/staff/'.$user->id)->assertSee('?date=2026-11');

        $response = $this->get('/admin/attendance/staff/'.$user->id.'?date=2026-11');

        $response->assertSee('2026/11');
        $response->assertSee('08:20');
        $response->assertDontSee('10:45');
    }

    /**
     * テストケース ID14-4
     */
    // シートの題名は「前月」だが、期待挙動に合わせて「翌月」を確認する
    public function test_翌月を押下した時に表示月の翌月の情報が表示される(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10', 'clock_in' => '10:45:00']);
        AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2027-01-08', 'clock_in' => '09:40:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $this->get('/admin/attendance/staff/'.$user->id)->assertSee('?date=2027-01');
        $response = $this->get('/admin/attendance/staff/'.$user->id.'?date=2027-01');

        $response->assertSee('2027/01');
        $response->assertSee('09:40');
        $response->assertDontSee('10:45');
    }

    /**
     * テストケース ID14-5
     */
    public function test_詳細を押下するとその日の勤怠詳細画面に遷移する(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 17, 9, 0));
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-10']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $this->get('/admin/attendance/staff/'.$user->id)->assertSee('/attendance/'.$record->id);

        $this->get('/attendance/'.$record->id)
            ->assertOk()
            ->assertSee('12月10日');
    }
}
