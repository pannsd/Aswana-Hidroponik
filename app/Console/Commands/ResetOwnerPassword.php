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
        {--password= : Password sementara opsional (minimal 6 karakter)}';

    protected $description = 'Reset password akun (mis. pemilik lupa password) dan wajibkan ganti password setelah masuk.';

    public function handle(): int
    {
        $user = User::where('name', trim((string) $this->argument('name')))->first();

        if (! $user) {
            $this->error('Akun dengan nama tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $password = (string) $this->option('password');

        if ($password !== '' && strlen($password) < 6) {
            $this->error('Password sementara minimal 6 karakter.');

            return self::FAILURE;
        }

        $password = $password !== '' ? $password : Str::password(10, symbols: false);

        $user->update([
            'password' => $password,
            'must_change_password' => true,
        ]);

        $user->tokens()->delete();

        $sessionTable = config('session.table', 'sessions');

        if ($sessionTable) {
            DB::table($sessionTable)->where('user_id', $user->id)->delete();
        }

        $this->info('Password sementara untuk ' . $user->name . ': ' . $password);
        $this->comment('Password ini hanya ditampilkan sekali. Minta pemilik menggantinya lewat "Lupa kata sandi?" di halaman masuk sebelum login.');

        return self::SUCCESS;
    }
}
