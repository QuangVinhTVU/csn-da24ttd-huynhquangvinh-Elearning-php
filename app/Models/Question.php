<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['quiz_id', 'content', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option'])]
class Question extends Model
{
    protected $table = 'cau_hoi';

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * Danh sách đáp án theo nhãn A, B, C, D.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return [
            'A' => $this->option_a,
            'B' => $this->option_b,
            'C' => $this->option_c,
            'D' => $this->option_d,
        ];
    }
}
