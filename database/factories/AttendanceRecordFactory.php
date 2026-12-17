<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'date' => now()->toDateString(),
        'clock_in' => '09:00:00',
        'clock_out' => null,
    ];
}

public function clockedOut(): static
{
    return $this->state(fn () => ['clock_out' => '18:00:00']);
}
}
