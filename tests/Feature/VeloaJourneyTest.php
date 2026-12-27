<?php

namespace Tests\Feature;

use App\Http\Controllers\JourneyController;
use App\Models\AsesmenPengguna;
use App\Models\RencanaLatihan;
use App\Models\SesiLatihan;
use App\Models\TargetLatihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VeloaJourneyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{user: User, asesmen: AsesmenPengguna, target: TargetLatihan, rencana: RencanaLatihan, sesi1: SesiLatihan, sesi2: SesiLatihan}
     */
    private function siapkanRencanaLengkap(string $prefix = ''): array
    {
        $user = User::factory()->create();

        $asesmen = AsesmenPengguna::create([
            'pengguna_id' => $user->id,
            'pengalaman' => 'Pemula',
            'riwayat_latihan' => 'Lari 3x seminggu',
            'ketersediaan_waktu' => '3 hari/minggu',
            'tanggal_asesmen' => now(),
        ]);

        $target = TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 10.00,
            'tanggal_perlombaan' => now()->addDays(60)->toDateString(),
            'target_waktu' => '01:00:00',
        ]);

        $rencana = RencanaLatihan::create([
            'target_id' => $target->id_target,
            'asesmen_id' => $asesmen->id_asesmen,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(56)->toDateString(),
        ]);

        $sesi1 = SesiLatihan::create([
            'rencana_id' => $rencana->id_rencana,
            'fase' => 'Dasar',
            'minggu_ke' => 1,
            'tanggal_sesi' => now()->addDays(1)->toDateString(),
            'waktu_sesi' => '06:00:00',
            'tujuan_sesi' => $prefix.'Lari Santai Aerobik',
            'durasi_menit' => 30,
            'intensitas' => 'Ringan',
            'tips_latihan' => 'Jaga napas tetap nyaman.',
            'instruksi_pemanasan' => 'Jalan cepat 5 menit.',
            'instruksi_latihan_inti' => 'Lari santai 30 menit.',
            'instruksi_pendinginan' => 'Peregangan ringan 5 menit.',
            'status_sesi' => 'terencana',
        ]);

        $sesi2 = SesiLatihan::create([
            'rencana_id' => $rencana->id_rencana,
            'fase' => 'Pembangunan',
            'minggu_ke' => 2,
            'tanggal_sesi' => now()->addDays(8)->toDateString(),
            'waktu_sesi' => null,
            'tujuan_sesi' => $prefix.'Tempo Run',
            'durasi_menit' => 45,
            'intensitas' => 'Sedang',
            'instruksi_latihan_inti' => 'Tempo 20 menit di tengah sesi.',
            'status_sesi' => 'selesai',
        ]);

        return compact('user', 'asesmen', 'target', 'rencana', 'sesi1', 'sesi2');
    }

    public function test_guest_cannot_access_veloa_journey(): void
    {
        $this->get('/perjalanan-latihan')->assertRedirect('/login');
    }

    public function test_user_without_target_and_assessment_sees_incomplete_notice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Rencana latihan belum tersedia')
            ->assertSee('Target atau data asesmen perlu dilengkapi');
    }

    public function test_user_with_target_but_without_assessment_sees_incomplete_notice(): void
    {
        $user = User::factory()->create();
        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 5.00,
            'tanggal_perlombaan' => now()->addDays(30)->toDateString(),
            'target_waktu' => '00:35:00',
        ]);

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Rencana latihan belum tersedia')
            ->assertSee('Target atau data asesmen perlu dilengkapi');
    }

    public function test_user_with_assessment_but_without_target_sees_incomplete_notice(): void
    {
        $user = User::factory()->create();
        AsesmenPengguna::create([
            'pengguna_id' => $user->id,
            'pengalaman' => 'Pemula',
            'riwayat_latihan' => 'Jalan sehat',
            'ketersediaan_waktu' => '2 hari/minggu',
            'tanggal_asesmen' => now(),
        ]);

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Rencana latihan belum tersedia')
            ->assertSee('Target atau data asesmen perlu dilengkapi');
    }

    public function test_user_with_target_and_assessment_but_no_plan_sees_notice(): void
    {
        $user = User::factory()->create();
        AsesmenPengguna::create([
            'pengguna_id' => $user->id,
            'pengalaman' => 'Pemula',
            'riwayat_latihan' => 'Jalan sehat',
            'ketersediaan_waktu' => '2 hari/minggu',
            'tanggal_asesmen' => now(),
        ]);
        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 5.00,
            'tanggal_perlombaan' => now()->addDays(30)->toDateString(),
            'target_waktu' => '00:35:00',
        ]);

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Rencana latihan belum tersedia')
            ->assertSee('Rencana latihan belum tersedia untuk target dan asesmenmu saat ini.')
            ->assertDontSee('Susun Rencana Latihan')
            ->assertDontSee('Template yang cocok');

        $this->actingAs($user)
            ->post('/perjalanan-latihan/susun', [
                'hari_latihan' => [1, 3, 5],
                'durasi_maksimum_menit' => 50,
            ])
            ->assertNotFound();

        $this->assertNull(Route::getRoutes()->getByName('journey.generate'));
        $this->assertDatabaseCount('rencana_latihan', 0);
        $this->assertDatabaseCount('sesi_latihan', 0);
    }

    public function test_authenticated_user_can_view_training_plan_phase_timeline_and_sessions(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $lain = $this->siapkanRencanaLengkap('OrangLain ');

        $this->actingAs($data['user'])
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Garis Waktu Fase Latihan')
            ->assertSee('Lari Santai Aerobik')
            ->assertSee('Tempo Run')
            ->assertSee('Waktu belum ditentukan')
            ->assertSee('75')
            ->assertDontSee('OrangLain Lari Santai Aerobik');
    }

    public function test_logic_class_models_map_attributes_and_methods_correctly(): void
    {
        $data = $this->siapkanRencanaLengkap();

        $asesmen = AsesmenPengguna::getByPengguna($data['user']->id);
        $target = TargetLatihan::getByPengguna($data['user']->id);
        $rencana = RencanaLatihan::getByTargetAndAsesmen($target->id_target, $asesmen->id_asesmen);

        $this->assertSame($data['user']->id, $asesmen->id_pengguna);
        $this->assertSame($data['user']->id, $target->id_pengguna);
        $this->assertSame('10.00', $target->jarak_target);
        $this->assertSame($data['rencana']->id_rencana, $rencana->id_rencana);
        $this->assertSame($target->id_target, $rencana->id_target);
        $this->assertSame($asesmen->id_asesmen, $rencana->id_asesmen);
        $this->assertSame($rencana->id_rencana, $data['sesi1']->id_rencana);
        $this->assertStringContainsString('Lari santai 30 menit.', $data['sesi1']->instruksi_latihan);
    }

    public function test_filter_fase_dan_minggu_shows_matching_sessions_and_weekly_load(): void
    {
        $data = $this->siapkanRencanaLengkap();

        $this->actingAs($data['user'])
            ->get(route('journey.filter', [
                'id_rencana' => $data['rencana']->id_rencana,
                'fase' => 'Dasar',
                'minggu_ke' => 1,
            ]))
            ->assertOk()
            ->assertSee('Lari Santai Aerobik')
            ->assertDontSee('Tempo Run')
            ->assertSee('Minggu 1')
            ->assertSee('30');
    }

    public function test_filter_with_only_week_excludes_other_weeks(): void
    {
        $data = $this->siapkanRencanaLengkap();

        $this->actingAs($data['user'])
            ->get(route('journey.filter', [
                'id_rencana' => $data['rencana']->id_rencana,
                'minggu_ke' => 2,
            ]))
            ->assertOk()
            ->assertSee('Tempo Run')
            ->assertDontSee('Lari Santai Aerobik')
            ->assertSee('45');
    }

    public function test_calendar_displays_sessions_and_all_statuses_for_owner_only(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $lain = $this->siapkanRencanaLengkap('Rahasia ');

        SesiLatihan::create([
            'rencana_id' => $data['rencana']->id_rencana,
            'fase' => 'Puncak',
            'minggu_ke' => 3,
            'tanggal_sesi' => now()->addDays(15)->toDateString(),
            'waktu_sesi' => null,
            'tujuan_sesi' => 'Sesi Terlewat Uji',
            'durasi_menit' => 20,
            'intensitas' => 'Ringan',
            'instruksi_latihan_inti' => 'Pemulihan.',
            'status_sesi' => 'terlewat',
        ]);

        $this->actingAs($data['user'])
            ->get(route('journey.calendar', $data['rencana']->id_rencana))
            ->assertOk()
            ->assertSee('Kalender Latihan')
            ->assertSee('Terencana')
            ->assertSee('Selesai')
            ->assertSee('Terlewat')
            ->assertSee('Waktu belum ditentukan')
            ->assertDontSee('Rahasia Lari Santai Aerobik');
    }

    public function test_edit_schedule_displays_session_detail_and_form(): void
    {
        $data = $this->siapkanRencanaLengkap();

        $this->actingAs($data['user'])
            ->get(route('journey.edit', $data['sesi1']->id_sesi))
            ->assertOk()
            ->assertSee('Detail Sesi')
            ->assertSee('Lari Santai Aerobik')
            ->assertSee('Jalan cepat 5 menit.')
            ->assertSee('Jaga napas tetap nyaman.')
            ->assertSee('Periksa Jadwal');
    }

    public function test_check_schedule_validates_without_saving_and_requests_confirmation(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $tanggalLama = $data['sesi1']->tanggal_sesi->toDateString();
        $tanggalBaru = now()->addDays(3)->toDateString();

        $this->actingAs($data['user'])
            ->post(route('journey.check', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                'tanggal_baru' => $tanggalBaru,
                'waktu_baru' => '07:30',
            ])
            ->assertOk()
            ->assertSee('Konfirmasi Perubahan Jadwal');

        $this->assertSame($tanggalLama, $data['sesi1']->fresh()->tanggal_sesi->toDateString());
    }

    public function test_validate_schedule_self_call_checks_completeness_and_format(): void
    {
        $controller = new JourneyController;

        $kosong = $controller->validateSchedule('', '');
        $this->assertFalse($kosong['valid']);
        $this->assertArrayHasKey('tanggal_baru', $kosong['errors']);

        $valid = $controller->validateSchedule('2027-01-15', null);
        $this->assertTrue($valid['valid']);
        $this->assertSame([], $valid['errors']);
    }

    public function test_invalid_schedule_is_rejected_and_keeps_old_schedule(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $tanggalLama = $data['sesi1']->tanggal_sesi->toDateString();

        $this->actingAs($data['user'])
            ->post(route('journey.check', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                'tanggal_baru' => 'bukan-tanggal',
                'waktu_baru' => '99:99',
            ])
            ->assertOk()
            ->assertSee('Format tanggal sesi baru tidak valid.')
            ->assertSee('Format waktu sesi baru tidak valid (HH:MM).');

        $this->assertSame($tanggalLama, $data['sesi1']->fresh()->tanggal_sesi->toDateString());
    }

    public function test_confirm_schedule_updates_same_row_and_shows_updated_calendar(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $idSesiAwal = $data['sesi1']->id_sesi;
        $tanggalBaru = now()->addDays(4)->toDateString();

        $this->actingAs($data['user'])
            ->post(route('journey.confirm', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $idSesiAwal]), [
                'tanggal_baru' => $tanggalBaru,
                'waktu_baru' => '08:15',
            ])
            ->assertOk()
            ->assertSee('Jadwal sesi latihan berhasil diperbarui.')
            ->assertSee('Diubah');

        $this->assertDatabaseCount('sesi_latihan', 2);
        $sesi = $data['sesi1']->fresh();
        $this->assertSame($idSesiAwal, $sesi->id_sesi);
        $this->assertSame($tanggalBaru, $sesi->tanggal_sesi->toDateString());
        $this->assertSame('08:15', substr((string) $sesi->waktu_sesi, 0, 5));
        $this->assertSame('diubah', $sesi->status_sesi);
    }

    public function test_cancelling_schedule_change_keeps_old_schedule_and_shows_notice(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $tanggalLama = $data['sesi1']->tanggal_sesi->toDateString();

        $this->actingAs($data['user'])
            ->post(route('journey.check', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                'tanggal_baru' => now()->addDays(10)->toDateString(),
                'waktu_baru' => '09:00',
            ])
            ->assertOk();

        $this->actingAs($data['user'])
            ->get(route('journey.calendar', ['id_rencana' => $data['rencana']->id_rencana, 'batal' => 1]))
            ->assertOk()
            ->assertSee('Perubahan jadwal dibatalkan. Jadwal sebelumnya tetap dipertahankan.');

        $sesi = $data['sesi1']->fresh();
        $this->assertSame($tanggalLama, $sesi->tanggal_sesi->toDateString());
        $this->assertSame('terencana', $sesi->status_sesi);
    }

    public function test_save_failure_rolls_back_and_preserves_old_schedule(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $tanggalLama = $data['sesi1']->tanggal_sesi->toDateString();
        $waktuLama = $data['sesi1']->waktu_sesi;

        SesiLatihan::saving(fn (): bool => false);

        try {
            $this->actingAs($data['user'])
                ->post(route('journey.confirm', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                    'tanggal_baru' => now()->addDays(5)->toDateString(),
                    'waktu_baru' => '17:00',
                ])
                ->assertOk()
                ->assertSee('Perubahan jadwal gagal disimpan. Jadwal sebelumnya tetap dipertahankan.');
        } finally {
            SesiLatihan::flushEventListeners();
        }

        $sesi = $data['sesi1']->fresh();
        $this->assertSame($tanggalLama, $sesi->tanggal_sesi->toDateString());
        $this->assertSame($waktuLama, $sesi->waktu_sesi);
        $this->assertSame('terencana', $sesi->status_sesi);
    }

    public function test_user_cannot_access_or_modify_another_users_session(): void
    {
        $data = $this->siapkanRencanaLengkap();
        $lain = $this->siapkanRencanaLengkap('Lain ');

        $this->actingAs($lain['user'])
            ->get(route('journey.edit', $data['sesi1']->id_sesi))
            ->assertForbidden();

        // Sekalipun pengguna lain memakai ID rencana miliknya sendiri, sesi tetap ditolak.
        $this->actingAs($lain['user'])
            ->post(route('journey.check', ['id_rencana' => $lain['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                'tanggal_baru' => now()->addDays(5)->toDateString(),
                'waktu_baru' => '09:00',
            ])
            ->assertForbidden();

        $this->actingAs($lain['user'])
            ->post(route('journey.confirm', ['id_rencana' => $data['rencana']->id_rencana, 'id_sesi' => $data['sesi1']->id_sesi]), [
                'tanggal_baru' => now()->addDays(5)->toDateString(),
                'waktu_baru' => '09:00',
            ])
            ->assertForbidden();
    }
}
