<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'reviewer_id',
        'genre_id',
        'movie_title',
        'body',
        'rating',
    ];

    public function reviewer()
    {
        return $this->belongsTo(Reviewer::class);
    }

    public function genre()
    {
        return $this->belongsTo(Genre::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->reviewer()->where('user_id', $user->getKey())->exists();
    }

    public function scopeMinRating($query, $rate)
    {
        return $query->where('rating', '>=', $rate);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('movie_title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"); // я сделал поиск по рецензиям и по названию фильма, потому чт я дума что так буд лучш.
        });
    }

    public function getExcerptAttribute(): string // не знаю ассессор ли это, но он возвращает обрезанный текст рецензии
    {
        return mb_strimwidth($this->body, 0, 80, '...');
    }

    public function getRatingLabelAttribute(): string // калич е 5/10 я гениий что сделал это в ассессоре, а не в ресурсе, потому что мне так захотелось
    {
        return $this->rating.'/10'; // какой смысл в ресурсе, если я могу сделать это в модели?
    }
}
