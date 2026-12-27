<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\RencanaLatihan;
use App\Models\SesiLatihan;
use App\Models\TargetLatihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VeloaConnectivityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function dataAsesmen(array $override = []): array
    {
        return array_merge([
            'pengalaman' => 'Pemula (6 bulan)',
            'riwayat_latihan' => 'Lari santai 3 kali seminggu, jarak terjauh 6 km.',
            'ketersediaan_waktu' => '3 hari per minggu, 45 menit per sesi',
        ], $override);
    }

    /**
     * @return array<string, string>
     */
    private function dataTarget(array $override = []): array
    {
        return array_merge([
            'olahraga' => 'lari',
            'jarak_target_km' => '10.00',
            'tanggal_perlombaan' => now()->addDays(35)->toDateString(),
            'target_waktu' => '01:00',
        ], $override);
    }

    private function siapkanPenggunaDenganAsesmenDanTarget(): User
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/onboarding', $this->dataAsesmen());
        $this->actingAs($user)->post('/target-saya', $this->dataTarget());

        return $user;
    }

    /**
     * @return array{rencana: RencanaLatihan, sesi: SesiLatihan}
     */
    private function buatRencanaDanSesi(User $user, string $judulSesi = 'Lari Santai Aerobik'): array
    {
        $asesmen = AsesmenPengguna::where('pengguna_id', $user->id)->firstOrFail();
        $target = TargetLatihan::where('pengguna_id', $user->id)->firstOrFail();

        $rencana = RencanaLatihan::firstOrCreate(
            [
                'target_id' => $target->id_target,
                'asesmen_id' => $asesmen->id_asesmen,
            ],
            [
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addDays(56)->toDateString(),
            ]
        );
        SesiLatihan::where('rencana_id', $rencana->id_rencana)->delete();

        $sesi = SesiLatihan::create([
            'rencana_id' => $rencana->id_rencana,
            'fase' => 'Dasar',
            'minggu_ke' => 1,
            'tanggal_sesi' => now()->addDays(1)->toDateString(),
            'waktu_sesi' => '06:00:00',
            'tujuan_sesi' => $judulSesi,
            'durasi_menit' => 30,
            'intensitas' => 'Ringan',
            'instruksi_pemanasan' => 'Jalan cepat 5 menit.',
            'instruksi_latihan_inti' => 'Lari santai 30 menit.',
            'instruksi_pendinginan' => 'Peregangan ringan 5 menit.',
            'status_sesi' => 'terencana',
        ]);

        return compact('rencana', 'sesi');
    }

    public function test_onboarding_and_goal_data_flow_into_veloa_gap(): void
    {
        $user = $this->siapkanPenggunaDenganAsesmenDanTarget();

        $this->actingAs($user)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertSee('Pemula (6 bulan)')
            ->assertSee('Lari')
            ->assertSee('10,00 km')
            ->assertSee('01:00:00')
            ->assertDontSee('Data belum lengkap untuk analisis jarak ke target');
    }

    public function test_journey_uses_plan_linked_to_logged_in_users_target_and_assessment(): void
    {
        $user = $this->siapkanPenggunaDenganAsesmenDanTarget();
        $this->buatRencanaDanSesi($user);

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Garis Waktu Fase Latihan')
            ->assertSee('Dasar')
            ->assertSee('Minggu 1')
            ->assertSee('Lari Santai Aerobik')
            ->assertSee('30');
    }

    public function test_plan_without_sessions_shows_empty_session_notice(): void
    {
        $user = $this->siapkanPenggunaDenganAsesmenDanTarget();
        $asesmen = AsesmenPengguna::where('pengguna_id', $user->id)->firstOrFail();
        $target = TargetLatihan::where('pengguna_id', $user->id)->firstOrFail();

        $rencana = RencanaLatihan::firstOrCreate(
            [
                'target_id' => $target->id_target,
                'asesmen_id' => $asesmen->id_asesmen,
            ],
            [
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addDays(56)->toDateString(),
            ]
        );
        SesiLatihan::where('rencana_id', $rencana->id_rencana)->delete();

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee('Belum ada sesi latihan pada pilihan fase atau minggu ini.')
            ->assertSee('0 sesi ditampilkan');
    }

    public function test_reassessment_updates_assessment_and_keeps_journey_plan_accessible(): void
    {
        $user = $this->siapkanPenggunaDenganAsesmenDanTarget();
        $dataRencana = $this->buatRencanaDanSesi($user);
        $idAsesmenAwal = AsesmenPengguna::where('pengguna_id', $user->id)->firstOrFail()->id_asesmen;

        $this->actingAs($user)
            ->post('/jarak-ke-target/asesmen-ulang', $this->dataAsesmen([
                'pengalaman' => 'Menengah (1 tahun)',
                'riwayat_latihan' => 'Rutin lari 4 kali seminggu.',
                'ketersediaan_waktu' => '4 hari per minggu, 60 menit per sesi',
            ]))
            ->assertRedirect(route('gap.index'));

        $asesmen = AsesmenPengguna::where('pengguna_id', $user->id)->firstOrFail();
        $this->assertSame($idAsesmenAwal, $asesmen->id_asesmen);
        $this->assertSame('Menengah (1 tahun)', $asesmen->pengalaman);
        $this->assertTrue($user->fresh()->hasCompletedAssessment());

        $this->actingAs($user->fresh())
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertSee('Menengah (1 tahun)');

        $this->actingAs($user)
            ->get('/perjalanan-latihan')
            ->assertOk()
            ->assertSee($dataRencana['sesi']->tujuan_sesi);
    }

    public function test_another_user_cannot_read_other_users_plan_or_sessions(): void
    {
        $pemilik = $this->siapkanPenggunaDenganAsesmenDanTarget();
        $data = $this->buatRencanaDanSesi($pemilik, 'Rahasia Pemilik');

        $lain = $this->siapkanPenggunaDenganAsesmenDanTarget();

        $this->actingAs($lain)
            ->get(route('journey.calendar', $data['rencana']->id_rencana))
            ->assertOk()
            ->assertSee('Rencana latihan tidak ditemukan atau bukan milik akunmu.')
            ->assertDontSee('Rahasia Pemilik');

        $this->actingAs($lain)
            ->get(route('journey.filter', $data['rencana']->id_rencana))
            ->assertOk()
            ->assertSee('Rencana latihan tidak ditemukan atau bukan milik akunmu.')
            ->assertDontSee('Rahasia Pemilik');
    }

    public function test_confirmed_schedule_change_is_visible_after_calendar_reload(): void
    {
        $user = $this->siapkanPenggunaDenganAsesmenDanTarget();
        $data = $this->buatRencanaDanSesi($user);
        $tanggalBaru = now()->addDays(4)->toDateString();

        $this->actingAs($user)
            ->post(route('journey.confirm', [
                'id_rencana' => $data['rencana']->id_rencana,
                'id_sesi' => $data['sesi']->id_sesi,
            ]), [
                'tanggal_baru' => $tanggalBaru,
                'waktu_baru' => '08:15',
            ])
            ->assertOk()
            ->assertSee('Jadwal sesi latihan berhasil diperbarui.');

        $this->actingAs($user)
            ->get(route('journey.calendar', $data['rencana']->id_rencana))
            ->assertOk()
            ->assertSee(Carbon::parse($tanggalBaru)->translatedFormat('d F Y'))
            ->assertSee('08:15')
            ->assertSee('Diubah');

        $sesi = $data['sesi']->fresh();
        $this->assertSame($tanggalBaru, $sesi->tanggal_sesi->toDateString());
        $this->assertSame('08:15', substr((string) $sesi->waktu_sesi, 0, 5));
        $this->assertSame('diubah', $sesi->status_sesi);
    }
}
