<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Owner Aswana',
            'role' => 'owner',
            'is_active' => true,
        ], $attributes));
    }

    private function worker(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Pekerja Kebun',
            'role' => 'pekerja',
            'is_active' => true,
        ], $attributes));
    }

    private function loginPayload(User $user, string $password = 'password'): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role,
            'password' => $password,
        ];
    }

    private function insertSession(int $userId, string $sessionId): void
    {
        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $userId,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    public function test_halaman_login_menyediakan_kontak_whatsapp_tanpa_halaman_ganti_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Hubungi Programmer')
            ->assertDontSee('Ganti password dengan password sementara')
            ->assertDontSee('/ganti-password', false);
    }

    public function test_halaman_login_menampilkan_kontak_whatsapp_owner_dan_programmer(): void
    {
        config([
            'app.admin_whatsapp' => '628111111111',
            'app.admin_whatsapp_names' => 'Programmer',
            'app.owner_whatsapp' => '628222222222',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="forgotModal"', false)
            ->assertSee('id="roleModal"', false)
            ->assertSee('Pilih Kategori dulu (Owner/Pekerja)')
            ->assertSee('https://wa.me/628111111111', false)
            ->assertSee('https://wa.me/628222222222', false)
            ->assertDontSee('Ganti password dengan password sementara');
    }

    public function test_tombol_mata_password_memakai_ikon_tertutup_sebagai_default_di_semua_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-pw-toggle="password"', false)
            ->assertSee('class="pw-eye-off"', false)
            ->assertSee('class="pw-eye"', false)
            ->assertSee('class="pw-slash"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertDontSee('class="pw-toggle is-visible"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-pw-toggle="register_password"', false)
            ->assertSee('data-pw-toggle="register_password_confirmation"', false);
    }

    public function test_halaman_ganti_password_tidak_tersedia(): void
    {
        $this->get('/ganti-password')->assertNotFound();
        $this->post('/ganti-password', [])->assertNotFound();
    }

    public function test_register_tetap_bisa_memilih_owner_atau_pekerja(): void
    {
        $this->post(route('register'), [
            'name' => 'Pemilik Baru',
            'role' => 'owner',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'name' => 'Pemilik Baru',
            'role' => 'owner',
        ]);

        $this->post(route('register'), [
            'name' => 'Pekerja Baru',
            'role' => 'pekerja',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'name' => 'Pekerja Baru',
            'role' => 'pekerja',
        ]);
    }

    public function test_pekerja_tidak_bisa_login_memakai_akun_owner(): void
    {
        $owner = $this->owner();

        $this->post(route('login'), [
            'name' => $owner->name,
            'role' => 'pekerja',
            'password' => 'password',
        ])->assertSessionHasErrors('name');

        $this->assertGuest();
    }

    public function test_login_tidak_terhalang_flag_password_sementara(): void
    {
        $worker = $this->worker(['must_change_password' => true]);

        $this->post(route('login'), $this->loginPayload($worker))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($worker);
    }

    public function test_menu_akun_muncul_untuk_owner_dan_pekerja_dengan_manajemen_user(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('users.index'))
            ->assertSee('Manajemen User')
            ->assertDontSee('Ganti Password');

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="' . route('users.index') . '"', false)
            ->assertSee('Manajemen User')
            ->assertDontSee('Ganti Password');
    }

    public function test_hapus_user_fisik_tidak_tersedia_dan_owner_tidak_bisa_ubah_role_sendiri(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();

        $this->delete('/users/' . $worker->id)->assertStatus(405);
        $this->assertDatabaseHas('users', ['id' => $worker->id]);

        $this->actingAs($owner)
            ->from(route('users.edit', $owner))
            ->put(route('users.update', $owner), [
                'name' => $owner->name,
                'role' => 'pekerja',
            ])
            ->assertRedirect(route('users.edit', $owner))
            ->assertSessionHas('error');

        $this->assertSame('owner', $owner->fresh()->role);
    }

    public function test_reset_password_owner_bisa_dipakai_langsung_dan_mencabut_akses_lama(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();
        $worker->createToken('mobile_auth_token');
        $this->insertSession($worker->id, 'sesi-lama-pekerja');

        $response = $this->actingAs($owner)
            ->post(route('users.reset-password', $worker))
            ->assertRedirect();

        $temporary = $response->getSession()->get('temporary_password');
        $this->assertNotEmpty($temporary['password']);
        $this->assertFalse($worker->fresh()->must_change_password);
        $this->assertSame(0, $worker->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama-pekerja']);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker, $temporary['password']))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($worker);
    }

    public function test_edit_password_oleh_owner_langsung_bisa_dipakai_login(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();
        $worker->createToken('mobile_auth_token');

        $this->actingAs($owner)
            ->put(route('users.update', $worker), [
                'name' => $worker->name,
                'role' => 'pekerja',
                'password' => 'password-edit',
                'password_confirmation' => 'password-edit',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertFalse($worker->fresh()->must_change_password);
        $this->assertSame(0, $worker->tokens()->count());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login'), $this->loginPayload($worker, 'password-edit'))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($worker);
    }

    public function test_reset_password_pemilik_lewat_artisan_langsung_bisa_dipakai_login(): void
    {
        $owner = $this->owner();
        $owner->createToken('mobile_auth_token');

        $this->artisan('user:reset-password', [
            'name' => $owner->name,
            '--role' => 'owner',
            '--password' => 'sementara123',
        ])->assertSuccessful();

        $this->assertTrue(Hash::check('sementara123', $owner->fresh()->password));
        $this->assertFalse($owner->fresh()->must_change_password);
        $this->assertSame(0, $owner->tokens()->count());

        $this->post(route('login'), $this->loginPayload($owner, 'sementara123'))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_daftar_user_tidak_menampilkan_tombol_hapus_atau_ganti_sendiri(): void
    {
        $owner = $this->owner();
        $this->worker();

        $this->actingAs($owner)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Hapus')
            ->assertDontSee('Ganti sendiri');
    }
}
