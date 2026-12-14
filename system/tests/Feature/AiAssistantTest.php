<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    private function makeUser(int $id = 1): User
    {
        $user = new User([
            'name' => 'Test Anggota',
            'email' => "anggota{$id}@example.com",
        ]);
        $user->id = $id;

        return $user;
    }

    public function test_guest_cannot_access_ai_assist_endpoint(): void
    {
        $response = $this->postJson(route('ai.assist-narrative'), [
            'field' => 'deskripsi',
            'mode' => 'generate',
        ]);

        $response->assertStatus(401);
    }

    public function test_returns_503_when_gemini_api_key_is_not_configured(): void
    {
        Config::set('services.gemini.api_key', '');
        $user = $this->makeUser(101);
        RateLimiter::clear('ai-assist:' . $user->id);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'deskripsi',
            'mode' => 'generate',
            'context' => [
                'form_type' => 'rencana',
                'nama_kegiatan' => 'Patroli Penyu Pantai Cempedak',
            ],
        ]);

        $response->assertStatus(503)
            ->assertJsonFragment(['message' => 'Layanan AI belum dikonfigurasi. Silakan tambahkan GEMINI_API_KEY pada file .env sistem.']);
    }

    public function test_refine_requires_existing_content(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        $user = $this->makeUser(102);
        RateLimiter::clear('ai-assist:' . $user->id);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'tujuan',
            'mode' => 'refine',
            'content' => '<p><br></p>',
        ]);

        $response->assertStatus(422);
    }

    public function test_generate_narrative_successfully_sanitizes_markdown_fences_and_unsafe_tags(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Config::set('services.gemini.model', 'gemini-3.5-flash-lite');
        $user = $this->makeUser(103);
        RateLimiter::clear('ai-assist:' . $user->id);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => "```html\n<p>Kegiatan <strong>Patroli Penyu</strong> dilaksanakan di Pulau Cempedak.</p><script>alert(1)</script><ul><li>Monitoring sarang penyu</li></ul>\n```",
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'deskripsi',
            'mode' => 'generate',
            'content' => 'patroli penyu pulau cempedak',
            'context' => [
                'form_type' => 'laporan_langsung',
                'nama_kegiatan' => 'Patroli Penyu',
                'lokasi' => 'Pulau Cempedak',
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'html' => '<p>Kegiatan <strong>Patroli Penyu</strong> dilaksanakan di Pulau Cempedak.</p><ul><li>Monitoring sarang penyu</li></ul>',
                'remaining' => 29,
            ]);

        Http::assertSent(function ($request) {
            return $request->hasHeader('x-goog-api-key', 'test-key')
                && str_contains($request->url(), 'gemini-3.5-flash-lite:generateContent');
        });
    }

    public function test_rate_limit_blocks_after_thirty_requests(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        $user = $this->makeUser(104);
        $rateKey = 'ai-assist:' . $user->id;
        RateLimiter::clear($rateKey);

        for ($i = 0; $i < 30; $i++) {
            RateLimiter::hit($rateKey, 3600);
        }

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'deskripsi',
            'mode' => 'generate',
            'context' => ['nama_kegiatan' => 'Tes Limit'],
        ]);

        $response->assertStatus(429);
        RateLimiter::clear($rateKey);
    }

    public function test_returns_clear_message_when_gemini_reports_invalid_api_key_400(): void
    {
        Config::set('services.gemini.api_key', 'AIzaInvalidKey');
        $user = $this->makeUser(105);
        RateLimiter::clear('ai-assist:' . $user->id);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 400,
                    'message' => 'API key not valid. Please pass a valid API key.',
                    'status' => 'INVALID_ARGUMENT',
                ],
            ], 400),
        ]);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'deskripsi',
            'mode' => 'generate',
            'context' => ['nama_kegiatan' => 'Tes Key'],
        ]);

        $response->assertStatus(502)
            ->assertJsonFragment(['message' => 'API Key Gemini tidak valid atau tidak memiliki izin akses. Periksa kembali nilai GEMINI_API_KEY di file .env.']);
    }

    public function test_prompt_includes_field_scope_and_sibling_narrative_context(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');
        $user = $this->makeUser(106);
        RateLimiter::clear('ai-assist:' . $user->id);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '<ul><li>Meningkatkan kesadaran siswa terhadap pengelolaan sampah.</li></ul>',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'tujuan',
            'mode' => 'generate',
            'context' => [
                'form_type' => 'rencana',
                'nama_kegiatan' => 'Edukasi Pilah Sampah',
                'deskripsi_terisi' => 'Kegiatan sosialisasi pemilahan sampah organik dan anorganik bagi siswa SMP.',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('html', '<ul><li>Meningkatkan kesadaran siswa terhadap pengelolaan sampah.</li></ul>');

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

            return str_contains($prompt, 'Form Rencana Kegiatan')
                && str_contains($prompt, 'Kolom Target: Tujuan Kegiatan')
                && str_contains($prompt, 'DILARANG menulis judul dokumen')
                && str_contains($prompt, '- Isi Deskripsi Kegiatan: Kegiatan sosialisasi pemilahan sampah organik dan anorganik bagi siswa SMP.');
        });
    }
}
