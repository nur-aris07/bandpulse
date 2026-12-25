<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;

class ConvertEmptyStringsExceptRawEvidence extends ConvertEmptyStringsToNull
{
    /**
     * @var array<int, string>
     */
    protected array $exceptKeys = [
        'raw_answer',
        'raw_transcript',
        'tasks.task_1.raw_answer',
        'tasks.task_2.raw_answer',
        'parts.1.raw_transcript',
        'parts.2.raw_transcript',
        'parts.3.raw_transcript',
    ];

    protected function transform($key, $value): mixed
    {
        if (in_array((string) $key, $this->exceptKeys, true)) {
            return $value;
        }

        return parent::transform($key, $value);
    }
}
