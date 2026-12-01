<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GenreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'sometimes|nullable|string|max:255',
        ]);

        $genres = Genre::query()
            ->withCount('reviews')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->input('search').'%');
            })
            ->paginate(10)
            ->withQueryString();

        return GenreResource::collection($genres);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGenreRequest $request)
    {
        $data = $request->validated();

        $base = Str::substr(Str::slug($data['name']), 0, 230) ?: 'genre';
        $slug = $base;
        $i = 1;

        while (Genre::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        $data['slug'] = $slug;

        $genre = Genre::create($data);

        return (new GenreResource(
            $genre->loadCount('reviews')
        ))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Genre $genre)
    {
        return new GenreResource(
            $genre->loadCount('reviews')
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGenreRequest $request, Genre $genre)
    {
        $genre->update($request->validated());

        return new GenreResource(
            $genre->loadCount('reviews')
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Genre $genre)
    {
        if ($genre->reviews()->exists()) {
            throw ValidationException::withMessages([
                'genre' => ['Нельзя удалить жанр со связанными отзывами.'],
            ]);
        }

        $genre->delete();

        return response()->noContent();
    }
}
