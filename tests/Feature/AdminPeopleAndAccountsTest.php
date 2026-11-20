<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPeopleAndAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_a_patient_without_an_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.pasien.store'), [
                'nama_lengkap' => 'Pasien Walk-in',
                'nik' => '1234567890123456',
                'no_whatsapp' => '+6281234567890',
            ])
            ->assertRedirect(route('admin.pasien.index'));

        $pasien = Pasien::query()->where('nik', '1234567890123456')->firstOrFail();
        $this->assertNull($pasien->id_user);

        $this->put(route('admin.pasien.update', $pasien), [
            'nama_lengkap' => 'Nama Pasien Diperbarui',
            'nik' => '1234567890123456',
            'no_whatsapp' => '081234567890',
        ])->assertRedirect(route('admin.pasien.index'));

        $this->assertDatabaseHas('pasien', [
            'id_pasien' => $pasien->id_pasien,
            'nama_lengkap' => 'Nama Pasien Diperbarui',
            'no_whatsapp' => '081234567890',
        ]);
    }

    public function test_patient_nik_must_be_exactly_sixteen_digits_and_unique(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pasien = $this->createPasien('Pasien Terdaftar', '1234567890123456');

        $this->actingAs($admin)
            ->from(route('admin.pasien.create'))
            ->post(route('admin.pasien.store'), [
                'nama_lengkap' => 'Pasien Baru',
                'nik' => '123456789012345',
                'no_whatsapp' => '081234567890',
            ])
            ->assertRedirect(route('admin.pasien.create'))
            ->assertSessionHasErrors('nik');

        $this->from(route('admin.pasien.create'))
            ->post(route('admin.pasien.store'), [
                'nama_lengkap' => 'Pasien Baru',
                'nik' => '1234567890123456',
                'no_whatsapp' => '081234567890',
            ])
            ->assertRedirect(route('admin.pasien.create'))
            ->assertSessionHasErrors(['nik' => 'NIK tersebut sudah terdaftar pada data pasien.']);

        $this->get(route('admin.pasien.create'))
            ->assertOk()
            ->assertSee('NIK tersebut sudah terdaftar untuk pasien')
            ->assertSee(route('admin.pasien.edit', $pasien));

        $this->put(route('admin.pasien.update', $pasien), [
            'nama_lengkap' => 'Pasien Terdaftar',
            'nik' => '1234567890123456',
            'no_whatsapp' => '081234567890',
        ])->assertRedirect(route('admin.pasien.index'));
    }

    public function test_patient_search_matches_name_and_nik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->createPasien('Nama Yang Dicari', '1111111111111111');
        $this->createPasien('Pasien Lain', '2222222222222222');

        $this->actingAs($admin)
            ->get(route('admin.pasien.index', ['search' => 'Dicari']))
            ->assertOk()
            ->assertSee('Nama Yang Dicari')
            ->assertDontSee('Pasien Lain');

        $this->get(route('admin.pasien.index', ['search' => '2222222222222222']))
            ->assertOk()
            ->assertSee('Pasien Lain')
            ->assertDontSee('Nama Yang Dicari');
    }

    public function test_creating_a_doctor_creates_a_linked_doctor_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.dokter.store'), [
                'nama_dokter' => 'Dokter Baru',
                'spesialisasi' => 'Spesialis Mata',
                'username' => 'dokter_baru',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.dokter.index'));

        $dokter = Dokter::query()->with('user')->firstOrFail();
        $this->assertSame('Dokter Baru', $dokter->nama_dokter);
        $this->assertSame('Spesialis Mata', $dokter->spesialisasi);
        $this->assertSame('dokter_baru', $dokter->user->username);
        $this->assertSame('dokter', $dokter->user->role);
        $this->assertTrue(Hash::check('rahasia123', $dokter->user->password_hash));
        $this->assertArrayNotHasKey('password_hash', $dokter->user->toArray());

        $this->put(route('admin.dokter.update', $dokter), [
            'nama_dokter' => 'Dokter Diperbarui',
            'spesialisasi' => 'Umum',
            'username' => 'dokter_baru',
        ])->assertRedirect(route('admin.dokter.index'));

        $this->assertDatabaseHas('dokter', [
            'id_dokter' => $dokter->id_dokter,
            'nama_dokter' => 'Dokter Diperbarui',
            'spesialisasi' => 'Umum',
        ]);
    }

    public function test_doctor_specialization_is_required_and_limited_to_fifty_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $data = [
            'nama_dokter' => 'Dokter Baru',
            'username' => 'dokter_baru',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        $this->actingAs($admin)
            ->from(route('admin.dokter.create'))
            ->post(route('admin.dokter.store'), $data)
            ->assertRedirect(route('admin.dokter.create'))
            ->assertSessionHasErrors(['spesialisasi' => 'Spesialisasi wajib diisi.']);

        $this->from(route('admin.dokter.create'))
            ->post(route('admin.dokter.store'), [
                ...$data,
                'spesialisasi' => str_repeat('a', 51),
            ])
            ->assertRedirect(route('admin.dokter.create'))
            ->assertSessionHasErrors(['spesialisasi' => 'Spesialisasi paling banyak 50 karakter.']);
    }

    public function test_duplicate_username_is_rejected_when_creating_a_doctor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['username' => 'sudah_ada']);

        $this->actingAs($admin)
            ->from(route('admin.dokter.create'))
            ->post(route('admin.dokter.store'), [
                'nama_dokter' => 'Dokter Duplikat',
                'spesialisasi' => 'Umum',
                'username' => 'sudah_ada',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.dokter.create'))
            ->assertSessionHasErrors(['username' => 'Username tersebut sudah digunakan.']);

        $this->assertDatabaseMissing('dokter', ['nama_dokter' => 'Dokter Duplikat']);
    }

    public function test_doctor_with_a_practice_schedule_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dokter = $this->createDokter();
        $layanan = Layanan::create(['nama_layanan' => 'Layanan Uji']);
        JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => 'senin',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'kuota_per_slot' => 10,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.dokter.destroy', $dokter))
            ->assertRedirect(route('admin.dokter.index'))
            ->assertSessionHas('error', 'Dokter tidak dapat dihapus karena masih memiliki jadwal praktik.');

        $this->assertDatabaseHas('dokter', ['id_dokter' => $dokter->id_dokter]);
        $this->assertDatabaseHas('users', ['id_user' => $dokter->id_user]);
    }

    public function test_doctor_without_a_practice_schedule_and_its_account_can_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dokter = $this->createDokter();

        $this->actingAs($admin)
            ->delete(route('admin.dokter.destroy', $dokter))
            ->assertRedirect(route('admin.dokter.index'));

        $this->assertDatabaseMissing('dokter', ['id_dokter' => $dokter->id_dokter]);
        $this->assertDatabaseMissing('users', ['id_user' => $dokter->id_user]);
    }

    public function test_admin_can_create_another_admin_and_reset_the_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.akun-admin.store'), [
                'username' => 'admin_baru',
                'password' => 'kata_sandi_baru',
                'password_confirmation' => 'kata_sandi_baru',
            ])
            ->assertRedirect(route('admin.akun-admin.index'));

        $akun = User::query()->where('username', 'admin_baru')->firstOrFail();
        $this->assertSame('admin', $akun->role);
        $this->assertTrue(Hash::check('kata_sandi_baru', $akun->password_hash));

        $this->put(route('admin.akun-admin.update', $akun), [
            'password' => 'kata_sandi_reset',
            'password_confirmation' => 'kata_sandi_reset',
        ])->assertRedirect(route('admin.akun-admin.index'));

        $akun->refresh();
        $this->assertTrue(Hash::check('kata_sandi_reset', $akun->password_hash));
        $this->assertFalse(Hash::check('kata_sandi_baru', $akun->password_hash));
        $this->assertArrayNotHasKey('password_hash', $akun->toArray());
    }

    public function test_admin_cannot_delete_themselves_or_the_last_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adminLain = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.akun-admin.destroy', $admin))
            ->assertRedirect(route('admin.akun-admin.index'))
            ->assertSessionHas('error', 'Akun Admin yang sedang digunakan tidak dapat dihapus.');

        $adminLain->delete();

        $this->delete(route('admin.akun-admin.destroy', $admin))
            ->assertRedirect(route('admin.akun-admin.index'))
            ->assertSessionHas('error', 'Akun Admin terakhir tidak dapat dihapus.');

        $this->assertDatabaseHas('users', ['id_user' => $admin->id_user, 'role' => 'admin']);
    }

    public function test_patients_and_doctors_receive_forbidden_for_new_admin_routes(): void
    {
        foreach (['pasien', 'dokter'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.pasien.index'))
                ->assertForbidden();
            $this->get(route('admin.dokter.index'))->assertForbidden();
            $this->get(route('admin.akun-admin.index'))->assertForbidden();
        }
    }

    public function test_doctor_and_admin_account_pages_render_with_shared_dashboard_components(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dokter = $this->createDokter();
        $akunAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dokter.index'))
            ->assertOk()
            ->assertSee('Data Dokter')
            ->assertSee('Nama Dokter')
            ->assertSee('Spesialisasi')
            ->assertSee('Username Akun')
            ->assertSee('Jadwal Praktik')
            ->assertSee('Belum ada jadwal')
            ->assertSee($dokter->user->username);
        $this->get(route('admin.dokter.create'))->assertOk()->assertSee('Tambah dokter dan akun');
        $this->get(route('admin.dokter.edit', $dokter))->assertOk()->assertSee('Ubah data dokter');

        $this->get(route('admin.akun-admin.index'))
            ->assertOk()
            ->assertSee('Akun Admin')
            ->assertSee($akunAdmin->username);
        $this->get(route('admin.akun-admin.create'))->assertOk()->assertSee('Tambah akun Admin');
        $this->get(route('admin.akun-admin.edit', $akunAdmin))->assertOk()->assertSee('Atur ulang kata sandi');
    }

    private function createPasien(string $nama = 'Pasien Uji', string $nik = '1234567890123456'): Pasien
    {
        return Pasien::create([
            'nama_lengkap' => $nama,
            'nik' => $nik,
            'no_whatsapp' => '081234567890',
        ]);
    }

    private function createDokter(string $nama = 'Dokter Uji'): Dokter
    {
        $user = User::factory()->create(['role' => 'dokter']);

        return Dokter::create([
            'id_user' => $user->id_user,
            'nama_dokter' => $nama,
            'spesialisasi' => 'Umum',
        ]);
    }

    public function test_practice_schedule_summary_groups_days_and_sessions(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Layanan Ringkasan']);
        $dokterSetiapHari = $this->createDokter('Dokter Setiap Hari');
        $dokterHariKerja = $this->createDokter('Dokter Hari Kerja');
        $dokterTigaHari = $this->createDokter('Dokter Tiga Hari');
        $dokterTanpaJadwal = $this->createDokter('Dokter Tanpa Jadwal');

        foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari) {
            $this->createJadwalRingkasan($dokterSetiapHari, $layanan, $hari, '07:00', '10:00');
            $this->createJadwalRingkasan($dokterSetiapHari, $layanan, $hari, '16:00', '21:00');
        }

        foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat'] as $hari) {
            $this->createJadwalRingkasan($dokterHariKerja, $layanan, $hari, '18:00', '20:00');
        }

        foreach (['senin', 'rabu', 'jumat'] as $hari) {
            $this->createJadwalRingkasan($dokterTigaHari, $layanan, $hari, '18:00', '20:00');
        }

        $this->assertSame(
            ['Setiap hari: 07.00–10.00 dan 16.00–21.00 WITA'],
            $dokterSetiapHari->ringkasanJadwalPraktik()
        );
        $this->assertSame(
            ['Senin–Jumat: 18.00–20.00 WITA'],
            $dokterHariKerja->ringkasanJadwalPraktik()
        );
        $this->assertSame(
            ['Senin, Rabu, Jumat: 18.00–20.00 WITA'],
            $dokterTigaHari->ringkasanJadwalPraktik()
        );
        $this->assertSame([], $dokterTanpaJadwal->ringkasanJadwalPraktik());
    }

    private function createJadwalRingkasan(
        Dokter $dokter,
        Layanan $layanan,
        string $hari,
        string $mulai,
        string $selesai
    ): JadwalPraktik {
        return JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'kuota_per_slot' => 10,
        ]);
    }
}
