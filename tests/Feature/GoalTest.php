<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\TargetLatihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function dataTarget(array $override = []): array
    {
        return array_merge([
            'olahraga' => 'lari',
            'jarak_target_km' => '10.50',
            'tanggal_perlombaan' => now()->addDays(60)->format('Y-m-d'),
            'target_waktu' => '00:55',
        ], $override);
    }

    public function test_guest_cannot_access_goal_pages(): void
    {
        $this->get('/target-saya')->assertRedirect('/login');
        $this->post('/target-saya', $this->dataTarget())->assertRedirect('/login');
        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_user_without_target_sees_the_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/target-saya')
            ->assertOk()
            ->assertSee('Tentukan target latihan')
            ->assertSee('Tentukan target latihan')
            ->assertSee('Olahraga')
            ->assertSee('Jarak target (km)')
            ->assertSee('Tanggal perlombaan')
            ->assertSee('Target waktu');
    }

    public function test_user_can_store_a_new_target(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/target-saya', $this->dataTarget())
            ->assertRedirect(route('goal.index'))
            ->assertSessionHas('status', 'Target latihan berhasil disimpan.');

        $this->assertDatabaseCount('target_latihan', 1);

        $target = TargetLatihan::first();
        $this->assertSame($user->id, $target->pengguna_id);
        $this->assertSame('lari', $target->olahraga);
        $this->assertSame('10.50', $target->jarak_target_km);
    }

    public function test_summary_shows_stored_values_and_countdown(): void
    {
        $user = User::factory()->create();
        $tanggal = now()->addDays(30)->startOfDay();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'bersepeda',
            'jarak_target_km' => 40.5,
            'tanggal_perlombaan' => $tanggal->toDateString(),
            'target_waktu' => '02:15:00',
        ]);

        $response = $this->actingAs($user)->get('/target-saya');

        $response->assertOk()
            ->assertSee('Bersepeda')
            ->assertSee('40,50')
            ->assertSee('02:15:00')
            ->assertSee('30')
            ->assertSee('hari lagi');
    }

    public function test_countdown_is_derived_from_race_date(): void
    {
        $target = new TargetLatihan(['tanggal_perlombaan' => now()->addDays(7)->toDateString()]);
        $target->setRawAttributes(['tanggal_perlombaan' => now()->addDays(7)->toDateString()], true);

        $this->assertSame(7, $target->hariMenujuPerlombaan());

        $target->setRawAttributes(['tanggal_perlombaan' => now()->subDays(3)->toDateString()], true);
        $this->assertSame(-3, $target->hariMenujuPerlombaan());
        $this->assertTrue($target->sudahLewat());
    }

    public function test_edit_form_opens_with_previous_values(): void
    {
        $user = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'renang',
            'jarak_target_km' => 1.5,
            'tanggal_perlombaan' => '2027-03-15',
            'target_waktu' => '00:35:00',
        ]);

        $response = $this->actingAs($user)->get('/target-saya?ubah=1');

        $response->assertOk()
            ->assertSee('Ubah target latihan')
            ->assertSee('value="1.50"', false)
            ->assertSee('value="2027-03-15"', false)
            ->assertSee('value="00:35"', false)
            ->assertSee('selected', false);
    }

    public function test_updating_target_updates_the_same_row(): void
    {
        $user = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 5,
            'tanggal_perlombaan' => now()->addDays(20)->format('Y-m-d'),
            'target_waktu' => '00:30:00',
        ]);

        $idAwal = TargetLatihan::first()->id_target;

        $this->actingAs($user)
            ->post('/target-saya', $this->dataTarget(['jarak_target_km' => '21.10']))
            ->assertRedirect(route('goal.index'))
            ->assertSessionHas('status', 'Target latihan berhasil diperbarui.');

        $this->assertDatabaseCount('target_latihan', 1);
        $this->assertSame($idAwal, TargetLatihan::first()->id_target);
        $this->assertSame('21.10', TargetLatihan::first()->jarak_target_km);
    }

    public function test_unique_constraint_prevents_second_target_per_user(): void
    {
        $user = User::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user)->post('/target-saya', $this->dataTarget(['jarak_target_km' => (string) (5 * $attempt)]));
        }

        $this->assertSame(1, TargetLatihan::where('pengguna_id', $user->id)->count());
    }

    public function test_required_fields_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', [])
            ->assertSessionHasErrors(['olahraga', 'jarak_target_km', 'tanggal_perlombaan', 'target_waktu']);

        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_sport_must_be_one_of_the_available_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', $this->dataTarget(['olahraga' => 'panahan']))
            ->assertSessionHasErrors('olahraga');

        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_distance_must_be_positive_and_numeric(): void
    {
        $user = User::factory()->create();

        foreach (['0', '-5', 'abc', ''] as $invalid) {
            $this->actingAs($user)
                ->from('/target-saya')
                ->post('/target-saya', $this->dataTarget(['jarak_target_km' => $invalid]))
                ->assertSessionHasErrors('jarak_target_km');
        }

        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_distance_allows_at_most_two_decimals(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', $this->dataTarget(['jarak_target_km' => '10.555']))
            ->assertSessionHasErrors('jarak_target_km');

        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_invalid_date_and_time_formats_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', $this->dataTarget(['tanggal_perlombaan' => '2027-13-45']))
            ->assertSessionHasErrors('tanggal_perlombaan');

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', $this->dataTarget(['target_waktu' => 'jam-sebelas']))
            ->assertSessionHasErrors('target_waktu');

        $this->assertDatabaseCount('target_latihan', 0);
    }

    public function test_invalid_change_does_not_replace_previous_target(): void
    {
        $user = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 10,
            'tanggal_perlombaan' => '2027-06-01',
            'target_waktu' => '01:00:00',
        ]);

        $this->actingAs($user)
            ->from('/target-saya')
            ->post('/target-saya', $this->dataTarget(['jarak_target_km' => '-5']))
            ->assertSessionHasErrors('jarak_target_km');

        $target = TargetLatihan::first();
        $this->assertSame('10.00', $target->jarak_target_km);
        $this->assertSame('01:00:00', $target->target_waktu);
        $this->assertDatabaseCount('target_latihan', 1);
    }

    public function test_cancelling_edit_keeps_previous_target(): void
    {
        $user = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 15,
            'tanggal_perlombaan' => '2027-07-01',
            'target_waktu' => '01:20:00',
        ]);

        // Membuka formulir perubahan lalu kembali ke ringkasan tanpa menyimpan.
        $this->actingAs($user)->get('/target-saya?ubah=1')->assertOk();
        $this->actingAs($user)->get('/target-saya')->assertOk()->assertSee('15,00');

        $target = TargetLatihan::first();
        $this->assertSame('15.00', $target->jarak_target_km);
        $this->assertSame('01:20:00', $target->target_waktu);
    }

    public function test_pengguna_id_cannot_be_forced_from_the_form(): void
    {
        $pemilik = User::factory()->create();
        $penyusup = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $pemilik->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 5,
            'tanggal_perlombaan' => '2027-08-01',
            'target_waktu' => '00:30:00',
        ]);

        $this->actingAs($penyusup)->post('/target-saya', $this->dataTarget([
            'pengguna_id' => $pemilik->id,
            'jarak_target_km' => '42.20',
        ]));

        // Target milik pemilik tidak berubah.
        $milikPemilik = TargetLatihan::where('pengguna_id', $pemilik->id)->first();
        $this->assertSame('5.00', $milikPemilik->jarak_target_km);

        // Penyusup mendapat baris sendiri.
        $milikPenyusup = TargetLatihan::where('pengguna_id', $penyusup->id)->first();
        $this->assertNotNull($milikPenyusup);
        $this->assertSame('42.20', $milikPenyusup->jarak_target_km);
    }

    public function test_user_only_sees_their_own_target(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $pemilik->id,
            'olahraga' => 'renang',
            'jarak_target_km' => 2.5,
            'tanggal_perlombaan' => '2027-09-09',
            'target_waktu' => '00:45:00',
        ]);

        $this->actingAs($lain)
            ->get('/target-saya')
            ->assertOk()
            ->assertSee('Tentukan target latihan')
            ->assertDontSee('00:45:00');
    }

    public function test_changing_only_one_field_keeps_other_values(): void
    {
        $user = User::factory()->create();

        TargetLatihan::create([
            'pengguna_id' => $user->id,
            'olahraga' => 'lari',
            'jarak_target_km' => 10,
            'tanggal_perlombaan' => '2027-10-10',
            'target_waktu' => '01:00:00',
        ]);

        $this->actingAs($user)->post('/target-saya', $this->dataTarget([
            'olahraga' => 'lari',
            'jarak_target_km' => '10.00',
            'tanggal_perlombaan' => '2027-10-10',
            'target_waktu' => '00:50',
        ]));

        $target = TargetLatihan::first();
        $this->assertSame('00:50:00', $target->target_waktu);
        $this->assertSame('10.00', $target->jarak_target_km);
    }

    public function test_saving_target_does_not_generate_training_plan_or_sessions(): void
    {
        $user = User::factory()->create();

        AsesmenPengguna::create([
            'pengguna_id' => $user->id,
            'pengalaman' => 'Pemula',
            'riwayat_latihan' => 'Lari 3x seminggu',
            'ketersediaan_waktu' => '3 hari/minggu',
            'tanggal_asesmen' => now(),
        ]);

        $this->actingAs($user)
            ->post('/target-saya', $this->dataTarget())
            ->assertRedirect(route('goal.index'));

        $this->assertDatabaseCount('target_latihan', 1);
        $this->assertDatabaseCount('rencana_latihan', 0);
        $this->assertDatabaseCount('sesi_latihan', 0);
    }
}
