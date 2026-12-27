<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\TargetLatihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VeloaGapTest extends TestCase
{
    use RefreshDatabase;

    private function buatAsesmen(User $user, array $override = []): AsesmenPengguna
    {
        return AsesmenPengguna::create(array_merge([
            'pengguna_id' => $user->id,
            'pengalaman' => 'Pemula (6 bulan)',
            'riwayat_latihan' => 'Lari santai 3 kali seminggu, jarak terjauh 6 km.',
            'ketersediaan_waktu' => '3 hari per minggu, 45 menit per sesi',
            'tanggal_asesmen' => now()->subDays(2),
        ], $override));
    }

    private function buatTarget(User $user, array $override = []): TargetLatihan
    {
        return TargetLatihan::create(array_merge([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 10.00,
            'tanggal_perlombaan' => now()->addDays(35)->toDateString(),
            'target_waktu' => '01:00:00',
        ], $override));
    }

    public function test_guest_cannot_access_veloa_gap(): void
    {
        $this->get('/jarak-ke-target')->assertRedirect('/login');
        $this->post('/jarak-ke-target/asesmen-ulang', [])->assertRedirect('/login');
    }

    public function test_missing_assessment_shows_prompt_to_complete_assessment(): void
    {
        $user = User::factory()->create();
        $this->buatTarget($user);

        $this->actingAs($user)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertSee('Data belum lengkap untuk analisis jarak ke target')
            ->assertSee('Isi asesmen sekarang');
    }

    public function test_missing_target_shows_prompt_to_set_target(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);

        $this->actingAs($user)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertSee('Data belum lengkap untuk analisis jarak ke target')
            ->assertSee('Tentukan target di Target Saya');
    }

    public function test_authenticated_user_with_assessment_and_target_sees_full_gap_analysis(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);
        $this->buatTarget($user);

        $this->actingAs($user)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertSee('Pemula (6 bulan)')
            ->assertSee('Lari santai 3 kali seminggu, jarak terjauh 6 km.')
            ->assertSee('3 hari per minggu, 45 menit per sesi')
            ->assertSee('Lari')
            ->assertSee('10,00 km')
            ->assertSee('01:00:00')
            ->assertSee('35')
            ->assertSee('Setara 5 minggu 0 hari menuju perlombaan.')
            ->assertSee('Riwayat latihan tersimpan dalam bentuk deskripsi teks bebas')
            ->assertSee('Alternatif target')
            ->assertSee(route('goal.index', ['ubah' => 1]), false);
    }

    public function test_system_does_not_fabricate_numeric_feasibility_or_safety_labels(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);
        $this->buatTarget($user);

        $this->actingAs($user)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertDontSee('pasti siap')
            ->assertDontSee('aman untuk lomba');
    }

    public function test_reassessment_form_displays_previous_assessment_values(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);

        $this->actingAs($user)
            ->get('/jarak-ke-target?asesmen_ulang=1')
            ->assertOk()
            ->assertSee('Asesmen ulang kemampuan')
            ->assertSee('value="Pemula (6 bulan)"', false)
            ->assertSee('Lari santai 3 kali seminggu, jarak terjauh 6 km.')
            ->assertSee('value="3 hari per minggu, 45 menit per sesi"', false);
    }

    public function test_incomplete_reassessment_is_rejected_and_keeps_old_data(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);

        $this->actingAs($user)
            ->from('/jarak-ke-target?asesmen_ulang=1')
            ->post('/jarak-ke-target/asesmen-ulang', [
                'pengalaman' => '',
                'riwayat_latihan' => '',
                'ketersediaan_waktu' => '',
            ])
            ->assertSessionHasErrors(['pengalaman', 'riwayat_latihan', 'ketersediaan_waktu']);

        $asesmen = AsesmenPengguna::where('pengguna_id', $user->id)->first();
        $this->assertSame('Pemula (6 bulan)', $asesmen->pengalaman);
    }

    public function test_valid_reassessment_updates_the_same_row(): void
    {
        $user = User::factory()->create();
        $awal = $this->buatAsesmen($user);

        $this->actingAs($user)
            ->post('/jarak-ke-target/asesmen-ulang', [
                'pengalaman' => 'Menengah (1 tahun)',
                'riwayat_latihan' => 'Rutin lari 4 kali seminggu, total 25 km/minggu.',
                'ketersediaan_waktu' => '4 hari per minggu, 60 menit per sesi',
            ])
            ->assertRedirect(route('gap.index'))
            ->assertSessionHas('status', 'Profil kemampuan berhasil diperbarui.');

        $this->assertDatabaseCount('asesmen_pengguna', 1);
        $terbaru = AsesmenPengguna::first();
        $this->assertSame($awal->id_asesmen, $terbaru->id_asesmen);
        $this->assertSame('Menengah (1 tahun)', $terbaru->pengalaman);
    }

    public function test_cancelling_reassessment_keeps_previous_assessment(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);
        $this->buatTarget($user);

        $this->actingAs($user)->get('/jarak-ke-target?asesmen_ulang=1')->assertOk();
        $this->actingAs($user)->get('/jarak-ke-target')->assertOk()->assertSee('Pemula (6 bulan)');

        $this->assertSame('Pemula (6 bulan)', AsesmenPengguna::first()->pengalaman);
    }

    public function test_user_cannot_view_or_modify_another_users_assessment(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();

        $this->buatAsesmen($pemilik, ['pengalaman' => 'Rahasia Pemilik']);
        $this->buatTarget($pemilik);

        $this->actingAs($lain)
            ->get('/jarak-ke-target')
            ->assertOk()
            ->assertDontSee('Rahasia Pemilik');

        $this->actingAs($lain)->post('/jarak-ke-target/asesmen-ulang', [
            'pengguna_id' => $pemilik->id,
            'pengalaman' => 'Diubah Orang Lain',
            'riwayat_latihan' => 'Tes',
            'ketersediaan_waktu' => 'Tes',
        ])->assertRedirect(route('gap.index'));

        $this->assertSame('Rahasia Pemilik', AsesmenPengguna::where('pengguna_id', $pemilik->id)->first()->pengalaman);
        $this->assertSame('Diubah Orang Lain', AsesmenPengguna::where('pengguna_id', $lain->id)->first()->pengalaman);
    }

    public function test_reassessment_does_not_generate_training_plan_or_sessions(): void
    {
        $user = User::factory()->create();
        $this->buatAsesmen($user);
        $this->buatTarget($user);

        $this->actingAs($user)
            ->post('/jarak-ke-target/asesmen-ulang', [
                'pengalaman' => 'Menengah (1 tahun)',
                'riwayat_latihan' => 'Rutin lari 4 kali seminggu.',
                'ketersediaan_waktu' => '4 hari per minggu, 60 menit per sesi',
            ])
            ->assertRedirect(route('gap.index'));

        $this->assertDatabaseCount('asesmen_pengguna', 1);
        $this->assertDatabaseCount('target_latihan', 1);
        $this->assertDatabaseCount('rencana_latihan', 0);
        $this->assertDatabaseCount('sesi_latihan', 0);
    }
}
