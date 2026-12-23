<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\AttendanceRecord;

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
     * テストケース ID17-3
     */
    public function test_存在しないIDの詳細は404のJSONを返す(): void
    {
        $response = $this->getJson('/api/v1/attendance-records/99999');

        $response->assertStatus(404)
            ->assertJson(['error' => '勤怠情報が見つかりませんでした。']);
    }
}