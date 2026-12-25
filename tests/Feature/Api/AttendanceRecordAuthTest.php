<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\AttendanceRecord;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class AttendanceRecordAuthTest extends TestCase
{
        use RefreshDatabase;
    /**
     * テストケース　ID19-1
     */
    public function test_未認証の書き込みは401を返す(): void
    {
        $record = AttendanceRecord::factory()->create();

        $this->postJson('/api/v1/attendance-records',[])
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);

        $this->putJson("/api/v1/attendance-records/{$record->id}",[])
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}",[])
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }
    /**
     * テストケース ID19-1
     */

/**
     * テストケース ID19-2
     */
    public function test_自分の勤怠は更新も削除もできる(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        $record = AttendanceRecord::factory()->create(['user_id' => $user->id, 'date' => '2026-12-24']);

        $this->putJson("/api/v1/attendance-records/{$record->id}", [
            'date' => '2026-12-24',
            'clock_in' => '09:00:00',
        ])->assertStatus(200);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}")
            ->assertStatus(204);
    }

    /**
     * テストケース ID19-3
     */
    public function test_他人の勤怠は更新も削除もできない(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        $other = User::factory()->create();
        $record = AttendanceRecord::factory()->create(['user_id' => $other->id, 'date' => '2026-12-24']);

        $this->putJson("/api/v1/attendance-records/{$record->id}", [
            'date' => '2026-12-24',
            'clock_in' => '09:00:00',
        ])->assertStatus(403)
            ->assertJson(['error' => 'この操作を実行する権限がありません。']);

        $this->deleteJson("/api/v1/attendance-records/{$record->id}")
            ->assertStatus(403)
            ->assertJson(['error' => 'この操作を実行する権限がありません。']);
    }
}


