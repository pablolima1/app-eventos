<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([CidadeSeeder::class, CategoriaSeeder::class, LegalSeeder::class]);

        if (! app()->environment('local')) {
            return;
        }

        // Usuário de desenvolvimento (admin do painel): teste@exemplo.com.br / password
        User::factory()->admin()->create([
            'name' => 'Usuário de Teste',
            'email' => 'teste@exemplo.com.br',
        ]);

        $this->call(DemoSeeder::class);
    }
}
