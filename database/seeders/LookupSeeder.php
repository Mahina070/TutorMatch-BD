<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            'Mirpur', 'Pallabi', 'Mohammadpur', 'Dhanmondi', 'Uttara', 'Demra',
            'Shyamoli', 'Farmgate', 'Gulshan', 'Banani', 'Badda', 'Rampura', 'Malibagh', 'Khilgaon',
        ];
        foreach ($areas as $name) {
            Area::firstOrCreate(['name' => $name]);
        }

        // Pairs of areas that are close to each other (both directions are saved)
        $nearby = [
            ['Mirpur', 'Pallabi'], ['Mirpur', 'Mohammadpur'], ['Mirpur', 'Shyamoli'],
            ['Mohammadpur', 'Dhanmondi'], ['Mohammadpur', 'Shyamoli'], ['Dhanmondi', 'Farmgate'],
            ['Pallabi', 'Uttara'], ['Gulshan', 'Banani'], ['Gulshan', 'Badda'],
            ['Badda', 'Rampura'], ['Rampura', 'Malibagh'], ['Malibagh', 'Khilgaon'],
        ];
        foreach ($nearby as [$a, $b]) {
            $first = Area::where('name', $a)->first();
            $second = Area::where('name', $b)->first();
            $first->neighbors()->syncWithoutDetaching([$second->id]);
            $second->neighbors()->syncWithoutDetaching([$first->id]);
        }

        foreach (['Mathematics', 'Physics', 'Chemistry', 'Biology', 'English', 'Bangla', 'ICT'] as $name) {
            Subject::firstOrCreate(['name' => $name]);
        }

        $order = 1;
        foreach (range(3, 10) as $n) {
            GradeLevel::updateOrCreate(['name' => "Class $n"], ['sort_order' => $order++]);
        }
        GradeLevel::updateOrCreate(['name' => 'HSC'], ['sort_order' => $order]);
    }
}
