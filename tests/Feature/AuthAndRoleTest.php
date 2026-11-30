<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_receives_401_for_json(): void
    {
        $this->get('/')->assertRedirect(route('auth.login'));
        $this->get('/laporan/create')->assertRedirect(route('auth.login'));
        $this->get('/dashboard')->assertRedirect(route('auth.login'));
        $this->get('/kalender')->assertRedirect(route('auth.login'));

        $this->getJson('/session-check')->assertStatus(401);
        $this->getJson('/logs')->assertStatus(401);
    }

    public function test_user_can_login_by_username_and_invalid_login_fails(): void
    {
        $user = User::factory()->anggota()->create([
            'username' => 'agung',
            'password' => Hash::make('opstik123'),
        ]);

        $invalidJson = $this->postJson('/login', [
            'username' => 'agung',
            'password' => 'wrong-password',
        ]);
        $invalidJson->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertGuest();

        $invalidWeb = $this->from('/login')->post('/login', [
            'username' => 'agung',
            'password' => 'wrong-password',
        ]);
        $invalidWeb->assertRedirect('/login')
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $validJson = $this->postJson('/login', [
            'username' => 'agung',
            'password' => 'opstik123',
        ]);
        $validJson->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.username', 'agung')
            ->assertJsonPath('user.role', 'anggota');
        $this->assertAuthenticatedAs($user);

        $this->getJson('/session-check')
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.username', 'agung');

        $this->postJson('/logout')->assertOk()->assertJsonPath('success', true);
        $this->assertGuest();
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->anggota()->create([
            'username' => 'faisal',
            'full_name' => 'Faisal Lama',
            'email' => 'faisal.lama@opstik.local',
            'password' => Hash::make('oldsecret123'),
        ]);

        $this->actingAs($user)
            ->postJson('/profile', [
                'full_name' => 'Faisal Hidayat Baru',
                'email' => 'faisal.baru@opstik.local',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.full_name', 'Faisal Hidayat Baru');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'Faisal Hidayat Baru',
            'email' => 'faisal.baru@opstik.local',
        ]);

        $this->actingAs($user)
            ->postJson('/profile/password', [
                'current_password' => 'wrongpass',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->postJson('/profile/password', [
                'current_password' => 'oldsecret123',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->post('/logout');

        $this->postJson('/login', [
            'username' => 'faisal',
            'password' => 'newsecret123',
        ])->assertOk()->assertJsonPath('success', true);
    }

    public function test_pimpinan_is_read_only_on_reports_and_can_manage_agendas_and_dashboard(): void
    {
        $pimpinan = User::factory()->pimpinan()->create(['username' => 'kapus']);
        $anggota = User::factory()->anggota()->create();
        $teamReport = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Laporan Tim Untuk Uji Pimpinan',
        ]);

        $this->actingAs($pimpinan)->get('/laporan/create')->assertForbidden();
        $this->actingAs($pimpinan)->post('/laporan', [
            'visibility' => 'team',
            'nama_pekerjaan' => 'Coba Tambah Oleh Pimpinan',
            'tanggal_mulai' => '2026-05-01',
            'lokasi' => 'Mersela',
            'jenis_rhk' => 'Supporting',
            'uraian' => 'Detail',
        ])->assertForbidden();

        $this->actingAs($pimpinan)->get("/laporan/{$teamReport->id}/edit")->assertForbidden();
        $this->actingAs($pimpinan)->put("/laporan/{$teamReport->id}", [
            'visibility' => 'team',
            'nama_pekerjaan' => 'Diubah Pimpinan',
            'tanggal_mulai' => '2026-05-01',
            'lokasi' => 'Mersela',
            'jenis_rhk' => 'Supporting',
            'uraian' => 'Detail',
        ])->assertForbidden();

        $this->actingAs($pimpinan)->delete("/laporan/{$teamReport->id}")->assertForbidden();
        $this->actingAs($pimpinan)->post('/laporan/bulk-delete', ['ids' => [$teamReport->id]])->assertForbidden();
        $this->actingAs($pimpinan)->get("/laporan/download?id={$teamReport->id}")->assertForbidden();
        $this->actingAs($pimpinan)->get('/laporan/download')->assertForbidden();

        // Pimpinan CAN preview team reports, view dashboard, and manage agendas
        $this->actingAs($pimpinan)->get("/laporan/preview?id={$teamReport->id}")->assertOk();
        $this->actingAs($pimpinan)->get('/dashboard')->assertOk();

        $createAgenda = $this->actingAs($pimpinan)->postJson('/kalender/agendas', [
            'title' => 'Rapat Pimpinan Mingguan',
            'tanggal_mulai' => '2026-05-10',
            'lokasi' => 'Mersela',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
        $createAgenda->assertOk()->assertJsonPath('success', true);
        $agendaId = $createAgenda->json('agenda.id');

        $this->actingAs($pimpinan)
            ->deleteJson("/kalender/agendas/{$agendaId}")
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_anggota_cannot_delete_team_reports_access_dashboard_or_manage_agendas(): void
    {
        $anggota = User::factory()->anggota()->create();
        $otherAnggota = User::factory()->anggota()->create();
        $teamReport = Laporan::factory()->team()->create(['user_id' => $otherAnggota->id]);
        $agenda = Agenda::factory()->create();

        $this->actingAs($anggota)->delete("/laporan/{$teamReport->id}")->assertForbidden();
        $this->actingAs($anggota)->post('/laporan/bulk-delete', ['ids' => [$teamReport->id]])->assertForbidden();
        $this->actingAs($anggota)->get('/dashboard')->assertForbidden();

        $this->actingAs($anggota)->postJson('/kalender/agendas', [
            'title' => 'Agenda Anggota Ditolak',
            'tanggal_mulai' => '2026-05-10',
        ])->assertForbidden();

        $this->actingAs($anggota)->deleteJson("/kalender/agendas/{$agenda->id}")->assertForbidden();

        // Anggota CAN view agenda details, preview team reports, and download team reports
        $this->actingAs($anggota)->getJson("/kalender/agendas/{$agenda->id}")->assertOk();
        $this->actingAs($anggota)->get("/laporan/preview?id={$teamReport->id}")->assertOk();
        $this->actingAs($anggota)->get("/laporan/download?id={$teamReport->id}")->assertOk();
    }

    public function test_admin_has_full_team_access(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'wargaopstik2025']);
        $anggota = User::factory()->anggota()->create();
        $teamReport = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Laporan Tim Untuk Admin',
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/laporan/create')->assertOk();
        $this->actingAs($admin)->get("/laporan/{$teamReport->id}/edit")->assertOk();
        $this->actingAs($admin)->get("/laporan/preview?id={$teamReport->id}")->assertOk();
        $this->actingAs($admin)->get("/laporan/download?id={$teamReport->id}")->assertOk();

        $this->actingAs($admin)->delete("/laporan/{$teamReport->id}")->assertRedirect(route('laporan.index'));
        $this->assertDatabaseMissing('laporan', ['id' => $teamReport->id]);
    }
}
