<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Satu-satunya jalan membuat akun creator. Akun demo untuk lingkungan lokal. */
class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@example.com']);
        $creator->fill(['name' => 'FlipPlay Creator', 'password' => 'password']);
        $creator->role = User::ROLE_CREATOR; // diisi langsung karena role tidak fillable
        $creator->save();
    }
}
