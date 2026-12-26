<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class User1AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'user1@example.com')->first();

        for ($m = 5; $m >= 1; $m--) {
            $dates = $this->weekdays(now()->startOfMonth()->subMonths($m), 15);

            foreach ($dates as $date) {
                $this->createRecord($user, $date, '09:00:00', '18:00:00');
            }
        }

        $patterns = [
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '18:00:00'],
            ['09:00:00', '20:00:00'],
            ['09:00:00', '20:00:00'],
            ['09:00:00', '20:00:00'],
            ['09:30:00', '18:00:00'],
            ['09:30:00', '18:00:00'],
            ['09:00:00', '17:00:00'],
            ['08:00:00', '21:00:00'],
        ];

        $dates = $this->weekdays(now()->startOfMonth(), 17);

        foreach ($dates as $index => $date) {
            [$clockIn, $clockOut] = $patterns[$index];
            $this->createRecord($user, $date, $clockIn, $clockOut);
        }
    }

    private function weekdays(Carbon $monthStart, int $count): array
    {
        $dates = [];

        for ($i = 0; $i < $monthStart->daysInMonth; $i++) {
            $date = $monthStart->copy()->addDays($i);

            if ($date->isWeekend()) {
                continue;
            }

            $dates[] = $date;

            if (count($dates) === $count) {
                break;
            }
        }

        return $dates;
    }

    private function createRecord(User $user, Carbon $date, string $clockIn, string $clockOut): void
    {
        $record = $user->attendanceRecords()->create([
            'date' => $date->toDateString(),
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        $record->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);
    }
}
