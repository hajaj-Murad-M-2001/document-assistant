<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'path' => 'documents/'.fake()->uuid().'.txt',
            'mime_type' => 'text/plain',
            'size' => 100,
        ];
    }
}