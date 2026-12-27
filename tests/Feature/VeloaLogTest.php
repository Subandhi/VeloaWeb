<?php

namespace Tests\Feature;

use App\Models\AsesmenPengguna;
use App\Models\CatatanAktivitas;
use App\Models\RencanaLatihan;
use App\Models\SesiLatihan;
use App\Models\TargetLatihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VeloaLogTest extends TestCase
{
    use RefreshDatabase;

    private function buatRencanaUntuk(User $user): RencanaLatihan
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

        return RencanaLatihan::create([
            'target_id' => $target->id_target,
            'asesmen_id' => $asesmen->id_asesmen,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(56)->toDateString(),
        ]);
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

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatCatatan(User $user, ?SesiLatihan $sesi = null, array $override = []): CatatanAktivitas
    {
        return CatatanAktivitas::create(array_merge([
            'pengguna_id' => $user->id,
            'sesi_id' => $sesi?->id_sesi,
            'tanggal_aktivitas' => '2026-12-25 06:00:00',
            'jarak_km' => '5.25',
            'durasi_detik' => 1815,
            'rpe' => 6,
            'metode_pencatatan' => 'manual',
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadManual(array $override = []): array
    {
        return array_merge([
            'form_mode' => 'manual',
            'metode_pencatatan' => 'manual',
            'tanggal_aktivitas' => '2026-12-25T06:15',
            'jarak_km' => '5.25',
            'rpe' => '6',
            'durasi_menit' => '30',
            'durasi_detik_tambahan' => '15',
            'sesi_id' => '',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadRecord(array $override = []): array
    {
        return array_merge([
            'form_mode' => 'record',
            'metode_pencatatan' => 'record',
            'tanggal_aktivitas' => '2026-12-25T06:15',
            'jarak_km' => '1.86',
            'durasi_detik' => '615',
            'rpe' => '7',
            'sesi_id' => '',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadUpdate(array $override = []): array
    {
        return array_merge([
            'tanggal_aktivitas' => '2026-12-26T07:30',
            'jarak_km' => '7.10',
            'rpe' => '9',
            'durasi_menit' => '45',
            'durasi_detik_tambahan' => '30',
            'sesi_id' => '',
        ], $override);
    }

    public function test_guests_are_redirected_from_every_log_route_without_changing_data(): void
    {
        $pemilik = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($pemilik);
        $sesi = $this->buatSesi($rencana);
        $catatan = $this->buatCatatan($pemilik, $sesi);

        $this->get(route('log.index'))->assertRedirect(route('login'));
        $this->get(route('log.edit', ['id_aktivitas' => $catatan->id_aktivitas]))->assertRedirect(route('login'));
        $this->post(route('log.store'), $this->payloadManual())->assertRedirect(route('login'));
        $this->post(route('log.store-record'), $this->payloadRecord())->assertRedirect(route('login'));
        $this->put(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), $this->payloadUpdate())->assertRedirect(route('login'));
        $this->delete(route('log.destroy', ['id_aktivitas' => $catatan->id_aktivitas]))->assertRedirect(route('login'));
        $this->patch(route('log.session-status', ['id_sesi' => $sesi->id_sesi]), ['status_sesi' => 'terlewat'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('catatan_aktivitas', 1);
        $this->assertSame('terencana', $sesi->fresh()->status_sesi);
    }

    public function test_log_page_shows_only_own_notes_newest_first_with_complete_details(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Riwayat Pemilik']);

        $catatanLama = $this->buatCatatan($user, $sesi, [
            'tanggal_aktivitas' => '2026-12-24 08:00:00',
            'jarak_km' => '3.25',
            'durasi_detik' => 65,
            'rpe' => 4,
            'metode_pencatatan' => 'manual',
        ]);
        $catatanTengah = $this->buatCatatan($user, null, [
            'tanggal_aktivitas' => '2026-12-25 06:00:00',
            'jarak_km' => '5.50',
            'durasi_detik' => 1815,
            'rpe' => 6,
            'metode_pencatatan' => 'manual',
        ]);
        $catatanBaru = $this->buatCatatan($user, null, [
            'tanggal_aktivitas' => '2026-12-25 06:00:00',
            'jarak_km' => '10.00',
            'durasi_detik' => 3661,
            'rpe' => 10,
            'metode_pencatatan' => 'record',
        ]);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain);
        $sesiLain = $this->buatSesi($rencanaLain, ['tujuan_sesi' => 'Sesi Rahasia Orang Lain']);
        $this->buatCatatan($lain, $sesiLain, [
            'tanggal_aktivitas' => '2026-12-26 09:00:00',
            'jarak_km' => '88.88',
            'durasi_detik' => 9999,
            'rpe' => 8,
            'metode_pencatatan' => 'record',
        ]);

        $response = $this->actingAs($user)
            ->get(route('log.index'))
            ->assertOk()
            ->assertSee('3 catatan')
            ->assertSee('Metode Manual')
            ->assertSee('Metode Record')
            ->assertSee('RPE 10/10 (CR-10)')
            ->assertSee('RPE 6/10 (CR-10)')
            ->assertSee('RPE 4/10 (CR-10)')
            ->assertSee('3,25 km')
            ->assertSee('5,50 km')
            ->assertSee('10,00 km')
            ->assertSee('1 menit 5 detik')
            ->assertSee('30 menit 15 detik')
            ->assertSee('1 jam 1 menit 1 detik')
            ->assertSee('Sesi Riwayat Pemilik')
            ->assertSee('Aktivitas mandiri')
            ->assertSee(route('log.edit', ['id_aktivitas' => $catatanLama->id_aktivitas]), false)
            ->assertSee(route('log.destroy', ['id_aktivitas' => $catatanLama->id_aktivitas]), false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertDontSee('Sesi Rahasia Orang Lain')
            ->assertDontSee('88,88 km')
            ->assertDontSee('RPE 8/10');

        $response->assertViewHas('catatanAktivitas', function ($catatan) use ($catatanBaru, $catatanTengah, $catatanLama): bool {
            return $catatan->pluck('id_aktivitas')->all()
                === [$catatanBaru->id_aktivitas, $catatanTengah->id_aktivitas, $catatanLama->id_aktivitas];
        });

        $response->assertViewHas('daftarSesi', function ($daftar) use ($sesi): bool {
            return $daftar->pluck('id_sesi')->all() === [$sesi->id_sesi];
        });

        $this->assertSame(3, CatatanAktivitas::where('pengguna_id', $user->id)->count());
        $this->assertSame(1, CatatanAktivitas::where('pengguna_id', $lain->id)->count());
    }

    public function test_manual_activity_can_be_saved_with_session_and_normalized_datetime(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana);

        $response = $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store'), $this->payloadManual([
                'sesi_id' => (string) $sesi->id_sesi,
            ]));

        $response
            ->assertRedirect(route('log.index', ['sesi' => $sesi->id_sesi]))
            ->assertSessionHas('status', 'Aktivitas manual berhasil disimpan.');

        $aktivitas = CatatanAktivitas::query()->sole();
        $this->assertSame($user->id, $aktivitas->pengguna_id);
        $this->assertSame($sesi->id_sesi, $aktivitas->sesi_id);
        $this->assertSame('2026-12-25 06:15:00', $aktivitas->tanggal_aktivitas->format('Y-m-d H:i:s'));
        $this->assertSame('5.25', $aktivitas->jarak_km);
        $this->assertSame(1815, $aktivitas->durasi_detik);
        $this->assertSame(6, $aktivitas->rpe);
        $this->assertSame('manual', $aktivitas->metode_pencatatan);

        $this->get(route('log.index', ['sesi' => $sesi->id_sesi]))
            ->assertOk()
            ->assertSee('Aktivitas manual berhasil disimpan.')
            ->assertSee('5,25 km')
            ->assertSee('30 menit 15 detik');
    }

    public function test_record_activity_can_be_saved_with_record_duration_and_method(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana);

        $response = $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store-record'), $this->payloadRecord([
                'sesi_id' => (string) $sesi->id_sesi,
            ]));

        $response
            ->assertRedirect(route('log.index', ['sesi' => $sesi->id_sesi]))
            ->assertSessionHas('status', 'Aktivitas hasil Record berhasil disimpan.');

        $aktivitas = CatatanAktivitas::query()->sole();
        $this->assertSame($user->id, $aktivitas->pengguna_id);
        $this->assertSame($sesi->id_sesi, $aktivitas->sesi_id);
        $this->assertSame('2026-12-25 06:15:00', $aktivitas->tanggal_aktivitas->format('Y-m-d H:i:s'));
        $this->assertSame('1.86', $aktivitas->jarak_km);
        $this->assertSame(615, $aktivitas->durasi_detik);
        $this->assertSame(7, $aktivitas->rpe);
        $this->assertSame('record', $aktivitas->metode_pencatatan);
    }

    public function test_manual_and_record_accept_cr10_boundary_values_and_zero_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store'), $this->payloadManual([
                'tanggal_aktivitas' => '2026-12-20T05:00',
                'jarak_km' => '0.01',
                'rpe' => '0',
                'durasi_menit' => '0',
                'durasi_detik_tambahan' => '1',
                'sesi_id' => '',
            ]))
            ->assertRedirect(route('log.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Aktivitas manual berhasil disimpan.');

        $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store-record'), $this->payloadRecord([
                'tanggal_aktivitas' => '2026-12-21T05:00',
                'jarak_km' => '0.01',
                'durasi_detik' => '1',
                'rpe' => '10',
                'sesi_id' => '',
            ]))
            ->assertRedirect(route('log.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Aktivitas hasil Record berhasil disimpan.');

        $aktivitas = CatatanAktivitas::query()->orderBy('id_aktivitas')->get();
        $this->assertCount(2, $aktivitas);
        $this->assertSame(1, $aktivitas[0]->durasi_detik);
        $this->assertSame(0, $aktivitas[0]->rpe);
        $this->assertNull($aktivitas[0]->sesi_id);
        $this->assertSame('manual', $aktivitas[0]->metode_pencatatan);
        $this->assertSame(1, $aktivitas[1]->durasi_detik);
        $this->assertSame(10, $aktivitas[1]->rpe);
        $this->assertNull($aktivitas[1]->sesi_id);
        $this->assertSame('record', $aktivitas[1]->metode_pencatatan);
    }

    public function test_manual_activity_validation_rejects_invalid_fields_and_creates_nothing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store'), [])
            ->assertRedirect(route('log.index'))
            ->assertSessionHasErrors([
                'metode_pencatatan',
                'tanggal_aktivitas',
                'jarak_km',
                'rpe',
                'durasi_menit',
            ]);

        $kasusTidakValid = [
            ['tanggal_aktivitas', ['tanggal_aktivitas' => 'bukan-tanggal']],
            ['metode_pencatatan', ['metode_pencatatan' => 'record']],
            ['jarak_km', ['jarak_km' => '0']],
            ['jarak_km', ['jarak_km' => '-1']],
            ['jarak_km', ['jarak_km' => '1.234']],
            ['jarak_km', ['jarak_km' => '100000']],
            ['jarak_km', ['jarak_km' => 'abc']],
            ['rpe', ['rpe' => '-1']],
            ['rpe', ['rpe' => '11']],
            ['rpe', ['rpe' => '4.5']],
            ['rpe', ['rpe' => 'abc']],
            ['durasi_menit', ['durasi_menit' => '-1']],
            ['durasi_menit', ['durasi_menit' => '1.5']],
            ['durasi_detik_tambahan', ['durasi_detik_tambahan' => '-1']],
            ['durasi_detik_tambahan', ['durasi_detik_tambahan' => '60']],
            ['durasi_detik_tambahan', ['durasi_detik_tambahan' => 'abc']],
            ['durasi_menit', ['durasi_menit' => '0', 'durasi_detik_tambahan' => '0']],
            ['durasi_menit', ['durasi_menit' => '71582788', 'durasi_detik_tambahan' => '16']],
            ['sesi_id', ['sesi_id' => 'abc']],
            ['sesi_id', ['sesi_id' => '999999']],
        ];

        foreach ($kasusTidakValid as [$field, $override]) {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->post(route('log.store'), $this->payloadManual($override))
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('catatan_aktivitas', 0);
    }

    public function test_record_activity_validation_requires_record_duration_and_method(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store-record'), [])
            ->assertRedirect(route('log.index'))
            ->assertSessionHasErrors([
                'metode_pencatatan',
                'tanggal_aktivitas',
                'jarak_km',
                'durasi_detik',
                'rpe',
            ]);

        $kasusTidakValid = [
            ['metode_pencatatan', ['metode_pencatatan' => 'manual']],
            ['tanggal_aktivitas', ['tanggal_aktivitas' => 'bukan-tanggal']],
            ['jarak_km', ['jarak_km' => '0']],
            ['jarak_km', ['jarak_km' => '100000']],
            ['jarak_km', ['jarak_km' => '1.234']],
            ['rpe', ['rpe' => '-1']],
            ['rpe', ['rpe' => '11']],
            ['rpe', ['rpe' => '5.5']],
            ['durasi_detik', ['durasi_detik' => '0']],
            ['durasi_detik', ['durasi_detik' => '-3']],
            ['durasi_detik', ['durasi_detik' => '1.5']],
            ['durasi_detik', ['durasi_detik' => '4294967296']],
            ['sesi_id', ['sesi_id' => 'abc']],
            ['sesi_id', ['sesi_id' => '999999']],
        ];

        foreach ($kasusTidakValid as [$field, $override]) {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->post(route('log.store-record'), $this->payloadRecord($override))
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('catatan_aktivitas', 0);
    }

    public function test_session_must_be_owned_unique_and_free_for_manual_or_record(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesiTerpakai = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Sudah Dicatat']);
        $sesiBebas = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Masih Bebas']);

        $catatanAwal = $this->buatCatatan($user, $sesiTerpakai);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain);
        $sesiLain = $this->buatSesi($rencanaLain, ['tujuan_sesi' => 'Sesi Bukan Milikku']);

        $percobaan = [
            [$this->payloadManual(['sesi_id' => (string) $sesiTerpakai->id_sesi]), route('log.store')],
            [$this->payloadRecord(['sesi_id' => (string) $sesiTerpakai->id_sesi]), route('log.store-record')],
            [$this->payloadManual(['sesi_id' => (string) $sesiLain->id_sesi]), route('log.store')],
            [$this->payloadRecord(['sesi_id' => (string) $sesiLain->id_sesi]), route('log.store-record')],
            [$this->payloadManual(['sesi_id' => '999999']), route('log.store')],
            [$this->payloadRecord(['sesi_id' => '0']), route('log.store-record')],
        ];

        foreach ($percobaan as [$payload, $url]) {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->post($url, $payload)
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors('sesi_id');
        }

        $this->assertDatabaseCount('catatan_aktivitas', 1);

        $this->actingAs($user)
            ->from(route('log.index'))
            ->post(route('log.store'), $this->payloadManual([
                'sesi_id' => (string) $sesiBebas->id_sesi,
            ]))
            ->assertRedirect(route('log.index', ['sesi' => $sesiBebas->id_sesi]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('catatan_aktivitas', 2);
        $this->assertSame($sesiTerpakai->id_sesi, $catatanAwal->fresh()->sesi_id);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => $user->id,
            'sesi_id' => $sesiBebas->id_sesi,
            'metode_pencatatan' => 'manual',
        ]);
    }

    public function test_users_cannot_edit_update_delete_or_mark_another_users_data(): void
    {
        $pemilik = User::factory()->create();
        $rencanaPemilik = $this->buatRencanaUntuk($pemilik);
        $sesiPemilik = $this->buatSesi($rencanaPemilik, ['tujuan_sesi' => 'Sesi Pemilik']);
        $catatanPemilik = $this->buatCatatan($pemilik, $sesiPemilik, ['jarak_km' => '4.44']);

        $penyusup = User::factory()->create();

        $this->actingAs($penyusup)
            ->get(route('log.edit', ['id_aktivitas' => $catatanPemilik->id_aktivitas]))
            ->assertNotFound();

        $this->actingAs($penyusup)
            ->put(route('log.update', ['id_aktivitas' => $catatanPemilik->id_aktivitas]), $this->payloadUpdate())
            ->assertForbidden();

        $this->actingAs($penyusup)
            ->delete(route('log.destroy', ['id_aktivitas' => $catatanPemilik->id_aktivitas]))
            ->assertNotFound();

        $this->actingAs($penyusup)
            ->patch(route('log.session-status', ['id_sesi' => $sesiPemilik->id_sesi]), ['status_sesi' => 'terlewat'])
            ->assertForbidden();

        $catatanSegar = $catatanPemilik->fresh();
        $this->assertSame('4.44', $catatanSegar->jarak_km);
        $this->assertSame($pemilik->id, $catatanSegar->pengguna_id);
        $this->assertSame('terencana', $sesiPemilik->fresh()->status_sesi);
    }

    public function test_edit_page_shows_owned_record_without_exposing_method_or_owner_inputs(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Edit Record']);
        $catatan = $this->buatCatatan($user, $sesi, [
            'tanggal_aktivitas' => '2026-12-25 06:00:00',
            'jarak_km' => '5.25',
            'durasi_detik' => 1815,
            'rpe' => 6,
            'metode_pencatatan' => 'record',
        ]);

        $this->actingAs($user)
            ->get(route('log.edit', ['id_aktivitas' => $catatan->id_aktivitas]))
            ->assertOk()
            ->assertSee('Ubah Catatan Aktivitas')
            ->assertSee('Metode Record')
            ->assertSee('Sesi Edit Record')
            ->assertSee('value="2026-12-25T06:00"', false)
            ->assertSee('value="5.25"', false)
            ->assertSee('Metode pencatatan Record tidak diubah melalui formulir ini.')
            ->assertSee(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertDontSee('name="metode_pencatatan"', false)
            ->assertDontSee('name="pengguna_id"', false);
    }

    public function test_update_changes_editable_fields_keeps_method_and_owner_and_allows_session_changes(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesiAwal = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Awal']);
        $sesiBaru = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi Baru']);
        $catatan = $this->buatCatatan($user, $sesiAwal, [
            'metode_pencatatan' => 'record',
            'jarak_km' => '5.25',
            'durasi_detik' => 1815,
            'rpe' => 6,
        ]);
        $lain = User::factory()->create();

        $this->actingAs($user)
            ->from(route('log.edit', ['id_aktivitas' => $catatan->id_aktivitas]))
            ->put(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), $this->payloadUpdate([
                'sesi_id' => (string) $sesiAwal->id_sesi,
                'metode_pencatatan' => 'manual',
                'pengguna_id' => $lain->id,
            ]))
            ->assertRedirect(route('log.index'))
            ->assertSessionHas('status', 'Catatan aktivitas berhasil diperbarui.');

        $this->assertDatabaseCount('catatan_aktivitas', 1);
        $catatan->refresh();
        $this->assertSame($user->id, $catatan->pengguna_id);
        $this->assertSame($sesiAwal->id_sesi, $catatan->sesi_id);
        $this->assertSame('record', $catatan->metode_pencatatan);
        $this->assertSame('2026-12-26 07:30:00', $catatan->tanggal_aktivitas->format('Y-m-d H:i:s'));
        $this->assertSame('7.10', $catatan->jarak_km);
        $this->assertSame(2730, $catatan->durasi_detik);
        $this->assertSame(9, $catatan->rpe);

        $this->actingAs($user)
            ->put(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), $this->payloadUpdate([
                'sesi_id' => (string) $sesiBaru->id_sesi,
            ]))
            ->assertRedirect(route('log.index'));

        $catatan->refresh();
        $this->assertSame($sesiBaru->id_sesi, $catatan->sesi_id);
        $this->assertSame('record', $catatan->metode_pencatatan);

        $this->actingAs($user)
            ->put(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), $this->payloadUpdate([
                'sesi_id' => '',
            ]))
            ->assertRedirect(route('log.index'));

        $catatan->refresh();
        $this->assertNull($catatan->sesi_id);
        $this->assertSame('record', $catatan->metode_pencatatan);
        $this->assertSame($user->id, $catatan->pengguna_id);
        $this->assertDatabaseCount('sesi_latihan', 2);
    }

    public function test_update_validation_rejects_duplicate_session_or_zero_duration_and_keeps_old_data(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesiA = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi A']);
        $sesiB = $this->buatSesi($rencana, ['tujuan_sesi' => 'Sesi B']);
        $catatanA = $this->buatCatatan($user, $sesiA, ['jarak_km' => '4.10']);
        $this->buatCatatan($user, $sesiB, ['jarak_km' => '2.20']);

        $this->actingAs($user)
            ->from(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->put(route('log.update', ['id_aktivitas' => $catatanA->id_aktivitas]), $this->payloadUpdate([
                'sesi_id' => (string) $sesiB->id_sesi,
            ]))
            ->assertRedirect(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->assertSessionHasErrors('sesi_id');

        $this->actingAs($user)
            ->from(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->put(route('log.update', ['id_aktivitas' => $catatanA->id_aktivitas]), $this->payloadUpdate([
                'durasi_menit' => '0',
                'durasi_detik_tambahan' => '0',
            ]))
            ->assertRedirect(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->assertSessionHasErrors('durasi_menit');

        $this->actingAs($user)
            ->from(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->put(route('log.update', ['id_aktivitas' => $catatanA->id_aktivitas]), $this->payloadUpdate([
                'jarak_km' => '0',
                'rpe' => '11',
                'tanggal_aktivitas' => 'bukan-tanggal',
            ]))
            ->assertRedirect(route('log.edit', ['id_aktivitas' => $catatanA->id_aktivitas]))
            ->assertSessionHasErrors(['jarak_km', 'rpe', 'tanggal_aktivitas']);

        $catatanSegar = $catatanA->fresh();
        $this->assertSame('4.10', $catatanSegar->jarak_km);
        $this->assertSame(1815, $catatanSegar->durasi_detik);
        $this->assertSame('2026-12-25 06:00:00', $catatanSegar->tanggal_aktivitas->format('Y-m-d H:i:s'));
        $this->assertSame($sesiA->id_sesi, $catatanSegar->sesi_id);
        $this->assertSame('2026-12-25 06:00:00', $catatanA->fresh()->tanggal_aktivitas->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('catatan_aktivitas', 2);
    }

    public function test_manual_and_record_save_failures_preserve_old_state_and_input(): void
    {
        $user = User::factory()->create();

        CatatanAktivitas::saving(static fn (): bool => false);

        try {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->post(route('log.store'), $this->payloadManual(['jarak_km' => '7.77']))
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors([
                    'simpan' => 'Catatan aktivitas gagal disimpan. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);

            $this->assertSame('7.77', session('_old_input.jarak_km'));

            $this->actingAs($user)
                ->from(route('log.index'))
                ->post(route('log.store-record'), $this->payloadRecord())
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors('simpan');

            $this->assertDatabaseCount('catatan_aktivitas', 0);
        } finally {
            CatatanAktivitas::flushEventListeners();
        }
    }

    public function test_update_failure_keeps_original_row_and_flashes_old_input(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana);
        $catatan = $this->buatCatatan($user, $sesi, ['jarak_km' => '5.25']);

        CatatanAktivitas::saving(static fn (): bool => false);

        try {
            $this->actingAs($user)
                ->from(route('log.edit', ['id_aktivitas' => $catatan->id_aktivitas]))
                ->put(route('log.update', ['id_aktivitas' => $catatan->id_aktivitas]), $this->payloadUpdate([
                    'jarak_km' => '8.88',
                ]))
                ->assertRedirect(route('log.edit', ['id_aktivitas' => $catatan->id_aktivitas]))
                ->assertSessionHasErrors([
                    'simpan' => 'Perubahan catatan aktivitas gagal disimpan. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);

            $this->assertSame('8.88', session('_old_input.jarak_km'));
            $this->assertSame('5.25', $catatan->fresh()->jarak_km);
            $this->assertSame(1815, $catatan->fresh()->durasi_detik);
        } finally {
            CatatanAktivitas::flushEventListeners();
        }
    }

    public function test_delete_failure_keeps_row_and_successful_owner_delete_removes_row(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana);
        $catatan = $this->buatCatatan($user, $sesi);

        CatatanAktivitas::deleting(static fn (): bool => false);

        try {
            $this->actingAs($user)
                ->delete(route('log.destroy', ['id_aktivitas' => $catatan->id_aktivitas]))
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors([
                    'hapus' => 'Catatan aktivitas gagal dihapus. Data sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);

            $this->assertDatabaseCount('catatan_aktivitas', 1);
        } finally {
            CatatanAktivitas::flushEventListeners();
        }

        $this->actingAs($user)
            ->delete(route('log.destroy', ['id_aktivitas' => $catatan->id_aktivitas]))
            ->assertRedirect(route('log.index'))
            ->assertSessionHas('status', 'Catatan aktivitas berhasil dihapus.');

        $this->assertDatabaseMissing('catatan_aktivitas', ['id_aktivitas' => $catatan->id_aktivitas]);
        $this->assertDatabaseHas('sesi_latihan', ['id_sesi' => $sesi->id_sesi]);
    }

    public function test_owner_can_mark_session_as_terlewat_or_diubah_and_other_statuses_are_rejected(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana, ['status_sesi' => 'terencana']);
        $catatan = $this->buatCatatan($user, $sesi);

        $this->actingAs($user)
            ->from(route('log.index'))
            ->patch(route('log.session-status', ['id_sesi' => $sesi->id_sesi]), ['status_sesi' => 'terlewat'])
            ->assertRedirect(route('log.index'))
            ->assertSessionHas('status', 'Status sesi latihan berhasil ditandai sebagai terlewat.');

        $this->assertSame('terlewat', $sesi->fresh()->status_sesi);
        $this->assertDatabaseHas('catatan_aktivitas', ['id_aktivitas' => $catatan->id_aktivitas]);

        $this->actingAs($user)
            ->from(route('log.index'))
            ->patch(route('log.session-status', ['id_sesi' => $sesi->id_sesi]), ['status_sesi' => 'diubah'])
            ->assertRedirect(route('log.index'))
            ->assertSessionHas('status', 'Status sesi latihan berhasil ditandai sebagai diubah.');

        $this->assertSame('diubah', $sesi->fresh()->status_sesi);

        foreach (['selesai', 'terencana', 'acak', ''] as $status) {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->patch(route('log.session-status', ['id_sesi' => $sesi->id_sesi]), ['status_sesi' => $status])
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors('status_sesi');
        }

        $this->assertSame('diubah', $sesi->fresh()->status_sesi);
        $this->assertDatabaseCount('catatan_aktivitas', 1);
    }

    public function test_session_status_failure_preserves_previous_status(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesi = $this->buatSesi($rencana, ['status_sesi' => 'terencana']);

        SesiLatihan::saving(static fn (): bool => false);

        try {
            $this->actingAs($user)
                ->from(route('log.index'))
                ->patch(route('log.session-status', ['id_sesi' => $sesi->id_sesi]), ['status_sesi' => 'terlewat'])
                ->assertRedirect(route('log.index'))
                ->assertSessionHasErrors([
                    'status_sesi' => 'Status sesi gagal diperbarui. Status sebelumnya tetap dipertahankan. Silakan coba lagi.',
                ]);

            $this->assertSame('terencana', $sesi->fresh()->status_sesi);
        } finally {
            SesiLatihan::flushEventListeners();
        }
    }

    public function test_models_filter_by_owner_order_notes_and_format_duration(): void
    {
        $user = User::factory()->create();
        $rencana = $this->buatRencanaUntuk($user);
        $sesiLama = $this->buatSesi($rencana, [
            'tanggal_sesi' => '2026-12-24',
            'tujuan_sesi' => 'Sesi Lama',
        ]);
        $sesiBaru = $this->buatSesi($rencana, [
            'tanggal_sesi' => '2026-12-25',
            'tujuan_sesi' => 'Sesi Baru',
        ]);

        $catatanSatu = $this->buatCatatan($user, $sesiLama, [
            'tanggal_aktivitas' => '2026-12-24 08:00:00',
            'durasi_detik' => 125,
        ]);
        $catatanDua = $this->buatCatatan($user, null, [
            'tanggal_aktivitas' => '2026-12-25 08:00:00',
            'durasi_detik' => 3661,
        ]);
        $catatanTiga = $this->buatCatatan($user, null, [
            'tanggal_aktivitas' => '2026-12-25 08:00:00',
            'durasi_detik' => 3600,
        ]);

        $lain = User::factory()->create();
        $rencanaLain = $this->buatRencanaUntuk($lain);
        $sesiLain = $this->buatSesi($rencanaLain, ['tanggal_sesi' => '2026-12-26']);
        $this->buatCatatan($lain, $sesiLain);

        $catatanPengguna = CatatanAktivitas::getByPengguna($user->id);
        $this->assertSame(
            [$catatanTiga->id_aktivitas, $catatanDua->id_aktivitas, $catatanSatu->id_aktivitas],
            $catatanPengguna->pluck('id_aktivitas')->all()
        );

        $this->assertNotNull(CatatanAktivitas::getByIdMilikPengguna($catatanSatu->id_aktivitas, $user->id));
        $this->assertNull(CatatanAktivitas::getByIdMilikPengguna($catatanSatu->id_aktivitas, $lain->id));
        $this->assertTrue($catatanSatu->dimilikiOleh($user->id));
        $this->assertFalse($catatanSatu->dimilikiOleh($lain->id));

        $this->assertSame('2 menit 5 detik', $catatanSatu->durasiTerformat());
        $this->assertSame('1 jam 1 menit 1 detik', $catatanDua->durasiTerformat());
        $this->assertSame('1 jam 0 menit 0 detik', $catatanTiga->durasiTerformat());
        $this->assertSame('0 menit 0 detik', (new CatatanAktivitas(['durasi_detik' => 0]))->durasiTerformat());

        $this->assertSame($sesiLama->id_sesi, $catatanSatu->sesiLatihan?->id_sesi);
        $this->assertSame($catatanSatu->id_aktivitas, $sesiLama->catatanAktivitas?->id_aktivitas);
        $this->assertSame($user->id, $catatanSatu->pengguna?->id);

        $sesiPengguna = SesiLatihan::getMilikPengguna($user->id);
        $this->assertSame([$sesiBaru->id_sesi, $sesiLama->id_sesi], $sesiPengguna->pluck('id_sesi')->all());
        $this->assertFalse(SesiLatihan::query()->whereKey($sesiLama->id_sesi)->milikPengguna($lain->id)->exists());
    }
}
