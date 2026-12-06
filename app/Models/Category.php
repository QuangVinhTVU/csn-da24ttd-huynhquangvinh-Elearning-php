<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'icon', 'gradient'])]
class Category extends Model
{
    protected $table = 'danh_muc';

    public const ICON_OPTIONS = [
        'fa-solid fa-code' => 'Lập trình',
        'fa-solid fa-globe' => 'Web / Mạng',
        'fa-solid fa-network-wired' => 'Hệ thống',
        'fa-solid fa-chart-pie' => 'Dữ liệu / Toán',
        'fa-solid fa-landmark' => 'Lý luận / Đại cương',
        'fa-solid fa-book-open' => 'Sách / Chung',
    ];

    public const GRADIENT_OPTIONS = [
        'linear-gradient(135deg, #e65c00, #f9d423)' => 'Cam vàng',
        'linear-gradient(135deg, #11998e, #38ef7d)' => 'Xanh ngọc',
        'linear-gradient(135deg, #f5af19, #f12711)' => 'Đỏ cam',
        'linear-gradient(135deg, #654ea3, #eaafc8)' => 'Tím pastel',
        'linear-gradient(135deg, #0f4c81, #1e3a8a)' => 'Xanh dương đậm',
        'linear-gradient(135deg, #1e3c72, #2a5298)' => 'Xanh dương',
    ];

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'category_id');
    }
}
