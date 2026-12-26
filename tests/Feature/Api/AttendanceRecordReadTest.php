<?php

namespace Tests\Feature\Api;

use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRecordReadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テストケース ID17-1
     */
    public function test_勤怠一覧がdataとmeta付きで取得できる(): void
    {
        AttendanceRecord::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    /**
     * テストケース ID17-2
     */
    public function test_勤怠詳細にユーザーと休憩と修正申請が含まれる(): void
    {
        $record = AttendanceRecord::factory()->create();
        $record->breaks()->create(['break_in' => '12:00:00', 'break_out' => '13:00:00']);
        $record->applications()->create([
            'new_date' => '2026-12-24',
            'new_clock_in' => '09:00:00',
            'new_clock_out' => '18:00:00',
            'comment' => '修正テスト',
        ]);

        $response = $this->getJson("/api/v1/attendance-records/{$record->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.user.id', $record->user_id)
            ->assertJsonCount(1, 'data.breaks')
            ->assertJsonCount(1, 'data.applications');
    }

    /**
     * テストケース ID17-3
     */
    public function test_存在しないIDの詳細は404のJSONを返す(): void
    {
        $response = $this->getJson('/api/v1/attendance-records/99999');

        $response->assertStatus(404)
            ->assertJson(['error' => '勤怠情報が見つかりませんでした。']);
    }
}
