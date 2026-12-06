<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Two fictional faculties. Every person and address here is made up; emails use example.test.
 */
class DemoSeeder extends Seeder
{
    private const FACULTIES = [
        'computing' => [
            'name' => 'Faculty of Computing',
            'buildings' => ['Block A', 'Block B', 'Innovation Annex'],
        ],
        'engineering' => [
            'name' => 'Faculty of Engineering',
            'buildings' => ['Block E1', 'Block E2', 'Workshop Wing'],
        ],
    ];

    private const HOURS = [
        'room' => ['08:00:00', '18:00:00', 40],
        'lab' => ['08:00:00', '20:00:00', 30],
        'hall' => ['08:00:00', '22:00:00', 300],
        'court' => ['07:00:00', '23:00:00', 20],
    ];

    private const PURPOSES = [
        'Tutorial', 'Lab session', 'Club meeting', 'Seminar', 'Project review', 'Exam briefing',
        'Guest lecture', 'Thesis defence', 'Study group', 'Society AGM', 'Workshop', 'Training',
    ];

    public function run(): void
    {
        mt_srand(2026);
        fake()->seed(2026);

        $password = Hash::make('password');

        foreach (self::FACULTIES as $slug => $faculty) {
            $tenant = Tenant::create(['name' => $faculty['name'], 'domain' => "{$slug}.example.test"]);

            $users = $this->users($tenant, $slug, $password);
            $facilities = $this->facilities($tenant, $faculty['buildings']);
            $this->bookings($tenant, $facilities, $users);
        }
    }

    /**
     * @return array<int, User>
     */
    private function users(Tenant $tenant, string $slug, string $password): array
    {
        $users = [];
        $named = [
            ['admin', 'admin', 'Nurul Aina (Admin)'],
            ['staff', 'staff', 'Dr. Farid Hakim'],
            ['student', 'student', 'Mei Ling Tan'],
        ];

        foreach ($named as [$local, $role, $name]) {
            $users[] = User::create([
                'tenant_id' => $tenant->id, 'name' => $name, 'email' => "{$local}@{$slug}.example.test",
                'password' => $password, 'role' => $role,
            ]);
        }

        for ($i = 4; $i <= 30; $i++) {
            $name = fake()->firstName().' '.fake()->lastName();
            $users[] = User::create([
                'tenant_id' => $tenant->id,
                'name' => $name,
                'email' => Str::slug($name, '.').".{$i}@{$slug}.example.test",
                'password' => $password,
                'role' => $i <= 10 ? 'staff' : 'student',
            ]);
        }

        return $users;
    }

    /**
     * @param  array<int, string>  $buildingNames
     * @return array<int, Facility>
     */
    private function facilities(Tenant $tenant, array $buildingNames): array
    {
        $facilities = [];
        $types = ['room', 'room', 'room', 'room', 'room', 'room', 'room', 'room', 'room', 'room',
            'lab', 'lab', 'lab', 'lab', 'lab', 'lab', 'hall', 'hall', 'court', 'court'];

        foreach ($buildingNames as $b => $buildingName) {
            $building = Building::create(['tenant_id' => $tenant->id, 'name' => $buildingName]);
            $prefix = strtoupper(substr(str_replace('Block ', '', $buildingName), 0, 2));

            foreach ($types as $n => $type) {
                [$opens, $closes, $capacity] = self::HOURS[$type];
                $facilities[] = Facility::create([
                    'tenant_id' => $tenant->id,
                    'building_id' => $building->id,
                    'name' => match ($type) {
                        'room' => sprintf('Room %s-%d%02d', $prefix, $b + 1, $n + 1),
                        'lab' => sprintf('Lab %s-%d', $prefix, $n - 9),
                        'hall' => sprintf('%s Hall %d', $buildingName, $n - 15),
                        'court' => sprintf('%s Court %d', $buildingName, $n - 17),
                    },
                    'type' => $type,
                    'capacity' => $capacity,
                    'opens_at' => $opens,
                    'closes_at' => $closes,
                ]);
            }
        }

        return $facilities;
    }

    /**
     * 2,000 non-overlapping weekday bookings over eight weeks: four back, four ahead.
     *
     * @param  array<int, Facility>  $facilities
     * @param  array<int, User>  $users
     */
    private function bookings(Tenant $tenant, array $facilities, array $users): void
    {
        $first = CarbonImmutable::today()->startOfWeek()->subWeeks(4);
        $days = [];
        for ($d = 0; $d < 56; $d++) {
            $day = $first->addDays($d);
            if (! $day->isWeekend()) {
                $days[] = $day;
            }
        }

        $admin = $users[0];
        $taken = [];
        $rows = [];
        $now = now();

        while (count($rows) < 2000) {
            $facility = $facilities[array_rand($facilities)];
            $day = $days[array_rand($days)];
            $open = (int) substr($facility->opens_at, 0, 2);
            $close = (int) substr($facility->closes_at, 0, 2);
            $length = mt_rand(1, 2);
            $hour = mt_rand($open, $close - $length);

            $key = $facility->id.'-'.$day->toDateString();
            $slots = range($hour, $hour + $length - 1);
            if (array_intersect($slots, $taken[$key] ?? []) !== []) {
                continue;
            }
            $taken[$key] = array_merge($taken[$key] ?? [], $slots);

            $starts = $day->setTime($hour, 0);
            $status = $starts->isPast()
                ? (mt_rand(1, 10) === 1 ? 'cancelled' : 'approved')
                : (mt_rand(1, 5) === 1 ? 'pending' : 'approved');

            $rows[] = [
                'uuid' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'facility_id' => $facility->id,
                'user_id' => $users[array_rand($users)]->id,
                'starts_at' => $starts,
                'ends_at' => $starts->addHours($length),
                'purpose' => self::PURPOSES[array_rand(self::PURPOSES)],
                'attendees' => mt_rand(2, min(40, $facility->capacity)),
                'status' => $status,
                'approved_by' => $status === 'approved' ? $admin->id : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('bookings')->insert($chunk);
        }
    }
}
