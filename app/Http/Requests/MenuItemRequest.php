<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $item = $this->route('menu_item');

        return [
            'menu_category_id' => ['required', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:140'],
            'slug' => ['required', 'alpha_dash', 'max:160', Rule::unique('menu_items', 'slug')->ignore($item)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ingredients' => ['nullable', 'string', 'max:1000'],
            'dietary_information' => ['nullable', 'string', 'max:500'],
            'dietary_tags' => ['nullable', 'string', 'max:500'],
            'preparation_time' => ['nullable', 'integer', 'min:0', 'max:999'],
            'chef_recommendation' => ['nullable', 'string', 'max:500'],
            'wine_pairing' => ['nullable', 'string', 'max:160'],
            'featured' => ['nullable', 'boolean'],
            'available' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'archived'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
