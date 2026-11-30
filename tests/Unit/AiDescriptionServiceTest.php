<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\User;
use App\Services\AiDescriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiDescriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_ollama_response_when_available(): void
    {
        config()->set('ai.driver', 'auto');

        Http::fake([
            '127.0.0.1:11434/api/generate' => Http::response([
                'response' => json_encode([
                    'suggestions' => [
                        [
                            'title' => 'Saran Ollama 1',
                            'summary' => 'Ringkasan 1',
                            'text' => "Baris satu\nBaris dua",
                        ],
                        [
                            'title' => 'Saran Ollama 2',
                            'summary' => 'Ringkasan 2',
                            'text' => "Baris tiga\nBaris empat",
                        ],
                        [
                            'title' => 'Saran Ollama 3',
                            'summary' => 'Ringkasan 3',
                            'text' => "Baris lima\nBaris enam",
                        ],
                        [
                            'title' => 'Saran Ollama 4',
                            'summary' => 'Ringkasan 4',
                            'text' => "Baris tujuh\nBaris delapan",
                        ],
                    ],
                ]),
            ], 200),
        ]);

        $service = app(AiDescriptionService::class);
        $result = $service->suggest('Supporting acara hybrid Zoom', [
            'jenis_rhk' => 'Supporting',
            'lokasi' => 'Mersela',
        ]);

        $this->assertSame('ollama', $result['source']);
        $this->assertCount(4, $result['suggestions']);
        $this->assertSame('Saran Ollama 1', $result['suggestions'][0]['title']);
    }

    public function test_falls_back_to_local_recommender_when_ollama_is_unreachable(): void
    {
        config()->set('ai.driver', 'auto');

        Http::fake([
            '*' => static function (): void {
                throw new ConnectionException('Connection refused');
            },
        ]);

        $service = app(AiDescriptionService::class);

        $titles = [
            'Relayout jaringan lantai 5',
            'Supporting acara hybrid Zoom',
            'Troubleshooting WiFi ruang rapat',
        ];

        foreach ($titles as $title) {
            $result = $service->suggest($title, ['lokasi' => 'Salemba']);

            $this->assertSame('local', $result['source']);
            $this->assertCount(4, $result['suggestions']);

            foreach ($result['suggestions'] as $item) {
                $this->assertNotEmpty($item['title']);
                $this->assertNotEmpty($item['summary']);
                $this->assertNotEmpty($item['text']);
            }
        }
    }

    public function test_historical_matcher_enforces_private_report_isolation(): void
    {
        config()->set('ai.driver', 'local');
        config()->set('ai.history.enabled', true);

        $owner = User::factory()->anggota()->create();
        $otherUser = User::factory()->anggota()->create();

        Laporan::factory()->private($owner)->create([
            'nama_pekerjaan' => 'Konfigurasi Switch Core Rahasia Lantai 9',
            'uraian' => "SECRET_PRIVATE_UNIT_MARKER\nBackup running-config switch core lantai 9",
        ]);

        $service = app(AiDescriptionService::class);

        $otherResult = $service->suggest('Konfigurasi Switch Core Rahasia Lantai 9', [
            'user_id' => $otherUser->id,
        ]);

        $otherJoined = collect($otherResult['suggestions'])->pluck('text')->implode("\n");
        $this->assertStringNotContainsString('SECRET_PRIVATE_UNIT_MARKER', $otherJoined);

        $ownerResult = $service->suggest('Konfigurasi Switch Core Rahasia Lantai 9', [
            'user_id' => $owner->id,
        ]);

        $ownerJoined = collect($ownerResult['suggestions'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('SECRET_PRIVATE_UNIT_MARKER', $ownerJoined);
    }

    public function test_variant_and_exclude_texts_return_distinct_local_suggestions_and_pass_ollama_refresh_options(): void
    {
        config()->set('ai.driver', 'local');

        $service = app(AiDescriptionService::class);
        $baseContext = [
            'jenis_rhk' => 'Supporting',
            'lokasi' => 'Mersela',
            'lokasi_detail' => 'Aula Lt. 2',
        ];

        $first = $service->suggest('Supporting acara hybrid Zoom', array_merge($baseContext, [
            'variant' => 0,
        ]));

        $this->assertSame('local', $first['source']);
        $this->assertCount(4, $first['suggestions']);
        $firstTexts = collect($first['suggestions'])->pluck('text')->all();

        $second = $service->suggest('Supporting acara hybrid Zoom', array_merge($baseContext, [
            'variant' => 1,
            'exclude_texts' => $firstTexts,
        ]));

        $this->assertSame('local', $second['source']);
        $this->assertCount(4, $second['suggestions']);
        $secondTexts = collect($second['suggestions'])->pluck('text')->all();

        $this->assertCount(4, array_unique($secondTexts));
        $this->assertSame([], array_values(array_intersect($firstTexts, $secondTexts)));

        // Verify Ollama mode passes bumped temperature, seed, and excludes repeated suggestions
        config()->set('ai.driver', 'auto');
        config()->set('ai.ollama.temperature', 0.4);

        $capturedPayload = null;
        Http::fake([
            '127.0.0.1:11434/api/generate' => function ($request) use (&$capturedPayload, $firstTexts) {
                $capturedPayload = $request->data();

                return Http::response([
                    'response' => json_encode([
                        'suggestions' => [
                            ['title' => 'Duplikat Lama', 'summary' => 'Harus difilter', 'text' => $firstTexts[0]],
                            ['title' => 'Fresh 1', 'summary' => 'Baru 1', 'text' => "Sudut pandang segar 1\nLangkah teknis baru 1"],
                            ['title' => 'Fresh 2', 'summary' => 'Baru 2', 'text' => "Sudut pandang segar 2\nLangkah teknis baru 2"],
                            ['title' => 'Fresh 3', 'summary' => 'Baru 3', 'text' => "Sudut pandang segar 3\nLangkah teknis baru 3"],
                        ],
                    ]),
                ], 200);
            },
        ]);

        $ollamaRefresh = $service->suggest('Supporting acara hybrid Zoom', array_merge($baseContext, [
            'variant' => 1,
            'exclude_texts' => [$firstTexts[0]],
        ]));

        $this->assertSame('ollama', $ollamaRefresh['source']);
        $this->assertCount(4, $ollamaRefresh['suggestions']);
        $ollamaTexts = collect($ollamaRefresh['suggestions'])->pluck('text')->all();
        $this->assertNotContains($firstTexts[0], $ollamaTexts);
        $this->assertNotNull($capturedPayload);
        $this->assertSame(102, $capturedPayload['options']['seed'] ?? null);
        $this->assertEqualsWithDelta(0.55, $capturedPayload['options']['temperature'] ?? 0, 0.001);
        $this->assertStringContainsString('HINDARI', $capturedPayload['prompt'] ?? '');
    }
}
