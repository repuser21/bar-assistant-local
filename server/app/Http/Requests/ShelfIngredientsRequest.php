<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShelfIngredientsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'ingredients' => 'required|array',
            'ingredients.*' => 'integer',
            'quantities' => 'nullable|array',
            'quantities.*.ingredient_id' => 'required_with:quantities|integer',
            'quantities.*.quantity' => 'required_with:quantities|numeric|min:0',
            'quantities.*.units' => 'required_with:quantities|string|max:20',
            'quantities.*.bottle_count' => 'nullable|integer|min:0',
            'quantities.*.reorder_point' => 'nullable|numeric|min:0',
            'quantities.*.target_level' => 'nullable|numeric|min:0',
        ];
    }
}
