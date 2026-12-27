<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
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

    public function test_guest_cannot_access_onboarding_or_save_assessment(): void
    {
        $this->get('/onboarding')->assertRedirect('/login');
        $this->post('/onboarding', $this->dataAsesmen())->assertRedirect('/login');
        $this->assertDatabaseCount('asesmen_pengguna', 0);
    }

    public function test_user_without_assessment_sees_the_initial_assessment_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/onboarding')
            ->assertOk()
            ->assertSee('Asesmen kemampuan awal')
            ->assertSee('name="pengalaman"', false)
            ->assertSee('name="riwayat_latihan"', false)
            ->assertSee('name="ketersediaan_waktu"', false)
            ->assertSee('Simpan asesmen');
    }

    public function test_initial_assessment_is_saved_to_asesmen_pengguna_and_dashboard_status_is_updated(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->hasCompletedAssessment());

        $this->actingAs($user)
            ->post('/onboarding', $this->dataAsesmen())
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Asesmen kemampuan berhasil disimpan.');

        $this->assertDatabaseCount('asesmen_pengguna', 1);
        $this->assertDatabaseCount('user_profiles', 0);

        $asesmen = AsesmenPengguna::where('pengguna_id', $user->id)->first();
        $this->assertNotNull($asesmen);
        $this->assertSame('Pemula (6 bulan)', $asesmen->pengalaman);
        $this->assertNotNull($asesmen->tanggal_asesmen);

        $user->refresh();
        $this->assertTrue($user->hasCompletedAssessment());
        $this->assertSame($asesmen->id_asesmen, $user->asesmenPengguna->id_asesmen);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Asesmen awal sudah selesai pada')
            ->assertSee($asesmen->tanggal_asesmen->translatedFormat('d F Y'))
            ->assertDontSee('Asesmen kemampuan awal belum diselesaikan.');
    }

    public function test_dashboard_assessment_status_does_not_use_user_profiles_as_source(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([
            'experience' => 'Pemula',
            'assessment_completed_at' => now(),
        ]);

        $this->assertFalse($user->hasCompletedAssessment());

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Asesmen kemampuan awal belum diselesaikan.');
    }

    public function test_incomplete_initial_assessment_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/onboarding')
            ->post('/onboarding', ['pengalaman' => '', 'riwayat_latihan' => '', 'ketersediaan_waktu' => ''])
            ->assertSessionHasErrors(['pengalaman', 'riwayat_latihan', 'ketersediaan_waktu']);

        $this->assertDatabaseCount('asesmen_pengguna', 0);
        $this->assertFalse($user->fresh()->hasCompletedAssessment());
    }

    public function test_onboarding_form_is_prefilled_from_saved_assessment(): void
    {
        $user = User::factory()->create();
        AsesmenPengguna::create(array_merge($this->dataAsesmen(), [
            'pengguna_id' => $user->id,
            'tanggal_asesmen' => now(),
        ]));

        $this->actingAs($user)
            ->get('/onboarding')
            ->assertOk()
            ->assertSee('value="Pemula (6 bulan)"', false)
            ->assertSee('Lari santai 3 kali seminggu, jarak terjauh 6 km.')
            ->assertSee('value="3 hari per minggu, 45 menit per sesi"', false);
    }

    public function test_resubmitting_onboarding_updates_the_same_assessment_row(): void
    {
        $user = User::factory()->create();
        $awal = AsesmenPengguna::create(array_merge($this->dataAsesmen(), [
            'pengguna_id' => $user->id,
            'tanggal_asesmen' => now()->subDay(),
        ]));

        $this->actingAs($user)
            ->post('/onboarding', $this->dataAsesmen([
                'pengalaman' => 'Menengah (1 tahun)',
                'riwayat_latihan' => 'Rutin lari 4 kali seminggu.',
                'ketersediaan_waktu' => '4 hari per minggu, 60 menit per sesi',
            ]))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('asesmen_pengguna', 1);
        $terbaru = AsesmenPengguna::first();
        $this->assertSame($awal->id_asesmen, $terbaru->id_asesmen);
        $this->assertSame('Menengah (1 tahun)', $terbaru->pengalaman);
    }

    public function test_onboarding_cannot_save_assessment_for_another_user(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $milikPemilik = AsesmenPengguna::create(array_merge($this->dataAsesmen(), [
            'pengguna_id' => $pemilik->id,
            'pengalaman' => 'Rahasia Pemilik',
            'tanggal_asesmen' => now(),
        ]));

        $this->actingAs($lain)
            ->post('/onboarding', $this->dataAsesmen([
                'pengguna_id' => $pemilik->id,
                'pengalaman' => 'Pemilik Baru',
            ]))
            ->assertRedirect(route('dashboard'));

        $this->assertSame('Rahasia Pemilik', AsesmenPengguna::find($milikPemilik->id_asesmen)->pengalaman);
        $this->assertSame('Pemilik Baru', AsesmenPengguna::where('pengguna_id', $lain->id)->first()->pengalaman);
    }
}
