<?php

namespace Tests\Feature\Attendance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Support\Carbon;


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

    $response = $this->post('/attendance/' . $record->id, [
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

    $response = $this->post('/attendance/' . $record->id, [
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

    $response = $this->post('/attendance/' . $record->id, [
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

    $response = $this->post('/attendance/' . $record->id, [
        'new_clock_in' => '09:00',
        'new_clock_out' => '18:00',
        'new_break_in' => ['12:00'],
        'new_break_out' => ['13:00'],
        'comment' => '',
    ]);

    $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
}

}
