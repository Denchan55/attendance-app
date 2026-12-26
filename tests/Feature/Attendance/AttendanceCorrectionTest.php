<?php

namespace Tests\Feature\Attendance;

use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID11-1
     */
    public function test_出勤時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $response = $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '19:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '電車遅延のため',
        ]);

        $response->assertSessionHasErrors(['new_clock_in' => '出勤時間もしくは退勤時間が不適切な値です']);
    }

    /**
     * テストケース ID11-2
     */
    public function test_休憩開始時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $response = $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['19:00'],
            'new_break_out' => ['13:00'],
            'comment' => '電車遅延のため',
        ]);

        $response->assertSessionHasErrors(['new_break_in.0' => '休憩時間が不適切な値です']);
    }

    /**
     * テストケース ID11-3
     */
    public function test_休憩終了時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $response = $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['19:00'],
            'comment' => '電車遅延のため',
        ]);

        $response->assertSessionHasErrors(['new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です']);
    }

    /**
     * テストケース ID11-4
     */
    public function test_備考欄が未入力の場合のエラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $response = $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '',
        ]);

        $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
    }

    /**
     * テストケース ID11-5
     */
    public function test_修正申請処理が実行される(): void
    {
        $user = User::factory()->create(['name' => 'テスト太郎']);
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '電車遅延のため',
        ]);

        $this->assertDatabaseHas('applications', [
            'attendance_record_id' => $record->id,
            'new_clock_in' => '09:30:00',
            'comment' => '電車遅延のため',
            'approval_status' => '承認待ち',
        ]);

        $admin = User::factory()->create(['admin_status' => true]);
        $application = Application::where('attendance_record_id', $record->id)->first();
        $this->actingAs($admin);

        $this->get('/stamp_correction_request/approve/'.$application->id)->assertSee('テスト太郎');
        $this->get('/stamp_correction_request/list')->assertSee('電車遅延のため');
    }

    /**
     * テストケース ID11-6
     */
    public function test_承認待ちにログインユーザーが行った申請が全て表示されていること(): void
    {
        $user = User::factory()->create();
        $recordA = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id, 'date' => '2026-12-10']);
        $recordB = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id, 'date' => '2026-12-11']);
        $this->actingAs($user);

        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請A',
        ]);
        $this->post('/attendance/'.$recordB->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請B',
        ]);

        $response = $this->get('/stamp_correction_request/list');

        $response->assertSee('申請A');
        $response->assertSee('申請B');
    }

    /**
     * テストケース ID11-7
     */
    public function test_承認済みに管理者が承認した修正申請が全て表示されている(): void
    {
        $user = User::factory()->create();
        $recordA = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id, 'date' => '2026-12-10']);
        $recordB = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id, 'date' => '2026-12-11']);
        $this->actingAs($user);

        $this->post('/attendance/'.$recordA->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請A',
        ]);
        $this->post('/attendance/'.$recordB->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '申請B',
        ]);
        $other = User::factory()->create();
        $otherRecord = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $other->id, 'date' => '2026-12-12']);
        $this->actingAs($other);
        $this->post('/attendance/'.$otherRecord->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '他人の申請',
        ]);

        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);
        foreach (Application::all() as $application) {
            $this->post('/stamp_correction_request/approve/'.$application->id);
        }

        $this->actingAs($user);

        $this->assertDatabaseHas('applications', ['attendance_record_id' => $recordA->id, 'approval_status' => '承認済み']);
        $this->assertDatabaseHas('applications', ['attendance_record_id' => $recordB->id, 'approval_status' => '承認済み']);

        $response = $this->get('/stamp_correction_request/list');
        $response->assertSee('申請A');
        $response->assertSee('申請B');
        $response->assertDontSee('他人の申請');
    }

    /**
     * テストケース ID11-8
     */
    public function test_各申請の詳細を押下すると勤怠詳細画面に遷移する(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:30',
            'new_clock_out' => '18:00',
            'comment' => '電車遅延のため',
        ]);
        $application = Application::where('attendance_record_id', $record->id)->first();

        $this->get('/stamp_correction_request/list')->assertSee('/application/'.$application->id);

        $this->get('/application/'.$application->id)->assertRedirect('/attendance/'.$record->id);
    }
}
