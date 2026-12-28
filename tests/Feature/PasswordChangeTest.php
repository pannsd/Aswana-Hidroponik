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

    private function changePayload(User $user, string $current, string $new = 'rahasia-baru'): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role,
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $new,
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

    public function test_halaman_login_mengarahkan_lupa_kata_sandi_ke_form_dan_menyediakan_tautan_admin(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.change'))
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Hubungi Admin');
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

        $this->get(route('password.change'))
            ->assertOk()
            ->assertSee('data-pw-toggle="current_password"', false)
            ->assertSee('data-pw-toggle="password"', false)
            ->assertSee('data-pw-toggle="password_confirmation"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-pw-toggle="register_password"', false)
            ->assertSee('data-pw-toggle="register_password_confirmation"', false);
    }

    public function test_form_ganti_password_bisa_dibuka_tanpa_login(): void
    {
        $this->get(route('password.change'))
            ->assertOk()
            ->assertSee('Ganti Kata Sandi')
            ->assertSee(route('login'));

        $this->assertGuest();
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
            'must_change_password' => false,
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
            'must_change_password' => false,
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

    public function test_menu_akun_hanya_muncul_untuk_owner_dan_hanya_manajemen_user(): void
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
            ->assertDontSee('class="account-menu" data-account-menu', false)
            ->assertDontSee(route('users.index'), false);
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

    public function test_reset_password_mewajibkan_ganti_lewat_form_login_dan_mencabut_akses_lama(): void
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
        $this->assertTrue($worker->fresh()->must_change_password);
        $this->assertSame(0, $worker->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama-pekerja']);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker, $temporary['password']))
            ->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post(route('password.change.store'), $this->changePayload($worker, $temporary['password'], 'password-akhir'))
            ->assertRedirect(route('login'));

        $this->assertFalse($worker->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password-akhir', $worker->fresh()->password));

        $this->post(route('login'), $this->loginPayload($worker, $temporary['password']))
            ->assertSessionHasErrors('name');
        $this->post(route('login'), $this->loginPayload($worker, 'password-akhir'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_validasi_form_ganti_password(): void
    {
        $worker = $this->worker(['must_change_password' => true]);

        $this->post(route('password.change.store'), $this->changePayload($worker, 'salah'))
            ->assertSessionHasErrors('current_password');

        $this->post(route('password.change.store'), array_merge($this->changePayload($worker, 'password'), ['role' => 'owner']))
            ->assertSessionHasErrors('current_password');

        $this->post(route('password.change.store'), $this->changePayload($worker, 'password', '12345'))
            ->assertSessionHasErrors('password');

        $this->post(route('password.change.store'), $this->changePayload($worker, 'password', 'password'))
            ->assertSessionHasErrors('password');

        $this->assertTrue($worker->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password', $worker->fresh()->password));
    }

    public function test_ganti_password_sukarela_tanpa_reset_berhasil(): void
    {
        $worker = $this->worker();
        $worker->createToken('mobile_auth_token');
        $this->insertSession($worker->id, 'sesi-lain-pekerja');

        $this->post(route('password.change.store'), $this->changePayload($worker, 'password'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertFalse($worker->fresh()->must_change_password);
        $this->assertTrue(Hash::check('rahasia-baru', $worker->fresh()->password));
        $this->assertSame(0, $worker->tokens()->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain-pekerja']);

        $this->post(route('login'), $this->loginPayload($worker))->assertSessionHasErrors('name');
        $this->post(route('login'), $this->loginPayload($worker, 'rahasia-baru'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_edit_password_oleh_owner_juga_mewajibkan_pekerja_ganti(): void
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

        $this->assertTrue($worker->fresh()->must_change_password);
        $this->assertSame(0, $worker->tokens()->count());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login'), $this->loginPayload($worker, 'password-edit'))
            ->assertSessionHasErrors('password');
    }

    public function test_reset_password_pemilik_lewat_artisan_mewajibkan_ganti_sendiri(): void
    {
        $owner = $this->owner();
        $owner->createToken('mobile_auth_token');

        $this->artisan('user:reset-password', [
            'name' => $owner->name,
            '--password' => 'sementara123',
        ])->assertSuccessful();

        $this->assertTrue(Hash::check('sementara123', $owner->fresh()->password));
        $this->assertTrue($owner->fresh()->must_change_password);
        $this->assertSame(0, $owner->tokens()->count());

        $this->post(route('login'), $this->loginPayload($owner, 'sementara123'))
            ->assertSessionHasErrors('password');

        $this->post(route('password.change.store'), $this->changePayload($owner, 'sementara123', 'pemilik-baru'))
            ->assertRedirect(route('login'));

        $this->assertFalse($owner->fresh()->must_change_password);
        $this->post(route('login'), $this->loginPayload($owner, 'pemilik-baru'))
            ->assertRedirect(route('dashboard'));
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
