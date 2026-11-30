<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiRecommenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_requires_authentication_and_validates_input(): void
    {
        $this->postJson('/ai/recommend-description', ['nama_pekerjaan' => 'Troubleshooting WiFi'])
            ->assertStatus(401);

        $user = User::factory()->anggota()->create();

        $this->actingAs($user)
            ->postJson('/ai/recommend-description', ['nama_pekerjaan' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama_pekerjaan');
    }

    public function test_endpoint_uses_ollama_when_reachable_via_http_fake(): void
    {
        config()->set('ai.driver', 'auto');

        Http::fake([
            '127.0.0.1:11434/api/generate' => Http::response([
                'response' => json_encode([
                    'suggestions' => [
                        ['title' => 'Ollama A', 'summary' => 'Ringkas A', 'text' => "Step A1\nStep A2"],
                        ['title' => 'Ollama B', 'summary' => 'Ringkas B', 'text' => "Step B1\nStep B2"],
                        ['title' => 'Ollama C', 'summary' => 'Ringkas C', 'text' => "Step C1\nStep C2"],
                        ['title' => 'Ollama D', 'summary' => 'Ringkas D', 'text' => "Step D1\nStep D2"],
                    ],
                ]),
            ], 200),
        ]);

        $user = User::factory()->anggota()->create();

        $this->actingAs($user)
            ->postJson('/ai/recommend-description', [
                'nama_pekerjaan' => 'Supporting acara hybrid Zoom',
                'jenis_rhk' => 'Supporting',
                'lokasi' => 'Mersela',
            ])
            ->assertOk()
            ->assertJsonPath('source', 'ollama')
            ->assertJsonCount(4, 'suggestions');
    }

    public function test_endpoint_falls_back_to_local_suggestions_for_opstik_job_titles_and_isolates_private_reports(): void
    {
        config()->set('ai.driver', 'auto');
        config()->set('ai.history.enabled', true);

        Http::fake([
            '*' => static function (): void {
                throw new ConnectionException('Ollama offline');
            },
        ]);

        $owner = User::factory()->anggota()->create();
        $requester = User::factory()->anggota()->create();

        Laporan::factory()->private($owner)->create([
            'nama_pekerjaan' => 'Troubleshooting WiFi ruang rapat',
            'uraian' => "RAHASIA_WIFI_PRIBADI_OWNER\nReset controller AP ruang rapat",
        ]);

        $jobTitles = [
            'Relayout jaringan lantai 5',
            'Supporting acara hybrid Zoom',
            'Troubleshooting WiFi ruang rapat',
        ];

        foreach ($jobTitles as $title) {
            $response = $this->actingAs($requester)
                ->postJson('/ai/recommend-description', [
                    'nama_pekerjaan' => $title,
                    'lokasi' => 'Mersela',
                ])
                ->assertOk()
                ->assertJsonPath('source', 'local')
                ->assertJsonCount(4, 'suggestions');

            $suggestions = $response->json('suggestions');
            $joined = collect($suggestions)->pluck('text')->implode("\n");
            $this->assertStringNotContainsString('RAHASIA_WIFI_PRIBADI_OWNER', $joined);

            foreach ($suggestions as $suggestion) {
                $this->assertArrayHasKey('title', $suggestion);
                $this->assertArrayHasKey('summary', $suggestion);
                $this->assertArrayHasKey('text', $suggestion);
                $this->assertNotEmpty(trim($suggestion['text']));
            }
        }
    }

    public function test_endpoint_refresh_with_variant_and_exclude_texts_returns_four_distinct_suggestions(): void
    {
        config()->set('ai.driver', 'local');

        $user = User::factory()->anggota()->create();

        $firstRes = $this->actingAs($user)
            ->postJson('/ai/recommend-description', [
                'nama_pekerjaan' => 'Relayout jaringan lantai 5',
                'jenis_rhk' => 'Relayout Jaringan',
                'lokasi' => 'Salemba',
                'variant' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonCount(4, 'suggestions');

        $firstTexts = collect($firstRes->json('suggestions'))->pluck('text')->all();
        $this->assertCount(4, array_unique($firstTexts));

        $secondRes = $this->actingAs($user)
            ->postJson('/ai/recommend-description', [
                'nama_pekerjaan' => 'Relayout jaringan lantai 5',
                'jenis_rhk' => 'Relayout Jaringan',
                'lokasi' => 'Salemba',
                'variant' => 1,
                'exclude_texts' => $firstTexts,
            ])
            ->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonCount(4, 'suggestions');

        $secondTexts = collect($secondRes->json('suggestions'))->pluck('text')->all();
        $this->assertCount(4, array_unique($secondTexts));
        $this->assertSame([], array_values(array_intersect($firstTexts, $secondTexts)));
    }
}
