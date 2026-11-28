<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = config('prainha.admin.email');
        $adminPassword = config('prainha.admin.password');

        if (filled($adminEmail) !== filled($adminPassword)) {
            throw new \InvalidArgumentException('Both ADMIN_EMAIL and ADMIN_PASSWORD must be configured to seed the administrator.');
        }

        if (filled($adminEmail)) {
            User::firstOrCreate(['email' => $adminEmail], [
                'name' => 'Admin Prainha', 'password' => $adminPassword, 'role' => 'admin',
            ]);
        }

        foreach ([
            ['Quadra 1', 'Quadra principal com iluminação para jogos noturnos.'],
            ['Quadra 2', 'Espaço amplo para partidas e treinos em grupo.'],
            ['Quadra 3', 'Quadra para jogos recreativos e aulas.'],
        ] as [$name, $description]) {
            Court::firstOrCreate(['name' => $name], [
                'description' => $description,
                'hourly_rate' => Court::HOURLY_RATE,
                'is_active' => true,
            ]);
        }
    }
}
