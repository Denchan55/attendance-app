<?php

namespace Tests\Feature\Api;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceRecordWriteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID18-1
     */
    public function test_勤怠を登録できる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-12-24',
            'clock_in' => '09:00:00',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $user->id);
        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-24',
        ]);
    }

    /**
     * テストケース ID18-2
     */
    public function test_必須項目が欠けていると422と日本語のエラーメッセージが返る(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/attendance-records', []);

        $response->assertStatus(422)
            ->assertJsonPath('errors.date.0', '勤怠日は必須です。');
    }

    /**
     * テストケース ID18-3(手順1)
     */
    public function test_勤怠を更新できる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-24']);

        $response = $this->putJson("/api/v1/attendance-records/{$record->id}", [
            'date' => '2026-12-24',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'clock_out' => '18:00:00',
        ]);
    }

    /**
     * テストケース ID18-3(手順2)
     */
    public function test_存在しないIDの更新は404を返す(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson('/api/v1/attendance-records/99999', [
            'date' => '2026-12-24',
            'clock_in' => '09:00:00',
        ]);

        $response->assertStatus(404);
    }

    /**
     * テストケース ID18-4(手順1)
     */
    public function test_勤怠を削除できる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id]);

        $response = $this->deleteJson("/api/v1/attendance-records/{$record->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('attendance_records', ['id' => $record->id]);
    }

    /**
     * テストケース ID18-4(手順2)
     */
    public function test_存在しないIDの削除は404を返す(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson('/api/v1/attendance-records/99999');

        $response->assertStatus(404);
    }
}
