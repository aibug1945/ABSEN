<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceSystemTest extends TestCase
{
    use RefreshDatabase;

    private function samplePhotoDataUrl(): string
    {
        // Minimal valid PNG payload padded to > 500 bytes
        $pngHeader = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
        $padded = $pngHeader . str_repeat("\0", 600);

        return 'data:image/png;base64,' . base64_encode($padded);
    }

    public function test_pendaftaran_mandiri_menunggu_persetujuan_admin_dan_tidak_bisa_login_dulu(): void
    {
        $this->get('/register')->assertOk();

        $res = $this->post('/register', [
            'name' => 'Budi Pos Bakum',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'category' => User::CATEGORY_POS_BAKUM,
        ]);

        $res->assertRedirect('/login');

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(User::STATUS_PENDING, $user->status);
        $this->assertEquals(User::CATEGORY_POS_BAKUM, $user->category);

        // Coba login sebelum di-approve -> harus gagal
        $loginRes = $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);
        $loginRes->assertSessionHas('warning');
        $this->assertGuest();
    }

    public function test_admin_bisa_approve_user_kelola_lokasi_dan_jadwal(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_APPROVED,
        ]);

        $pending = User::create([
            'name' => 'Siti Outsourcing',
            'email' => 'siti@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_USER,
            'category' => User::CATEGORY_OUTSOURCING,
            'status' => User::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();

        // Admin tambah lokasi baru
        $this->actingAs($admin)->post('/admin/locations', [
            'name' => 'Gedung Kantor A',
            'address' => 'Jl. Merdeka No. 1',
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
            'radius_meters' => 100,
            'target_category' => Location::CATEGORY_ALL,
            'is_active' => 1,
        ])->assertRedirect();

        $location = Location::where('name', 'Gedung Kantor A')->first();
        $this->assertNotNull($location);

        // Admin tambah jadwal baru
        $this->actingAs($admin)->post('/admin/schedules', [
            'name' => 'Shift Pagi Outsourcing',
            'target_category' => User::CATEGORY_OUTSOURCING,
            'check_in_time' => '07:00',
            'check_out_time' => '15:00',
            'late_tolerance_minutes' => 10,
            'work_days' => [1, 2, 3, 4, 5, 6],
            'is_default' => 1,
            'is_active' => 1,
        ])->assertRedirect();

        $schedule = Schedule::where('name', 'Shift Pagi Outsourcing')->first();
        $this->assertNotNull($schedule);

        // Admin approve user
        $this->actingAs($admin)->post("/admin/users/{$pending->id}/approve", [
            'category' => User::CATEGORY_OUTSOURCING,
            'schedule_id' => $schedule->id,
            'location_id' => $location->id,
        ])->assertRedirect();

        $pending->refresh();
        $this->assertEquals(User::STATUS_APPROVED, $pending->status);
        $this->assertEquals($schedule->id, $pending->schedule_id);
        $this->assertEquals($location->id, $pending->location_id);
    }

    public function test_absensi_validasi_radius_gps_dan_foto_serta_export_laporan(): void
    {
        Storage::fake('public');

        $location = Location::create([
            'name' => 'Kantor Pusat',
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
            'radius_meters' => 100,
            'target_category' => Location::CATEGORY_ALL,
            'is_active' => true,
        ]);

        Schedule::create([
            'name' => 'Reguler',
            'target_category' => Location::CATEGORY_ALL,
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'late_tolerance_minutes' => 15,
            'work_days' => [1, 2, 3, 4, 5],
            'is_default' => true,
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Andi Pos Bakum',
            'email' => 'andi@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_USER,
            'category' => User::CATEGORY_POS_BAKUM,
            'status' => User::STATUS_APPROVED,
        ]);

        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@absensi.local',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_APPROVED,
        ]);

        // User tidak boleh masuk halaman admin
        $this->actingAs($user)->get('/admin/dashboard')->assertRedirect('/absensi');

        // User buka halaman absensi, riwayat, profil
        $this->actingAs($user)->get('/absensi')->assertOk();
        $this->actingAs($user)->get('/riwayat')->assertOk();
        $this->actingAs($user)->get('/profil')->assertOk();

        // 1. Coba absen di LUAR radius (~1 km jauhnya) -> harus ditolak 422
        $outsideRes = $this->actingAs($user)->postJson('/absensi', [
            'type' => 'in',
            'latitude' => -6.2100000,
            'longitude' => 106.8166667,
            'photo' => $this->samplePhotoDataUrl(),
        ]);
        $outsideRes->assertStatus(422)->assertJson(['ok' => false]);

        // 2. Absen MASUK di DALAM radius (~15m) -> harus berhasil
        $inRes = $this->actingAs($user)->postJson('/absensi', [
            'type' => 'in',
            'latitude' => -6.2001000,
            'longitude' => 106.8166667,
            'photo' => $this->samplePhotoDataUrl(),
            'notes' => 'Hadir tepat di kantor',
        ]);
        $inRes->assertOk()->assertJson(['ok' => true]);

        $attendance = Attendance::where('user_id', $user->id)->first();
        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->check_in_at);
        $this->assertEquals($location->id, $attendance->location_id);
        Storage::disk('public')->assertExists($attendance->check_in_photo);

        // 3. Coba absen masuk dua kali -> ditolak
        $dupRes = $this->actingAs($user)->postJson('/absensi', [
            'type' => 'in',
            'latitude' => -6.2001000,
            'longitude' => 106.8166667,
            'photo' => $this->samplePhotoDataUrl(),
        ]);
        $dupRes->assertStatus(422);

        // 4. Absen PULANG di dalam radius -> berhasil
        $outRes = $this->actingAs($user)->postJson('/absensi', [
            'type' => 'out',
            'latitude' => -6.2000500,
            'longitude' => 106.8166667,
            'photo' => $this->samplePhotoDataUrl(),
        ]);
        $outRes->assertOk()->assertJson(['ok' => true]);

        $attendance->refresh();
        $this->assertNotNull($attendance->check_out_at);
        Storage::disk('public')->assertExists($attendance->check_out_photo);

        // 5. Admin lihat rekap, cetak, dan export CSV
        $this->actingAs($admin)->get('/admin/attendances')->assertOk();
        $this->actingAs($admin)->get('/admin/attendances/print')->assertOk();
        $exportRes = $this->actingAs($admin)->get('/admin/attendances/export?category=pos_bakum');
        $exportRes->assertOk();
        $csvContent = $exportRes->streamedContent();
        $this->assertStringContainsString('Andi Pos Bakum', $csvContent);
        $this->assertStringContainsString('Pos Bakum', $csvContent);
    }
}
