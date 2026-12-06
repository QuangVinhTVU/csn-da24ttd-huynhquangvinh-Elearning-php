<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['quiz_id', 'student_id', 'score', 'answers'])]
class Submission extends Model
{
    protected $table = 'bai_nop';

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function formattedScore(): string
    {
        return rtrim(rtrim(number_format($this->score, 2, ',', '.'), '0'), ',');
    }

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'score' => 'float',
        ];
    }
}
