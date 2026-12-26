<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID13-1
     */
    public function test_勤怠詳細画面に表示されるデータが選択したものになっている(): void
    {
        $user = User::factory()->create(['name' => 'テスト太郎']);
        $record = AttendanceRecord::factory()->create([
            'user_id' => $user->id,
            'date' => '2025-12-10',
            'clock_in' => '08:30:00',
            'clock_out' => '17:45:00',
        ]);
        $record->breaks()->create(['break_in' => '12:00:00', 'break_out' => '12:45:00']);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->get('/attendance/'.$record->id);

        $response->assertSee('テスト太郎');
        $response->assertSee('2025年');
        $response->assertSee('12月10日');
        $response->assertSee('8:30');
        $response->assertSee('17:45');
        $response->assertSee('12:00');
        $response->assertSee('12:45');
    }

    /**
     * テストケース ID13-2
     */
    public function test_出勤時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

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
     * テストケース ID13-3
     */
    public function test_休憩開始時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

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
     * テストケース ID13-4
     */
    public function test_休憩終了時間が退勤時間より後になっている場合エラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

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
     * テストケース ID13-5
     */
    public function test_備考欄が未入力の場合のエラーメッセージが表示される(): void
    {
        $user = User::factory()->create();
        $record = AttendanceRecord::factory()->clockedOut()->create(['user_id' => $user->id]);
        $admin = User::factory()->create(['admin_status' => true]);
        $this->actingAs($admin);

        $response = $this->post('/attendance/'.$record->id, [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '',
        ]);

        $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
    }
}
