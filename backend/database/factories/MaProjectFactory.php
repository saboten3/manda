<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Company;
use App\Models\Industry;
use App\Models\MaProject;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaProjectFactory extends Factory
{
    protected $model = MaProject::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'title' => fake()->randomElement([
                '地域密着型SaaS事業の譲渡案件',
                '製造業向け部品加工会社の事業承継',
                'ECブランド運営会社の株式譲渡',
                '介護関連サービス会社のM&A案件',
            ]),
            'description' => fake()->paragraphs(3, true),
            'industry_id' => Industry::query()->inRandomOrder()->value('id') ?? Industry::factory(),
            'area_id' => Area::query()->inRandomOrder()->value('id') ?? Area::factory(),
            'sales_amount' => fake()->numberBetween(30_000_000, 900_000_000),
            'profit_amount' => fake()->numberBetween(3_000_000, 120_000_000),
            'asking_price' => fake()->numberBetween(20_000_000, 600_000_000),
            'employee_count' => fake()->numberBetween(3, 120),
            'transfer_reason' => fake()->randomElement(['後継者不在', '選択と集中', '成長資金の確保']),
            'is_public' => true,
            'status' => MaProject::STATUS_PUBLISHED,
        ];
    }
}
