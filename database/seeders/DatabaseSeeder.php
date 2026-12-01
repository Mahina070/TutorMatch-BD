<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LookupSeeder::class,      // Dhaka areas, nearby areas, subjects, classes
            AdminSeeder::class,       // the admin account
            SampleDataSeeder::class,  // sample tutors, parents, posts, reviews
        ]);
    }
}
