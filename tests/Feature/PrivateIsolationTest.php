<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use App\Services\AiDescriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivateIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_report_is_accessible_only_to_owner_and_strictly_isolated_from_other_anggota_pimpinan_and_admin(): void
    {
        config()->set('ai.driver', 'local');

        $userA = User::factory()->anggota()->create(['username' => 'agung']);
        $userB = User::factory()->anggota()->create(['username' => 'faisal']);
        $kapus = User::factory()->pimpinan()->create(['username' => 'kapus']);
        $admin = User::factory()->admin()->create(['username' => 'wargaopstik2025']);

        $teamReport = Laporan::factory()->team()->create([
            'user_id' => $userB->id,
            'nama_pekerjaan' => 'TEAM_REPORT_PUBLIC_VISIBLE',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'lokasi' => 'Mersela',
            'jenis_rhk' => 'Supporting',
        ]);

        // User A creates a private report via HTTP POST
        $createResponse = $this->actingAs($userA)->post('/laporan', [
            'visibility' => 'private',
            'nama_pekerjaan' => 'PRIVATE_RAHASIA_USER_A_999',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'lokasi' => 'Salemba',
            'lokasi_detail' => 'Ruang Pribadi A',
            'jenis_rhk' => '',
            'uraian' => "TOKEN_RAHASIA_PRIVATE_USER_A_777\nCatatan pekerjaan pribadi",
        ]);
        $createResponse->assertRedirect(route('laporan.index'));

        $privateReport = Laporan::query()
            ->where('nama_pekerjaan', 'PRIVATE_RAHASIA_USER_A_999')
            ->firstOrFail();

        $this->assertSame('private', $privateReport->visibility);
        $this->assertNull($privateReport->jenis_rhk);

        $todayStr = now()->toDateString();

        // 1. Owner (User A) CAN view, preview, edit, update, download, and see across history, calendar, logs
        $this->actingAs($userA)->get('/')
            ->assertOk()
            ->assertSee('PRIVATE_RAHASIA_USER_A_999');

        $this->actingAs($userA)->get("/laporan/preview?id={$privateReport->id}")
            ->assertOk()
            ->assertSee('PRIVATE_RAHASIA_USER_A_999');

        $this->actingAs($userA)->get("/laporan/{$privateReport->id}/edit")
            ->assertOk();

        $this->actingAs($userA)->put("/laporan/{$privateReport->id}", [
            'visibility' => 'private',
            'nama_pekerjaan' => 'PRIVATE_RAHASIA_USER_A_999',
            'tanggal_mulai' => $todayStr,
            'tanggal_selesai' => $todayStr,
            'lokasi' => 'Salemba',
            'lokasi_detail' => 'Ruang Pribadi A',
            'jenis_rhk' => null,
            'uraian' => "TOKEN_RAHASIA_PRIVATE_USER_A_777\nCatatan diperbarui oleh pemilik",
        ])->assertRedirect(route('laporan.index'));

        $this->actingAs($userA)->get("/laporan/download?id={$privateReport->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $this->actingAs($userA)->get('/history?scope=private')
            ->assertOk()
            ->assertSee('PRIVATE_RAHASIA_USER_A_999');

        $eventsA = $this->actingAs($userA)->getJson('/kalender/events')->assertOk()->json();
        $this->assertTrue(
            collect($eventsA)->contains(fn (array $item): bool => $item['id'] === 'laporan-'.$privateReport->id),
            'Owner must see own private report in /kalender/events'
        );

        $summaryA = $this->actingAs($userA)->getJson("/kalender/summary?date={$todayStr}")->assertOk()->json();
        $this->assertTrue(
            collect($summaryA['laporans'])->contains(fn (array $item): bool => $item['id'] === $privateReport->id),
            'Owner must see own private report in /kalender/summary'
        );
        $this->assertSame(1, $summaryA['stats']['private_count']);

        $logsA = $this->actingAs($userA)->getJson('/logs')->assertOk()->json('logs');
        $this->assertTrue(
            collect($logsA)->contains(fn (array $log): bool => str_contains($log['aktivitas'], 'PRIVATE_RAHASIA_USER_A_999')),
            'Owner must see own private report logs in /logs'
        );

        // 2. User B (anggota), kapus (pimpinan), AND wargaopstik2025 (admin) MUST BE BLOCKED & ISOLATED
        foreach ([$userB, $kapus, $admin] as $other) {
            $this->actingAs($other)->get("/laporan/{$privateReport->id}/edit")->assertForbidden();
            $this->actingAs($other)->put("/laporan/{$privateReport->id}", [
                'visibility' => 'private',
                'nama_pekerjaan' => 'HACKED',
                'tanggal_mulai' => $todayStr,
                'lokasi' => 'Salemba',
                'uraian' => 'Hacked',
            ])->assertForbidden();
            $this->actingAs($other)->delete("/laporan/{$privateReport->id}")->assertForbidden();
            $this->actingAs($other)->post('/laporan/bulk-delete', ['ids' => [$privateReport->id]])->assertForbidden();
            $this->actingAs($other)->get("/laporan/preview?id={$privateReport->id}")->assertForbidden();
            $this->actingAs($other)->get("/laporan/preview?ids={$teamReport->id},{$privateReport->id}")->assertForbidden();
            $this->actingAs($other)->get("/laporan/download?id={$privateReport->id}")->assertForbidden();
            $this->actingAs($other)->get("/laporan/download?ids={$teamReport->id},{$privateReport->id}")->assertForbidden();

            $this->actingAs($other)->get('/')
                ->assertOk()
                ->assertDontSee('PRIVATE_RAHASIA_USER_A_999')
                ->assertSee('TEAM_REPORT_PUBLIC_VISIBLE');

            $this->actingAs($other)->get('/history')
                ->assertOk()
                ->assertDontSee('PRIVATE_RAHASIA_USER_A_999')
                ->assertViewHas('counts', function (array $counts): bool {
                    return $counts['private'] === 0 && $counts['team'] === 1 && $counts['all'] === 1;
                });

            $otherEvents = $this->actingAs($other)->getJson('/kalender/events')->assertOk()->json();
            $this->assertFalse(
                collect($otherEvents)->contains(fn (array $item): bool => $item['id'] === 'laporan-'.$privateReport->id),
                "{$other->username} must NEVER see User A private report in /kalender/events"
            );

            $otherSummary = $this->actingAs($other)->getJson("/kalender/summary?date={$todayStr}")->assertOk()->json();
            $this->assertFalse(
                collect($otherSummary['laporans'])->contains(fn (array $item): bool => $item['id'] === $privateReport->id),
                "{$other->username} must NEVER see User A private report in /kalender/summary"
            );
            $this->assertSame(0, $otherSummary['stats']['private_count']);

            $otherLogs = $this->actingAs($other)->getJson('/logs')->assertOk()->json('logs');
            $this->assertFalse(
                collect($otherLogs)->contains(fn (array $log): bool => str_contains($log['aktivitas'], 'PRIVATE_RAHASIA_USER_A_999')),
                "{$other->username} must NEVER see User A private report logs in /logs"
            );

            $aiResponse = $this->actingAs($other)->postJson('/ai/recommend-description', [
                'nama_pekerjaan' => 'PRIVATE_RAHASIA_USER_A_999',
                'lokasi' => 'Salemba',
            ])->assertOk()->json();

            $aiTexts = collect($aiResponse['suggestions'])->pluck('text')->implode("\n");
            $this->assertStringNotContainsString('TOKEN_RAHASIA_PRIVATE_USER_A_777', $aiTexts);
        }

        // 3. Dashboard KPIs & charts for admin and kapus must exclude User A's private report
        foreach ([$kapus, $admin] as $dashboardUser) {
            $this->actingAs($dashboardUser)->get('/dashboard')
                ->assertOk()
                ->assertViewHas('kpis', function (array $kpis): bool {
                    return $kpis['total'] === 1
                        && $kpis['team'] === 1
                        && $kpis['private_mine'] === 0
                        && $kpis['filtered_total'] === 1;
                })
                ->assertViewHas('charts', function (array $charts): bool {
                    return ! in_array('Tanpa RHK (Private)', $charts['jenis_rhk']['labels'], true)
                        && ! in_array('Salemba', $charts['lokasi']['labels'], true);
                });
        }

        // 4. Direct AiDescriptionService call also protects private report
        $directAi = app(AiDescriptionService::class)->suggest('PRIVATE_RAHASIA_USER_A_999', [
            'user_id' => $admin->id,
        ]);
        $this->assertStringNotContainsString(
            'TOKEN_RAHASIA_PRIVATE_USER_A_777',
            collect($directAi['suggestions'])->pluck('text')->implode("\n")
        );

        // 5. Owner CAN delete own private report
        $this->actingAs($userA)->delete("/laporan/{$privateReport->id}")->assertRedirect(route('laporan.index'));
        $this->assertDatabaseMissing('laporan', ['id' => $privateReport->id]);
    }
}
