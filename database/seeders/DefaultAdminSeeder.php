<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DefaultAdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $user = User::where('username', 'root')->first();

            if (! $user) {
                $user = User::create([
                    'username' => 'root',
                    'email' => 'root@tutorias.local',
                    'auth_key' => Str::random(32),
                    'password_hash' => Hash::make('rootroot'),
                    'status' => User::STATUS_ACTIVE,
                ]);
            } elseif ((int) $user->status !== User::STATUS_ACTIVE) {
                $user->forceFill(['status' => User::STATUS_ACTIVE])->save();
            }

            DB::table('auth_assignment')->insertOrIgnore([
                'item_name' => 'admin',
                'user_id' => (string) $user->id,
                'created_at' => now()->timestamp,
            ]);
        });
    }
}
