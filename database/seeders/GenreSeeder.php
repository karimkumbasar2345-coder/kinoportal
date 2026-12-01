<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = [
            [
                'name' => 'Фантастика',
                'description' => 'Фильмы о космосе, будущем, технологиях и параллельных мирах.',
            ],
            [
                'name' => 'Ужасы',
                'description' => 'Атмосферные фильмы, призванные напугать зрителя и держать в напряжении.',
            ],
            [
                'name' => 'Драма',
                'description' => 'Серьезные истории о человеческих судьбах, конфликтах и переживаниях.',
            ],
            [
                'name' => 'Боевик',
                'description' => 'Динамичное кино с погонями, перестрелками и боевыми сценами.',
            ],
            [
                'name' => 'Комедия',
                'description' => 'Легкие фильмы с юмором и сатирой.',
            ],
            [
                'name' => 'Триллер',
                'description' => 'Остросюжетные фильмы с интригой, расследованиями и саспенсом.',
            ],
        ];

        foreach ($genres as $genre) {
            $slug = Str::slug($genre['name']);

            Genre::query()->firstOrCreate(['slug' => $slug], [
                'name' => $genre['name'],
                'description' => $genre['description'],
                'image' => "genres/{$slug}.jpg",
            ]);
        }
    }
}
