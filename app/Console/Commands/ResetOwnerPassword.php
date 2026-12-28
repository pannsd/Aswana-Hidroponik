<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResetOwnerPassword extends Command
{
    protected $signature = 'user:reset-password
        {name : Nama akun yang ingin direset}
        {--role= : Filter peran akun (owner/pekerja)}
        {--password= : Password baru opsional (minimal 6 karakter)}';

    protected $description = 'Reset password akun langsung dari server, misalnya akun owner yang lupa password.';

    public function handle(): int
    {
        $query = User::where('name', trim((string) $this->argument('name')));
        $role = trim((string) $this->option('role'));

        if ($role !== '') {
            if (! in_array($role, ['owner', 'pekerja'], true)) {
                $this->error('Peran harus owner atau pekerja.');

                return self::FAILURE;
            }

            $query->where('role', $role);
        }

        $user = $query->first();

        if (! $user) {
            $this->error('Akun dengan nama tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $password = (string) $this->option('password');

        if ($password !== '' && strlen($password) < 6) {
            $this->error('Password baru minimal 6 karakter.');

            return self::FAILURE;
        }

        $password = $password !== '' ? $password : Str::password(10, symbols: false);

        $user->update([
            'password' => $password,
            'must_change_password' => false,
        ]);

        $user->tokens()->delete();

        $sessionTable = config('session.table', 'sessions');

        if ($sessionTable) {
            DB::table($sessionTable)->where('user_id', $user->id)->delete();
        }

        $this->info('Password baru untuk ' . $user->name . ' (' . $user->role . '): ' . $password);
        $this->comment('Password ini hanya ditampilkan sekali. Serahkan ke pemilik akun untuk masuk.');

        return self::SUCCESS;
    }
}
