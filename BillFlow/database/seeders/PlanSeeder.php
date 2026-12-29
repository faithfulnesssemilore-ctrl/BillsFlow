<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'price' => 500000,
                'interval' => 'monthly',
                'features' => ['max_invoices' => 50, 'max_users' => 2, 'recurring_invoices' => false],
            ],
            [
                'name' => 'Pro',
                'price' => 1500000,
                'interval' => 'monthly',
                'features' => ['max_invoices' => null, 'max_users' => 10, 'recurring_invoices' => true],
            ],
            [
                'name' => 'Enterprise',
                'price' => 5000000,
                'interval' => 'monthly',
                'features' => ['max_invoices' => null, 'max_users' => null, 'recurring_invoices' => true],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['name' => $plan['name']], $plan);
        }
    }
}

