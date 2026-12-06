<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'name' => 'Lập trình & Thuật toán',
                'slug' => 'lap-trinh-thuat-toan',
                'icon' => 'fa-solid fa-code',
                'gradient' => 'linear-gradient(135deg, #e65c00, #f9d423)',
            ],
            [
                'name' => 'Thiết kế Web',
                'slug' => 'thiet-ke-web',
                'icon' => 'fa-solid fa-globe',
                'gradient' => 'linear-gradient(135deg, #11998e, #38ef7d)',
            ],
            [
                'name' => 'Mạng & Hệ thống',
                'slug' => 'mang-he-thong',
                'icon' => 'fa-solid fa-network-wired',
                'gradient' => 'linear-gradient(135deg, #f5af19, #f12711)',
            ],
            [
                'name' => 'Toán & Dữ liệu',
                'slug' => 'toan-du-lieu',
                'icon' => 'fa-solid fa-chart-pie',
                'gradient' => 'linear-gradient(135deg, #654ea3, #eaafc8)',
            ],
            [
                'name' => 'Lý luận chính trị',
                'slug' => 'ly-luan-chinh-tri',
                'icon' => 'fa-solid fa-landmark',
                'gradient' => 'linear-gradient(135deg, #0f4c81, #1e3a8a)',
            ],
            [
                'name' => 'Khác',
                'slug' => 'khac',
                'icon' => 'fa-solid fa-book-open',
                'gradient' => 'linear-gradient(135deg, #1e3c72, #2a5298)',
            ],
        ];

        foreach ($items as $item) {
            Category::firstOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
