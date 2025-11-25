<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Car;
use App\Models\User;

class CarSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first(); // أو استخدم ID معين

        if (!$user) {
            echo "⚠️ No users found! Create a user first.\n";
            return;
        }

        $cars = [
            [
                'user_id' => $user->id,
                'name' => 'Toyota Corolla',
                'model' => 'Corolla 2023',
                'year' => 2023,
                'plate_number' => 'ABC-1234',
                'mileage' => 15000
            ],
            [
                'user_id' => $user->id,
                'name' => 'BMW X5',
                'model' => 'X5 2024',
                'year' => 2024,
                'plate_number' => 'XYZ-5678',
                'mileage' => 8000
            ],
            [
                'user_id' => $user->id,
                'name' => 'Mercedes C-Class',
                'model' => 'C200 2022',
                'year' => 2022,
                'plate_number' => 'MNO-9999',
                'mileage' => 25000
            ]
        ];

        foreach ($cars as $car) {
            Car::create($car);
        }

        echo "✅ Cars seeded successfully!\n";
    }
}