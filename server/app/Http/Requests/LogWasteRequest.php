<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LogWasteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ingredient_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0',
            'units' => 'required|string|max:20',
            'bottle_count' => 'nullable|integer|min:0',
            'reason' => 'required|string|max:255',
            'category' => 'required|string|in:spillage,breakage,spoilage,overpouring,other',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
