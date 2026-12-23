<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_login_page(): void
    {
        $this->get(route('admin.login'))
            ->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee('NIM atau Email');
    }

    public function test_admin_can_log_in_with_email_and_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kantor.com',
            'nim' => '1234567',
            'role' => 'admin',
            'password' => 'password-rahasia',
        ]);

        $this->post(route('proseslogin'), [
            'nim' => '1234567',
            'password' => 'password-rahasia',
        ])
            ->assertRedirect('/panel')
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertGuest('karyawan');

        Auth::guard('web')->logout();

        $this->post(route('prosesloginadmin'), [
            'email' => 'admin@kantor.com',
            'password' => 'password-rahasia',
        ])
            ->assertRedirect('/panel')
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_admin_login_rejects_invalid_credentials(): void
    {
        $this->post(route('proseslogin'), [
            'nim' => '1234567',
            'password' => 'password-salah',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('nim');

        $this->assertGuest('web');
    }

    public function test_admin_logout_does_not_log_out_karyawan_guard(): void
    {
        $admin = User::factory()->create();
        $karyawan = Karyawan::create([
            'nik' => '1234567890',
            'nama_lengkap' => 'Karyawan Uji',
            'password' => 'password-karyawan',
        ]);

        $this->actingAs($admin, 'web');
        $this->actingAs($karyawan, 'karyawan');

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($karyawan, 'karyawan');
    }

    public function test_database_seeder_creates_admin_once_without_resetting_password(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@kantor.com')->firstOrFail();
        $this->assertSame('1234567', $admin->nim);
        $this->assertSame('admin', $admin->role);

        $dosen = User::where('nim', '123456')->firstOrFail();
        $this->assertSame('dosen', $dosen->role);

        $passwordHash = $admin->password;

        $this->assertTrue(Hash::isHashed($passwordHash));

        $this->seed();

        $this->assertSame($passwordHash, $admin->fresh()->password);
    }
}
