<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\RencanaLatihan;
use App\Models\SesiLatihan;
use App\Models\TargetLatihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VeloaTodayTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{asesmen: AsesmenPengguna, target: TargetLatihan, rencana: RencanaLatihan}
     */
    private function buatRencanaUntuk(User $user): array
    {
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

        return compact('asesmen', 'target', 'rencana');
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatSesi(RencanaLatihan $rencana, array $override = []): SesiLatihan
    {
        return SesiLatihan::create(array_merge([
            'rencana_id' => $rencana->id_rencana,
            'fase' => 'Dasar',
            'minggu_ke' => 1,
            'tanggal_sesi' => now()->toDateString(),
            'waktu_sesi' => '06:00:00',
            'tujuan_sesi' => 'Lari Santai Aerobik',
            'durasi_menit' => 30,
            'intensitas' => 'Ringan',
            'tips_latihan' => 'Jaga napas tetap nyaman.',
            'instruksi_pemanasan' => 'Jalan cepat 5 menit.',
            'instruksi_latihan_inti' => 'Lari santai 30 menit.',
            'instruksi_pendinginan' => 'Peregangan ringan 5 menit.',
            'status_sesi' => 'terencana',
        ], $override));
    }

    public function test_guest_cannot_access_today_and_log(): void
    {
        $this->get('/latihan-hari-ini')->assertRedirect('/login');
        $this->get('/latihan-hari-ini/sesi/1')->assertRedirect('/login');
        $this->get('/catat-aktivitas')->assertRedirect('/login');
        $this->get('/catat-aktivitas?sesi=1')->assertRedirect('/login');
    }

    public function test_user_without_sessions_today_sees_friendly_notice_only(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->subDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Kemarin',
        ]);
        $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->addDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Besok',
        ]);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain)['rencana'];
        $this->buatSesi($rencanaLain, ['tujuan_sesi' => 'Rahasia Orang Lain']);

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('Latihan Hari Ini')
            ->assertSee('Belum ada sesi latihan hari ini')
            ->assertSee('Tidak ada sesi latihan yang dijadwalkan pada hari ini.')
            ->assertSee('Kembali ke Perjalanan Latihan')
            ->assertSee(route('journey.index'), false)
            ->assertDontSee('Sesi Kemarin')
            ->assertDontSee('Sesi Besok')
            ->assertDontSee('Rahasia Orang Lain');
    }

    public function test_today_displays_all_owned_sessions_structured_and_ordered_for_today(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $sesiSore = $this->buatSesi($rencana, [
            'fase' => 'Pembangunan',
            'minggu_ke' => 2,
            'waktu_sesi' => '09:00:00',
            'tujuan_sesi' => 'Sesi Sore',
            'durasi_menit' => 45,
            'intensitas' => 'Sedang',
            'status_sesi' => 'selesai',
            'instruksi_latihan_inti' => 'Tempo 20 menit di tengah sesi.',
        ]);

        $sesiPagi = $this->buatSesi($rencana, [
            'waktu_sesi' => '06:00:00',
            'tujuan_sesi' => 'Sesi Pagi',
            'durasi_menit' => 30,
            'intensitas' => 'Ringan',
            'status_sesi' => 'terencana',
        ]);

        $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->subDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Kemarin',
        ]);
        $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->addDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Besok',
        ]);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain)['rencana'];
        $this->buatSesi($rencanaLain, [
            'tujuan_sesi' => 'Rahasia Orang Lain',
            'instruksi_latihan_inti' => 'Instruksi rahasia orang lain.',
        ]);

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('2 sesi terjadwal hari ini')
            ->assertSeeInOrder(['Sesi Pagi', 'Sesi Sore'])
            ->assertSee('Dasar · Minggu 1')
            ->assertSee('Pembangunan · Minggu 2')
            ->assertSee('Waktu')
            ->assertSee('06:00')
            ->assertSee('09:00')
            ->assertSee('Durasi')
            ->assertSee('30 menit')
            ->assertSee('45 menit')
            ->assertSee('Panduan Intensitas')
            ->assertSee('Ringan')
            ->assertSee('Sedang')
            ->assertSee('Status')
            ->assertSee('Terencana')
            ->assertSee('Selesai')
            ->assertSee('Pemanasan')
            ->assertSee('Jalan cepat 5 menit.')
            ->assertSee('Latihan Inti')
            ->assertSee('Lari santai 30 menit.')
            ->assertSee('Tempo 20 menit di tengah sesi.')
            ->assertSee('Pendinginan')
            ->assertSee('Peregangan ringan 5 menit.')
            ->assertSee('Tips Latihan')
            ->assertSee('Jaga napas tetap nyaman.')
            ->assertSee(route('today.show', $sesiPagi->id_sesi), false)
            ->assertSee(route('log.index', ['sesi' => $sesiPagi->id_sesi]), false)
            ->assertSee(route('today.show', $sesiSore->id_sesi), false)
            ->assertSee(route('log.index', ['sesi' => $sesiSore->id_sesi]), false)
            ->assertDontSee('Sesi Kemarin')
            ->assertDontSee('Sesi Besok')
            ->assertDontSee('Rahasia Orang Lain')
            ->assertDontSee('Instruksi rahasia orang lain.');

        $this->assertDatabaseCount('sesi_latihan', 5);
    }

    public function test_optional_session_fields_are_only_rendered_when_filled(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $sesi = $this->buatSesi($rencana, [
            'tujuan_sesi' => 'Sesi Opsional',
            'waktu_sesi' => null,
            'intensitas' => 'Sedang',
            'tips_latihan' => null,
            'instruksi_pemanasan' => null,
            'instruksi_latihan_inti' => 'Latihan inti wajib tampil.',
            'instruksi_pendinginan' => null,
        ]);

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('Sesi Opsional')
            ->assertSee('Waktu belum ditentukan')
            ->assertSee('Latihan inti wajib tampil.')
            ->assertDontSee('data-instruction="pemanasan"', false)
            ->assertDontSee('data-instruction="pendinginan"', false)
            ->assertDontSee('data-instruction="tips"', false);

        $this->actingAs($user)
            ->get(route('today.show', $sesi->id_sesi))
            ->assertOk()
            ->assertSee('Sesi Opsional')
            ->assertSee('Waktu belum ditentukan')
            ->assertSee('Latihan inti wajib tampil.')
            ->assertDontSee('data-instruction="pemanasan"', false)
            ->assertDontSee('data-instruction="pendinginan"', false)
            ->assertDontSee('data-instruction="tips"', false);
    }

    public function test_today_detail_displays_complete_owned_session_and_log_link(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $sesi = $this->buatSesi($rencana, [
            'fase' => 'Puncak',
            'minggu_ke' => 4,
            'waktu_sesi' => '18:30:00',
            'tujuan_sesi' => 'Detil Lengkap Hari Ini',
            'durasi_menit' => 40,
            'intensitas' => 'Intensitas Uji Khusus',
            'tips_latihan' => 'Minum air sebelum mulai.',
            'instruksi_pemanasan' => 'Pemanasan dinamis 7 menit.',
            'instruksi_latihan_inti' => 'Lari interval 8 putaran.',
            'instruksi_pendinginan' => 'Jalan kaki 5 menit lalu regang.',
            'status_sesi' => 'diubah',
        ]);

        $this->actingAs($user)
            ->get(route('today.show', $sesi->id_sesi))
            ->assertOk()
            ->assertSee('Detail Sesi Latihan')
            ->assertSee('Detil Lengkap Hari Ini')
            ->assertSee('Puncak · Minggu 4')
            ->assertSee('18:30')
            ->assertSee('40 menit')
            ->assertSee('Intensitas Uji Khusus')
            ->assertSee('Diubah')
            ->assertSee('Pemanasan dinamis 7 menit.')
            ->assertSee('Lari interval 8 putaran.')
            ->assertSee('Jalan kaki 5 menit lalu regang.')
            ->assertSee('Minum air sebelum mulai.')
            ->assertSee('Catat Aktivitas')
            ->assertSee(route('log.index', ['sesi' => $sesi->id_sesi]), false)
            ->assertSee(route('today.index'), false);
    }

    public function test_invalid_nonexistent_or_non_today_detail_shows_notice_without_leaking_session(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $kemarin = $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->subDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Kemarin Rahasia',
            'instruksi_latihan_inti' => 'Instruksi kemarin rahasia.',
        ]);
        $besok = $this->buatSesi($rencana, [
            'tanggal_sesi' => now()->addDay()->toDateString(),
            'tujuan_sesi' => 'Sesi Besok Rahasia',
            'instruksi_latihan_inti' => 'Instruksi besok rahasia.',
        ]);

        $this->actingAs($user)
            ->get(route('today.show', 'abc'))
            ->assertOk()
            ->assertSee('Sesi latihan tidak ditemukan')
            ->assertDontSee('data-detail-sesi', false);

        $this->actingAs($user)
            ->get(route('today.show', 999999))
            ->assertOk()
            ->assertSee('Sesi latihan tidak ditemukan')
            ->assertDontSee('data-detail-sesi', false);

        $this->actingAs($user)
            ->get(route('today.show', $kemarin->id_sesi))
            ->assertOk()
            ->assertSee('Sesi latihan bukan untuk hari ini')
            ->assertDontSee('Sesi Kemarin Rahasia')
            ->assertDontSee('Instruksi kemarin rahasia.');

        $this->actingAs($user)
            ->get(route('today.show', $besok->id_sesi))
            ->assertOk()
            ->assertSee('Sesi latihan bukan untuk hari ini')
            ->assertDontSee('Sesi Besok Rahasia')
            ->assertDontSee('Instruksi besok rahasia.');
    }

    public function test_user_cannot_view_or_reach_log_for_another_users_session(): void
    {
        $pemilik = User::factory()->create();
        $rencanaPemilik = $this->buatRencanaUntuk($pemilik)['rencana'];
        $sesiRahasia = $this->buatSesi($rencanaPemilik, [
            'tujuan_sesi' => 'Rahasia Pemilik',
            'instruksi_latihan_inti' => 'Instruksi rahasia pemilik.',
        ]);

        $lain = User::factory()->create();

        $this->actingAs($lain)
            ->get(route('today.show', $sesiRahasia->id_sesi))
            ->assertForbidden()
            ->assertSee('Akses sesi ditolak')
            ->assertSee('Kamu tidak memiliki akses ke sesi latihan ini.')
            ->assertDontSee('Rahasia Pemilik')
            ->assertDontSee('Instruksi rahasia pemilik.');

        $this->actingAs($lain)
            ->get(route('log.index', ['sesi' => $sesiRahasia->id_sesi]))
            ->assertForbidden()
            ->assertSee('Akses sesi ditolak')
            ->assertSee('Kamu tidak memiliki akses ke sesi latihan ini.')
            ->assertDontSee('Rahasia Pemilik')
            ->assertDontSee('Instruksi rahasia pemilik.');
    }

    public function test_log_page_has_full_activity_features_and_handles_session_selection(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];
        $sesi = $this->buatSesi($rencana, [
            'tujuan_sesi' => 'Sesi Milik Sendiri',
            'durasi_menit' => 25,
            'intensitas' => 'Ringan',
        ]);

        $this->actingAs($user)
            ->get(route('log.index', ['sesi' => $sesi->id_sesi]))
            ->assertOk()
            ->assertSee('Catat Aktivitas')
            ->assertSee('Sesi terkait')
            ->assertSee('Sesi Milik Sendiri')
            ->assertSee('25 menit')
            ->assertSee('Ringan')
            ->assertSee('Catat Manual')
            ->assertSee('Rekam dengan Record')
            ->assertSee('Riwayat Aktivitas')
            ->assertSee('Tandai Status Sesi Latihan')
            ->assertSee('0 catatan')
            ->assertSee('Belum ada catatan aktivitas.')
            ->assertSee('data-log-session="'.$sesi->id_sesi.'"', false)
            ->assertDontSee('Fitur pencatatan aktivitas belum tersedia')
            ->assertSee(route('today.index'), false)
            ->assertSee(route('journey.index'), false);

        $this->actingAs($user)
            ->get('/catat-aktivitas')
            ->assertOk()
            ->assertSee('Tanpa sesi (aktivitas mandiri)')
            ->assertSee('name="metode_pencatatan"', false)
            ->assertSee('value="manual"', false)
            ->assertSee('value="record"', false)
            ->assertSee('RPE (skala CR-10, 0–10)')
            ->assertDontSee('data-log-session=', false)
            ->assertDontSee('Fitur pencatatan aktivitas belum tersedia');

        $this->actingAs($user)
            ->get(route('log.index', ['sesi' => 'abc']))
            ->assertOk()
            ->assertSee('Sesi latihan yang akan dicatat tidak ditemukan atau sudah tidak tersedia.')
            ->assertDontSee('data-log-session=', false);

        $this->actingAs($user)
            ->get(route('log.index', ['sesi' => 999999]))
            ->assertOk()
            ->assertSee('Sesi latihan yang akan dicatat tidak ditemukan atau sudah tidak tersedia.')
            ->assertDontSee('data-log-session=', false);

        $this->actingAs($user)
            ->get('/catat-aktivitas/'.$sesi->id_sesi.'/ubah')
            ->assertNotFound();

        $this->actingAs($user)
            ->get('/catat-aktivitas/abc/ubah')
            ->assertNotFound();

        $this->assertDatabaseCount('sesi_latihan', 1);
    }

    public function test_today_routes_are_get_only_and_log_routes_use_expected_methods_without_side_effects(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];
        $sesi = $this->buatSesi($rencana);

        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('today.index')->methods());
        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('today.show')->methods());
        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('log.index')->methods());
        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('log.edit')->methods());
        $this->assertSame(['POST'], Route::getRoutes()->getByName('log.store')->methods());
        $this->assertSame(['POST'], Route::getRoutes()->getByName('log.store-record')->methods());
        $this->assertSame(['PUT'], Route::getRoutes()->getByName('log.update')->methods());
        $this->assertSame(['DELETE'], Route::getRoutes()->getByName('log.destroy')->methods());
        $this->assertSame(['PATCH'], Route::getRoutes()->getByName('log.session-status')->methods());

        $this->actingAs($user)->get('/latihan-hari-ini')->assertOk();
        $this->actingAs($user)->get(route('today.show', $sesi->id_sesi))->assertOk();
        $this->actingAs($user)->get(route('log.index'))->assertOk();

        $this->actingAs($user)->post('/latihan-hari-ini')->assertStatus(405);
        $this->actingAs($user)->post(route('today.show', $sesi->id_sesi))->assertStatus(405);

        $this->assertDatabaseCount('rencana_latihan', 1);
        $this->assertDatabaseCount('sesi_latihan', 1);
        $this->assertDatabaseCount('catatan_aktivitas', 0);

        $segar = $sesi->fresh();
        $this->assertSame($sesi->tanggal_sesi->toDateString(), $segar->tanggal_sesi->toDateString());
        $this->assertSame('terencana', $segar->status_sesi);
    }

    public function test_today_uses_application_timezone_boundaries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 23:59:59', config('app.timezone')));

        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];

        $this->buatSesi($rencana, [
            'tanggal_sesi' => '2026-12-24',
            'tujuan_sesi' => 'Sesi Dua Puluh Empat',
        ]);
        $this->buatSesi($rencana, [
            'tanggal_sesi' => '2026-12-25',
            'tujuan_sesi' => 'Sesi Dua Puluh Lima',
        ]);
        $this->buatSesi($rencana, [
            'tanggal_sesi' => '2026-12-26',
            'tujuan_sesi' => 'Sesi Dua Puluh Enam',
        ]);

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('Sesi Dua Puluh Lima')
            ->assertDontSee('Sesi Dua Puluh Empat')
            ->assertDontSee('Sesi Dua Puluh Enam');

        Carbon::setTestNow(Carbon::parse('2026-12-26 00:00:00', config('app.timezone')));

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('Sesi Dua Puluh Enam')
            ->assertDontSee('Sesi Dua Puluh Lima');

        Carbon::setTestNow(Carbon::parse('2026-12-25 18:00:00', config('app.timezone')));

        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('2026-12-25', now()->toDateString());
        $this->assertSame('2026-12-26', now()->copy()->setTimezone('Asia/Jakarta')->toDateString());

        $this->actingAs($user)
            ->get('/latihan-hari-ini')
            ->assertOk()
            ->assertSee('Sesi Dua Puluh Lima')
            ->assertDontSee('Sesi Dua Puluh Enam');
    }

    public function test_sesi_model_scope_and_helpers_only_match_owner_chain(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user)['rencana'];
        $sesi = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Model']);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain)['rencana'];
        $sesiLain = $this->buatSesi($rencanaLain, ['tujuan_sesi' => 'Sesi Model Lain']);

        $this->assertTrue($sesi->dimilikiOleh($user->id));
        $this->assertFalse($sesi->dimilikiOleh($lain->id));

        $milikPengguna = SesiLatihan::getByTanggalMilikPengguna(now()->toDateString(), $user->id);
        $this->assertCount(1, $milikPengguna);
        $this->assertSame($sesi->id_sesi, $milikPengguna->first()->id_sesi);

        $milikLain = SesiLatihan::getByTanggalMilikPengguna(now()->toDateString(), $lain->id);
        $this->assertCount(1, $milikLain);
        $this->assertSame($sesiLain->id_sesi, $milikLain->first()->id_sesi);
    }
}
