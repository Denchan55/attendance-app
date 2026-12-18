<?php

namespace Tests\Feature\Attendance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Carbon;

class DateTimeTest extends TestCase
{
    use RefreshDatabase;
    /**
 * テストケース ID4-1
 */
public function test_現在の日時情報がUIと同じ形式で出力されている(): void
{
    $this->travelTo(Carbon::create(2026, 12, 17, 9, 30));
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/attendance');

    $response->assertSee('2026年12月17日(木)');
    $response->assertSee('09:30');
}
}
