<?php

namespace Database\Seeders;

use App\Models\Reviewer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReviewerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = ['Осака', 'Лэйн', 'Тиё', 'Альтман', 'Маск'];

        foreach ($names as $name) {
            $slug = Str::slug($name);
            $email = "{$slug}@example.com";

            $user = User::query()->where('email', $email)->first() ?? User::factory()->create([
                'name' => $name,
                'email' => $email,
            ]);

            $reviewer = Reviewer::query()->firstOrCreate(['email' => $email], [
                'user_id' => $user->id,
                'name' => $name,
                'avatar' => "avatars/{$slug}.jpg",
            ]);

            if ($reviewer->user_id === null) {
                $reviewer->user()->associate($user)->save();
            }
        }
    }
}
