<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'genre_id' => 'required|integer|exists:genres,id',
            'movie_title' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'rating' => 'required|integer|min:1|max:10',
            'reviewer_id' => 'missing',
        ];
    }
}
