<?php

namespace Tests\Feature\Admin;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApplicationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID15-1
     */
    public function test_承認待ちの修正申請が全て表示されている(): void
    {
        $userA = User::factory()->create(['name' => 'テスト太郎']);
        $userB = User::factory()->create(['name' => 'テスト花子']);
        $recordA = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $userA->id]);
        $recordB = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $userB->id]);

        $this->actingAs($userA);
        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請A',
        ]);

        $this->actingAs($userB);
        $this->post('/attendance/'.$recordB->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請B',
        ]);

        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/stamp_correction_request/list');

        $response->assertSee('テスト太郎');
        $response->assertSee('テスト花子');
        $response->assertSee('申請B');
        $response->assertSee('申請A');
    }

    /**
     * テストケース ID15-2
     */
    public function test_承認済みの修正申請が全て表示されている(): void
    {
        $userA = User::factory()->create(['name' => 'テスト太郎']);
        $userB = User::factory()->create(['name' => 'テスト花子']);
        $recordA = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $userA->id]);
        $recordB = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $userB->id]);

        $this->actingAs($userA);
        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請A',
        ]);

        $this->actingAs($userB);
        $this->post('/attendance/'.$recordB->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請B',
        ]);

        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        foreach (Application::all() as $application) {
            $this->post('/stamp_correction_request/approve/'.$application->id);
        }

        $response = $this->get('/stamp_correction_request/list');

        $this->assertDatabaseHas('applications', ['attendance_record_id' => $recordA->id, 'approval_status' => '承認済み']);
        $this->assertDatabaseHas('applications', ['attendance_record_id' => $recordB->id, 'approval_status' => '承認済み']);
        $response->assertSee('申請B');
        $response->assertSee('申請A');
    }

    /**
     * テストケース ID15-3
     */
    public function test_修正申請の詳細内容が正しく表示されている(): void
    {
        $userA = User::factory()->create(['name' => 'テスト太郎']);
        $recordA = AttendanceRecord::factory()->clockedOut()->create([
            'user_id' => $userA->id,
            'date' => '2025-12-10',
        ]);
        $this->actingAs($userA);
        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '17:45',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['12:30'],
            'comment' => '申請A',
        ]);

        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);
        $application = Application::where('attendance_record_id', $recordA->id)->first();

        $response = $this->get('/stamp_correction_request/approve/'.$application->id);

        $response->assertSee('テスト太郎');
        $response->assertSee('2025年');
        $response->assertSee('12月10日');
        $response->assertSee('09:30');
        $response->assertSee('17:45');
        $response->assertSee('12:00');
        $response->assertSee('12:30');
        $response->assertSee('申請A');
    }

    /**
     * テストケース ID15-4
     */
    public function test_修正申請の承認処理が正しく行われる(): void
    {
        $userA = User::factory()->create(['name' => 'テスト太郎']);
        $recordA = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $userA->id]);
        $this->actingAs($userA);
        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '17:30',
            'comment' => '申請A',
        ]);
        $application = Application::where('attendance_record_id', $recordA->id)->first();

        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);
        $this->post('/stamp_correction_request/approve/'.$application->id);

        $this->assertDatabaseHas('applications', ['id' => $application->id, 'approval_status' => '承認済み']);
        $this->assertDatabaseHas('attendance_records', ['id' => $recordA->id, 'clock_in' => '09:30:00', 'clock_out' => '17:30:00']);
    }
}
