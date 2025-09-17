<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * O nome e assinatura do comando do console.
     *
     * @var string
     */
    protected $signature = 'user:create-admin {--name=Admin User} {--email=admin@example.com} {--password=password123}';

    /**
     * A descrição do comando do console.
     *
     * @var string
     */
    protected $description = 'Criar um usuário administrador para fins de teste';

    /**
     * Executa o comando do console.
     */
    public function handle()
    {
        $name = $this->option('name');
        $email = $this->option('email');
        $password = $this->option('password');

        // Check if user already exists
        if (User::where('email', $email)->exists()) {
            $this->error("User with email {$email} already exists!");
            return 1;
        }

        // Create admin user
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->info("Admin user created successfully!");
        $this->info("ID: {$user->id}");
        $this->info("Name: {$user->name}");
        $this->info("Email: {$user->email}");
        $this->info("Role: {$user->role}");

        // Create token
        $token = $user->createToken('admin-token')->plainTextToken;
        $this->info("Token: {$token}");

        return 0;
    }
}
