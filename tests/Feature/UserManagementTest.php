<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create([
            'name' => 'Owner Aswana',
            'role' => 'owner',
            'is_active' => true,
        ]);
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

    public function test_owner_can_open_user_management_page(): void
    {
        $owner = $this->owner();
        $this->worker(['last_login_at' => now()->subHour()]);

        $this->actingAs($owner)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Pekerja Kebun');
    }

    public function test_pekerja_cannot_open_user_management_page(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker)
            ->get(route('users.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_registrasi_kembali_ke_login_dan_belum_masuk(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Petani Baru',
            'role' => 'pekerja',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'name' => 'Petani Baru',
            'role' => 'pekerja',
        ]);
    }

    public function test_owner_dan_pekerja_memakai_dashboard_berbeda(): void
    {
        $owner = $this->owner();
        $pekerja = $this->worker();

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tren Penjualan')
            ->assertSee('Laporan Distribusi');

        $this->actingAs($pekerja)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tren Penjualan')
            ->assertSee('Ringkasan Hari Ini');
    }

    public function test_pekerja_tidak_melihat_menu_pesanan(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('pesanan'), false);
    }

    public function test_pekerja_tidak_bisa_membuka_halaman_pesanan(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker)
            ->get(route('pesanan'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_owner_bisa_membuka_halaman_pesanan(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get(route('pesanan'))
            ->assertOk()
            ->assertSee('Pesanan');
    }

    public function test_owner_can_search_and_filter_users(): void
    {
        $owner = $this->owner();
        $this->worker(['name' => 'Budi Santoso']);
        $this->worker(['name' => 'Joko Nonaktif', 'is_active' => false]);

        $this->actingAs($owner)
            ->get(route('users.index', ['search' => 'budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Joko Nonaktif');

        $this->actingAs($owner)
            ->get(route('users.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Joko Nonaktif')
            ->assertDontSee('Budi Santoso');
    }

    public function test_owner_can_deactivate_user_and_revoke_access(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();
        $worker->createToken('mobile_auth_token');

        $this->actingAs($owner)
            ->from(route('users.index'))
            ->patch(route('users.status', $worker), ['is_active' => 0])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertFalse($worker->fresh()->is_active);
        $this->assertSame(0, $worker->tokens()->count());
    }

    public function test_owner_can_reactivate_user(): void
    {
        $owner = $this->owner();
        $worker = $this->worker(['is_active' => false]);

        $this->actingAs($owner)
            ->from(route('users.index'))
            ->patch(route('users.status', $worker), ['is_active' => 1])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertTrue($worker->fresh()->is_active);
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->from(route('users.index'))
            ->patch(route('users.status', $owner), ['is_active' => 0])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_pekerja_cannot_change_status_or_reset_password(): void
    {
        $worker = $this->worker();
        $other = $this->worker(['name' => 'Pekerja Lain']);

        $this->actingAs($worker)
            ->from(route('dashboard'))
            ->patch(route('users.status', $other), ['is_active' => 0])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($worker)
            ->from(route('dashboard'))
            ->post(route('users.reset-password', $other))
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($other->fresh()->is_active);
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $worker = $this->worker(['is_active' => false]);

        $this->from(route('login'))
            ->post(route('login'), $this->loginPayload($worker))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('name');

        $this->assertGuest();
    }

    public function test_login_updates_last_login_time(): void
    {
        $worker = $this->worker(['last_login_at' => null]);

        $this->post(route('login'), $this->loginPayload($worker))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($worker);
        $this->assertNotNull($worker->fresh()->last_login_at);
    }

    public function test_deactivated_user_is_logged_out_of_existing_session(): void
    {
        $worker = $this->worker(['is_active' => false]);

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_owner_can_reset_password_with_explicit_value(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();
        $worker->createToken('mobile_auth_token');

        $this->actingAs($owner)
            ->from(route('users.index'))
            ->post(route('users.reset-password', $worker), [
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-123', $worker->fresh()->password));
        $this->assertTrue($worker->fresh()->must_change_password);
        $this->assertSame(0, $worker->tokens()->count());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker))->assertSessionHasErrors('name');
        $this->post(route('login'), $this->loginPayload($worker, 'password-baru-123'))
            ->assertSessionHasErrors('password');

        $this->post(route('password.change.store'), [
            'name' => $worker->name,
            'role' => $worker->role,
            'current_password' => 'password-baru-123',
            'password' => 'password-final',
            'password_confirmation' => 'password-final',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker, 'password-final'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_owner_gets_generated_temporary_password_once(): void
    {
        $owner = $this->owner();
        $worker = $this->worker();

        $response = $this->actingAs($owner)
            ->from(route('users.index'))
            ->post(route('users.reset-password', $worker))
            ->assertRedirect(route('users.index'));

        $temporary = $response->getSession()->get('temporary_password');

        $this->assertIsArray($temporary);
        $this->assertSame($worker->name, $temporary['name']);
        $this->assertNotEmpty($temporary['password']);
        $this->assertTrue(Hash::check($temporary['password'], $worker->fresh()->password));
        $this->assertTrue($worker->fresh()->must_change_password);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker, $temporary['password']))
            ->assertSessionHasErrors('password');

        $this->post(route('password.change.store'), [
            'name' => $worker->name,
            'role' => $worker->role,
            'current_password' => $temporary['password'],
            'password' => 'password-final',
            'password_confirmation' => 'password-final',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), $this->loginPayload($worker, 'password-final'))
            ->assertRedirect(route('dashboard'));
    }
}
