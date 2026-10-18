<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $seedTags = [
            [
                "name" => "Red",
                "color" => "red",
            ],
            [
                "name" => "Orange",
                "color" => "orange",
            ],
            [
                "name" => "Yellow",
                "color" => "yellow",
            ],
            [
                "name" => "Green",
                "color" => "green",
            ],
            [
                "name" => "Blue",
                "color" => "blue",
            ],
            [
                "name" => "Purple",
                "color" => "purple",
            ],
            [
                "name" => "Pink",
                "color" => "pink",
            ],
            [
                "name" => "Gray",
                "color" => "gray",
            ],
            [
                "name" => "Black",
                "color" => "black",
            ],
            [
                "name" => "White",
                "color" => "white",
            ],
        ];

        // Create all the seedTags in the database
        foreach ($seedTags as $newTag) {
            Tag::UpdateOrCreate(["name" => $newTag["name"]], [$newTag]);
        }

        Tag::factory()->count(4)->create();
    }
}
