<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Provision the initial administrator during the normal migration flow.
     * Existing root accounts keep their current password.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now()->timestamp;
            $root = DB::table('user')->where('username', 'root')->first();

            if (! $root) {
                $rootId = DB::table('user')->insertGetId([
                    'username' => 'root',
                    'email' => 'root@tutorias.local',
                    'auth_key' => Str::random(32),
                    'password_hash' => Hash::make('rootroot'),
                    'status' => 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $rootId = $root->id;

                if ((int) $root->status !== 10) {
                    DB::table('user')->where('id', $rootId)->update([
                        'status' => 10,
                        'updated_at' => $now,
                    ]);
                }
            }

            DB::table('auth_assignment')->insertOrIgnore([
                'item_name' => 'admin',
                'user_id' => (string) $rootId,
                'created_at' => $now,
            ]);
        });
    }

    /**
     * Keep the provisioned account on rollback so a deploy rollback cannot
     * remove an administrator account that may already be in use.
     */
    public function down(): void
    {
        // Intentionally left empty.
    }
};
