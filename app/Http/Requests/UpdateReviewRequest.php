<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->route('review')->isOwnedBy($this->user());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'genre_id' => 'sometimes|required|integer|exists:genres,id',
            'movie_title' => 'sometimes|required|string|max:255',
            'body' => 'sometimes|required|string|max:10000',
            'rating' => 'sometimes|required|integer|min:1|max:10',
            'reviewer_id' => 'missing',
        ];
    }
}
