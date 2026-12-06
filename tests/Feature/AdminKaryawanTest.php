<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminKaryawanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_from_employee_management(): void
    {
        $this->get(route('admin.karyawan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_guard_cannot_access_employee_management(): void
    {
        $karyawan = $this->buatKaryawan('1000000001', 'Karyawan Uji');

        $this->actingAs($karyawan, 'karyawan')
            ->get(route('admin.karyawan.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_can_still_log_in_using_string_nik(): void
    {
        $karyawan = $this->buatKaryawan('12345678901234567890', 'Karyawan Uji');

        $this->post(route('proseslogin'), [
            'nik' => '12345678901234567890',
            'password' => 'password-lama',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($karyawan, 'karyawan');
    }

    public function test_admin_can_search_employees_by_name_or_nik_with_pagination(): void
    {
        $admin = User::factory()->create();

        for ($nomor = 1; $nomor <= 12; $nomor++) {
            $this->buatKaryawan(
                str_pad((string) $nomor, 10, '0', STR_PAD_LEFT),
                $nomor === 12 ? 'Nama Dicari' : 'Karyawan '.$nomor,
            );
        }

        $this->actingAs($admin, 'web')
            ->get(route('admin.karyawan.index', ['cari' => 'Nama Dicari']))
            ->assertOk()
            ->assertSee('Nama Dicari');

        $this->actingAs($admin, 'web')
            ->get(route('admin.karyawan.index', ['cari' => '0000000001']))
            ->assertOk()
            ->assertSee('Karyawan 1');

        $this->get(route('admin.karyawan.index'))
            ->assertViewHas('karyawan', function ($karyawan): bool {
                return $karyawan->count() === 10 && $karyawan->total() === 12;
            });
    }

    public function test_employee_names_are_escaped_in_the_admin_table(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1000000001', '<script>alert("x")</script>');

        $this->actingAs($admin, 'web')
            ->get(route('admin.karyawan.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false);
    }

    public function test_admin_can_create_employee_with_hashed_password(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'web')
            ->post(route('admin.karyawan.store'), [
                'nik' => '12345678901234567890',
                'nama_lengkap' => 'Mahasiswa Baru',
                'cohort' => 'Cohort-7',
                'kelas' => 'A',
                'no_hp' => '081234567890',
                'password' => 'password-kuat',
                'password_confirmation' => 'password-kuat',
            ])
            ->assertRedirect(route('admin.karyawan.index'))
            ->assertSessionHas('success');

        $karyawan = Karyawan::findOrFail('12345678901234567890');
        $this->assertModelExists($karyawan);
        $this->assertSame('Cohort-7', $karyawan->cohort);
        $this->assertSame('A', $karyawan->kelas);
        $this->assertTrue(Hash::check('password-kuat', $karyawan->password));
    }

    public function test_admin_cannot_create_employee_with_duplicate_nik_or_invalid_required_data(): void
    {
        $admin = User::factory()->create();
        $this->buatKaryawan('1234567890', 'Karyawan Lama');

        $this->actingAs($admin, 'web')
            ->post(route('admin.karyawan.store'), [
                'nik' => '1234567890',
                'nama_lengkap' => '',
                'password' => 'password-kuat',
                'password_confirmation' => 'berbeda',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['nik', 'nama_lengkap', 'password']);
    }

    public function test_admin_can_update_employee_and_only_change_password_when_provided(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan('1234567890', 'Nama Lama');
        $passwordAwal = $karyawan->password;

        $this->actingAs($admin, 'web')
            ->put(route('admin.karyawan.update', $karyawan), [
                'nik' => '9999999999',
                'nama_lengkap' => 'Nama Baru',
                'jabatan' => 'Supervisor',
                'no_hp' => '081111111111',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.karyawan.index'))
            ->assertSessionHas('success');

        $karyawan->refresh();
        $this->assertSame('1234567890', $karyawan->nik);
        $this->assertSame('Nama Baru', $karyawan->nama_lengkap);
        $this->assertSame($passwordAwal, $karyawan->password);

        $this->put(route('admin.karyawan.update', $karyawan), [
            'nik' => $karyawan->nik,
            'nama_lengkap' => 'Nama Baru',
            'jabatan' => 'Supervisor',
            'no_hp' => '081111111111',
            'password' => 'password-reset',
            'password_confirmation' => 'password-reset',
        ])->assertRedirect(route('admin.karyawan.index'));

        $this->assertTrue(Hash::check('password-reset', $karyawan->fresh()->password));
    }

    public function test_admin_can_delete_employee_and_related_attendance(): void
    {
        $admin = User::factory()->create();
        $karyawan = $this->buatKaryawan('1234567890', 'Karyawan Hapus');
        $presensi = Presensi::create([
            'nik' => $karyawan->nik,
            'tgl_presensi' => today(),
            'jam_in' => '08:00:00',
        ]);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.karyawan.destroy', $karyawan))
            ->assertRedirect(route('admin.karyawan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('karyawan', ['nik' => $karyawan->nik]);
        $this->assertDatabaseMissing('presensi', ['id' => $presensi->id]);
    }

    private function buatKaryawan(string $nik, string $nama): Karyawan
    {
        return Karyawan::create([
            'nik' => $nik,
            'nama_lengkap' => $nama,
            'password' => 'password-lama',
        ]);
    }
}
