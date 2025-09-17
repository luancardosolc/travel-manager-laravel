<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create default admin user if it doesn't exist
        try {
            if (!User::where('email', 'admin@travelmanager.com')->exists()) {
                User::create([
                    'name' => 'Default Admin',
                    'email' => 'admin@travelmanager.com',
                    'password' => Hash::make('admin123'),
                    'role' => 'admin',
                ]);
            }
        } catch (\Exception $e) {
            // Log the error but don't fail the migration
            \Log::info('Could not create default admin user: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the default admin user
        User::where('email', 'admin@travelmanager.com')->delete();
    }
};