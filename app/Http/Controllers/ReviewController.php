<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Models\Reviewer;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $request->validate([
            'min_rating' => 'sometimes|integer|min:1|max:10',
            'search' => 'sometimes|string|max:255',
            'genre' => 'sometimes|string|max:255',
            'date_from' => 'sometimes|date',
        ]);

        $reviews = Review::query()->with(['reviewer:id,name,avatar', 'genre'])->when($request->filled('min_rating'), function ($query) use ($request) {
            $query->minRating($request->integer('min_rating'));
        })->when($request->filled('search'), function ($query) use ($request) {
            $query->search($request->input('search'));
        })->when($request->filled('genre'), function ($query) use ($request) {
            $query->whereHas('genre', function ($q) use ($request) {
                $q->where('slug', $request->input('genre'));
            });
        })->when($request->filled('date_from'), function ($query) use ($request) {
            $query->whereDate('created_at', '>=', $request->date('date_from')->format('Y-m-d'));
        })->latest('id')->paginate(10)->withQueryString();

        return ReviewResource::collection($reviews);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReviewRequest $request)
    {
        $reviewer = Reviewer::where(
            'user_id', $request->user()->id
        )->firstOrFail();

        $review = $reviewer->reviews()->create(
            $request->validated()
        );

        return (new ReviewResource(
            $review->load(['reviewer:id,name,avatar', 'genre'])
        ))->response()->setStatusCode(201);

    }

    /**
     * Display the specified resource.
     */
    public function show(Review $review)
    {
        return new ReviewResource(
            $review->load(['reviewer:id,name,avatar', 'genre'])
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReviewRequest $request, Review $review)
    {
        $review->update($request->validated());

        return new ReviewResource(
            $review->load(['reviewer:id,name,avatar', 'genre'])
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Review $review)
    {
        abort_unless($review->isOwnedBy($request->user()), 403);

        $review->delete();

        return response()->noContent();
    }
}
