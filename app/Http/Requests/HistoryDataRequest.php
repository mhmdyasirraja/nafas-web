<?php

namespace App\Http\Requests;

use App\Enums\HistoryRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HistoryDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Kepemilikan perangkat dicek di controller lewat query yang dibatasi ke user.
        return true;
    }

    public function rules(): array
    {
        return [
            'device' => ['required', 'integer'],
            'range' => ['nullable', Rule::enum(HistoryRange::class)],
        ];
    }
}