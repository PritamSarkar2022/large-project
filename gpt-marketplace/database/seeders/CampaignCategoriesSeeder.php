<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CampaignCategory;

class CampaignCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Data Entry', 'min_price' => 0.01, 'max_price' => 0.50],
            ['name' => 'Social Media Engagement', 'min_price' => 0.02, 'max_price' => 0.75],
            ['name' => 'App Installation', 'min_price' => 0.10, 'max_price' => 2.00],
            ['name' => 'Website Testing', 'min_price' => 0.50, 'max_price' => 5.00],
            ['name' => 'Content Writing', 'min_price' => 1.00, 'max_price' => 20.00],
            ['name' => 'Graphic Design', 'min_price' => 2.00, 'max_price' => 50.00],
            ['name' => 'Video Creation', 'min_price' => 5.00, 'max_price' => 100.00],
            ['name' => 'SEO Services', 'min_price' => 3.00, 'max_price' => 75.00],
            ['name' => 'Translation', 'min_price' => 0.50, 'max_price' => 15.00],
            ['name' => 'Virtual Assistant', 'min_price' => 1.00, 'max_price' => 25.00],
        ];

        foreach ($categories as $category) {
            CampaignCategory::firstOrCreate(
                ['name' => $category['name']],
                [
                    'min_price' => $category['min_price'],
                    'max_price' => $category['max_price'],
                    'description' => "Professional {$category['name']} services available on our marketplace.",
                    'is_active' => true
                ]
            );
        }
    }
}
