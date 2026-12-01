<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\Reviewer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class KinoportalRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertTrue(blank(config('database.connections.sqlite.url')));
    }

    public function test_guest_writes_return_json_without_an_accept_header(): void
    {
        $this->seed();

        foreach ([
            ['POST', '/api/reviews'],
            ['PATCH', '/api/reviews/1'],
            ['DELETE', '/api/reviews/1'],
            ['POST', '/api/genres'],
            ['PATCH', '/api/genres/komediia'],
            ['DELETE', '/api/genres/komediia'],
        ] as [$method, $url]) {
            $this->call($method, $url)
                ->assertUnauthorized()
                ->assertHeader('Content-Type', 'application/json')
                ->assertJsonStructure(['message']);
        }
    }

    public function test_genre_search_validates_its_type_and_length(): void
    {
        $this->seed();

        $this->get('/api/genres?search[]=audit')->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->get('/api/genres?search='.str_repeat('a', 256))->assertUnprocessable()->assertJsonValidationErrors('search');

        $this->get('/api/genres?search='.urlencode('Комеди'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'komediia');

        $this->get('/api/genres?search=')->assertOk()->assertJsonCount(6, 'data');
    }

    public function test_foreign_review_is_forbidden_before_validation(): void
    {
        $this->seed();

        $review = Review::query()->findOrFail(1);
        $user = User::factory()->create();
        $url = '/api/reviews/'.$review->id;
        $error = ['message' => 'Доступ запрещён', 'code' => 'FORBIDDEN'];

        $this->withToken($user->createToken('test')->plainTextToken)
            ->patchJson($url, ['rating' => 99])->assertForbidden()->assertExactJson($error);
        $this->patchJson($url, ['rating' => 8])->assertForbidden()->assertExactJson($error);
        $this->deleteJson($url)->assertForbidden()->assertExactJson($error);
        $this->assertSame($review->rating, $review->fresh()->rating);
    }

    public function test_owner_can_update_the_review_and_still_gets_validation_errors(): void
    {
        $this->seed();

        $review = Review::query()->findOrFail(1);
        $url = '/api/reviews/'.$review->id;
        $this->withToken($review->reviewer->user->createToken('test')->plainTextToken);

        $this->patchJson($url, ['rating' => 99])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->patchJson($url, ['rating' => 1])->assertOk()->assertJsonPath('data.rating_label', '1/10');
        $this->assertSame(1, $review->fresh()->rating);
    }

    public function test_review_date_filter_normalizes_valid_dates_and_includes_the_boundary(): void
    {
        $this->seed();

        DB::table('reviews')->update(['created_at' => '2031-02-19 23:59:59']);
        DB::table('reviews')->where('id', 1)->update(['created_at' => '2031-02-20 00:00:00']);

        foreach (['2031-02-20', '02/20/2031'] as $date) {
            $this->get('/api/reviews?date_from='.urlencode($date))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', 1);
        }

        $this->get('/api/reviews?date_from=2031-02-21')->assertOk()->assertJsonCount(0, 'data');
        $this->get('/api/reviews?date_from=2031-02-30')->assertUnprocessable()->assertJsonValidationErrors('date_from');
    }

    public static function invalidRatings(): array
    {
        return [
            'below minimum' => [0],
            'above maximum' => [11],
            'fraction' => [8.5],
            'text' => ['invalid'],
            'missing' => [null],
        ];
    }

    #[DataProvider('invalidRatings')]
    public function test_sqlite_rejects_invalid_ratings_on_insert(int|float|string|null $rating): void
    {
        $this->seed();

        $review = Review::query()->findOrFail(1);
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Review rating must be an integer between 1 and 10.');

        DB::table('reviews')->insert([
            'reviewer_id' => $review->reviewer_id,
            'genre_id' => $review->genre_id,
            'movie_title' => 'Проверка ограничения',
            'body' => 'Текст тестового отзыва',
            'rating' => $rating,
        ]);
    }

    #[DataProvider('invalidRatings')]
    public function test_sqlite_rejects_invalid_ratings_on_update(int|float|string|null $rating): void
    {
        $this->seed();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Review rating must be an integer between 1 and 10.');

        DB::table('reviews')->where('id', 1)->update(['rating' => $rating]);
    }

    public function test_reseeding_preserves_edits_and_does_not_duplicate_rows(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('reviewers', 5);
        $this->assertDatabaseCount('genres', 6);
        $this->assertDatabaseCount('reviews', 25);

        $review = Review::query()->findOrFail(1);
        $review->reviewer->update(['name' => 'Изменённый автор']);
        $review->genre->update(['name' => 'Изменённый жанр']);
        $review->update(['movie_title' => 'Изменённое название', 'body' => 'Изменённый текст', 'rating' => 1]);

        $user = User::factory()->create(['name' => 'Лэйн']);
        Reviewer::query()->create(['user_id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
        $snapshots = [];

        foreach (['users', 'reviewers', 'genres', 'reviews'] as $table) {
            $snapshots[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        $this->seed();
        $this->seed();

        foreach ($snapshots as $table => $snapshot) {
            $this->assertSame($snapshot, DB::table($table)->orderBy('id')->get()->toJson(), $table);
        }
    }

    public function test_reseeding_recognizes_rows_from_the_previous_schema(): void
    {
        $this->seed();
        $review = Review::query()->findOrFail(1);
        $this->assertNotNull($review->seed_key);
        DB::table('reviews')->update(['seed_key' => null]);
        DB::table('reviews')->where('id', 1)->update(['body' => 'Сохранённое изменение', 'rating' => 1]);

        $this->seed();

        $this->assertDatabaseCount('reviews', 25);
        $this->assertDatabaseHas('reviews', [
            'id' => 1,
            'seed_key' => $review->seed_key,
            'body' => 'Сохранённое изменение',
            'rating' => 1,
        ]);
    }

    public function test_auth_messages_are_corrected(): void
    {
        $password = Str::random(20);
        $email = 'registration-test@example.test';

        $this->postJson('/api/register', [
            'name' => 'Проверка регистрации',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertCreated()->assertJsonPath('message', 'Регистрация успешна');

        $this->postJson('/api/login', [
            'email' => $email,
            'password' => Str::random(20),
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Неверная почта или пароль.');
    }

    public function test_api_server_errors_hide_debug_details(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/test-server-error', fn () => throw new RuntimeException('Debug details'));

        $this->get('/api/test-server-error')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Внутренняя ошибка сервера']);
    }
}
