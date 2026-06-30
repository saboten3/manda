<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Company;
use App\Models\Industry;
use App\Models\MaProject;
use App\Models\Negotiation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MandaMvpSeeder extends Seeder
{
    public function run(): void
    {
        $roleMap = collect([
            [Role::SLUG_ADMIN, '管理者'],
            [Role::SLUG_SALES_STAFF, '営業担当者'],
            [Role::SLUG_BROKER, '仲介担当者'],
            [Role::SLUG_BUYER, '買い手'],
            [Role::SLUG_SELLER, '売り手'],
            [Role::SLUG_MEMBER, '会員'],
        ])->mapWithKeys(function ($entry) {
            [$slug, $name] = $entry;
            $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
            return [$slug => $role];
        });

        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'M&A Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'role_id' => $roleMap[Role::SLUG_ADMIN]->id,
            ],
        );

        User::query()->where('email', 'admin@example.com')->update([
            'role_id' => $roleMap[Role::SLUG_ADMIN]->id,
        ]);

        User::query()
            ->whereNull('role_id')
            ->where('is_admin', false)
            ->update(['role_id' => $roleMap[Role::SLUG_MEMBER]->id]);

        collect([
            ['name' => 'IT・ソフトウェア', 'slug' => 'it-software'],
            ['name' => '製造業', 'slug' => 'manufacturing'],
            ['name' => '小売・EC', 'slug' => 'retail-ec'],
            ['name' => '医療・介護', 'slug' => 'healthcare'],
            ['name' => '建設', 'slug' => 'construction'],
            ['name' => '飲食', 'slug' => 'food-service'],
        ])->each(
            fn (array $industry) => Industry::query()->firstOrCreate(
                ['slug' => $industry['slug']],
                ['name' => $industry['name']],
            ),
        );

        collect([
            ['name' => '北海道', 'slug' => 'hokkaido'],
            ['name' => '東北', 'slug' => 'tohoku'],
            ['name' => '関東', 'slug' => 'kanto'],
            ['name' => '中部', 'slug' => 'chubu'],
            ['name' => '関西', 'slug' => 'kansai'],
            ['name' => '中国・四国', 'slug' => 'chugoku-shikoku'],
            ['name' => '九州・沖縄', 'slug' => 'kyushu-okinawa'],
        ])->each(
            fn (array $area) => Area::query()->firstOrCreate(
                ['slug' => $area['slug']],
                ['name' => $area['name']],
            ),
        );

        if (MaProject::query()->count() === 0) {
            Company::factory()
                ->count(12)
                ->has(MaProject::factory()->count(1), 'projects')
                ->create();
        }

        if (Negotiation::query()->count() === 0) {
            $admin = User::query()->where('is_admin', true)->first();
            MaProject::query()->with('company')->take(4)->get()->each(function (MaProject $project) use ($admin) {
                Negotiation::query()->create([
                    'project_id' => $project->id,
                    'seller_company_id' => $project->company_id,
                    'staff_user_id' => $admin?->id,
                    'status' => Negotiation::STATUS_INITIAL,
                    'note' => '初回コンタクト待ち',
                    'last_contacted_at' => now()->subDays(rand(0, 14)),
                ]);
            });
        }
    }
}
