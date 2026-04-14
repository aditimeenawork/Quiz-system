<?php

namespace App\Models;

use App\QuestionTypes\QuestionTypeHandler;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'handler_class',
        'description',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function handler(): QuestionTypeHandler
    {
        return app($this->handler_class);
    }
}
