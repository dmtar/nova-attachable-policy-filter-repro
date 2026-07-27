<?php

namespace Database\Seeders;

use App\Models\Podcast;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        Podcast::create(['title' => 'The Tech Show', 'category' => 'tech']);

        Tag::create(['name' => 'PHP', 'category' => 'tech']);
        Tag::create(['name' => 'Laravel', 'category' => 'tech']);
        Tag::create(['name' => 'Jazz', 'category' => 'music']);
        Tag::create(['name' => 'Rock', 'category' => 'music']);
    }
}
