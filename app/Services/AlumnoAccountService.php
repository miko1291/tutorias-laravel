<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AlumnoAccountService
{
    public function sync(Alumno $alumno): User
    {
        $user = $alumno->id_user ? User::query()->lockForUpdate()->find($alumno->id_user) : null;
        $username = $this->uniqueUsername($alumno, $user?->id);
        $email = $this->availableEmail($alumno, $user);
        $isNew = ! $user;

        $user ??= new User;
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = Hash::make((string) $alumno->matricula);
        $user->status = $user->status ?: User::STATUS_ACTIVE;
        $user->auth_key = $user->auth_key ?: Str::random(32);
        $user->save();

        $alumno->id_user = $user->id;
        $alumno->saveQuietly();

        DB::table('auth_assignment')->insertOrIgnore([
            'item_name' => 'alumno',
            'user_id' => (string) $user->id,
            'created_at' => now()->timestamp,
        ]);

        return $user;
    }

    private function uniqueUsername(Alumno $alumno, ?int $userId): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $alumno->nombre_completo) ?? '');
        $username = $name;

        if ($this->usernameTaken($username, $userId)) {
            $username = $name.' ('.$alumno->matricula.')';
        }

        $suffix = 2;
        $candidate = $username;
        while ($this->usernameTaken($candidate, $userId)) {
            $candidate = $username.' '.$suffix++;
        }

        return $candidate;
    }

    private function usernameTaken(string $username, ?int $userId): bool
    {
        return User::query()
            ->whereRaw('LOWER(username) = ?', [Str::lower($username)])
            ->when($userId, fn ($query) => $query->where('id', '!=', $userId))
            ->exists();
    }

    private function availableEmail(Alumno $alumno, ?User $user): string
    {
        $email = trim((string) $alumno->correo);
        if ($email === '') {
            return Str::slug((string) $alumno->matricula).'.'.$alumno->id.'@alumnos.tutorias.local';
        }

        $emailTaken = User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($email)])
            ->when($user, fn ($query) => $query->where('id', '!=', $user->id))
            ->exists();

        if (! $emailTaken) {
            return $email;
        }

        if ($user && $user->email) {
            return $user->email;
        }

        // Keep account creation possible for legacy records with duplicate contact emails.
        return Str::slug((string) $alumno->matricula).'.'.$alumno->id.'@alumnos.tutorias.local';
    }
}
