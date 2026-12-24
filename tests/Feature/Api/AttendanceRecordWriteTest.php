<?php

namespace Tests\Feature\Api;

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
}