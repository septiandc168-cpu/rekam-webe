<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AiAssistantService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    private function makeUser(int $id = 1, string $roleName = 'anggota'): User
    {
        $user = new User([
            'name' => 'Test ' . ucfirst($roleName),
            'email' => "{$roleName}{$id}@example.com",
        ]);
        $user->id = $id;

        $role = new Role();
        $role->role_name = $roleName;
        $user->setRelation('role', $role);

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

    public function test_non_admin_cannot_access_admin_ai_verification_endpoints(): void
    {
        $anggota = $this->makeUser(201, 'anggota');

        $reviewRes = $this->actingAs($anggota)->postJson(route('ai.review-submission'), [
            'type' => 'rencana',
            'id' => '00000000-0000-0000-0000-000000000001',
        ]);
        $reviewRes->assertStatus(403);

        $draftRes = $this->actingAs($anggota)->postJson(route('ai.draft-revision'), [
            'type' => 'laporan',
            'id' => '00000000-0000-0000-0000-000000000001',
        ]);
        $draftRes->assertStatus(403);
    }

    public function test_review_submission_parses_structured_json_and_compares_laporan_with_rencana(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "```json\n" . json_encode([
                                'ringkasan' => [
                                    'Kegiatan patroli dilaksanakan di Pantai Cempedak oleh 25 peserta.',
                                    'Ditemukan 2 sarang penyu yang berhasil diamankan.',
                                ],
                                'pengecekan_silang' => [
                                    [
                                        'aspek' => 'Kesesuaian Realisasi vs Rencana',
                                        'status' => 'sesuai',
                                        'catatan' => 'Hasil patroli menjawab tujuan pelestarian sarang penyu.',
                                    ],
                                    [
                                        'aspek' => 'Keselarasan Kendala & Solusi',
                                        'status' => 'perlu_perhatian',
                                        'catatan' => 'Solusi belum merinci penanganan ombak pasang tinggi.',
                                    ],
                                ],
                                'kesimpulan' => 'Laporan cukup lengkap namun penjelasan solusi perlu diperjelas.',
                                'saran_poin_revisi' => [
                                    'Perjelas langkah mitigasi saat terjadi ombak pasang tinggi di bagian Solusi.',
                                ],
                            ]) . "\n```",
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $analysis = $service->reviewSubmission('laporan', [
            'tipe_laporan' => 'Laporan Realisasi dari Rencana Disetujui',
            'nama_kegiatan' => 'Patroli Penyu Pantai Cempedak',
            'lokasi' => 'Pantai Cempedak',
            'waktu_realisasi' => '10 Nov 2026',
            'peserta_realisasi' => '25 orang',
            'rencana_tujuan' => 'Melindungi sarang penyu dari ancaman predator dan pasang laut.',
            'hasil_dicapai' => 'Ditemukan 2 sarang penyu dalam kondisi aman.',
            'kendala' => 'Ombak pasang tinggi saat malam patroli.',
            'solusi' => 'Tim berkoordinasi dengan warga sekitar.',
        ]);

        $this->assertCount(2, $analysis['ringkasan']);
        $this->assertSame('sesuai', $analysis['pengecekan_silang'][0]['status']);
        $this->assertSame('perlu_perhatian', $analysis['pengecekan_silang'][1]['status']);
        $this->assertCount(1, $analysis['saran_poin_revisi']);

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';
            $systemInstruction = $request->data()['systemInstruction']['parts'][0]['text'] ?? '';

            return str_contains($prompt, '- Tujuan Rencana Awal: Melindungi sarang penyu')
                && str_contains($prompt, '- Kendala yang Dihadapi: Ombak pasang tinggi')
                && str_contains($prompt, '- Solusi yang Dilakukan: Tim berkoordinasi dengan warga sekitar.')
                && !str_contains($prompt, 'Metadata Lampiran')
                && str_contains($systemInstruction, 'JANGAN memeriksa atau menegur kelengkapan kolom kosong maupun kelengkapan unggahan dokumen/foto wajib');
        });
    }

    public function test_draft_revision_note_returns_clean_plain_text_and_includes_admin_notes(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "<p>Yth. Pelaksana,</p><p>**Mohon lengkapi**:</p>\n1. Perjelas rincian anggaran.<br>2. Unggah daftar hadir.",
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $draft = $service->draftRevisionNote(
            'rencana',
            [
                'nama_kegiatan' => 'Edukasi Konservasi Mangrove',
                'lokasi' => 'Desa Kendawangan',
                'deskripsi' => 'Pelatihan penanaman mangrove untuk pemuda desa.',
            ],
            'tolong perjelas rab konsumsi',
            ['Rincian kebutuhan belum mencantumkan satuan perlengkapan.']
        );

        $this->assertStringNotContainsString('<p>', $draft);
        $this->assertStringNotContainsString('**', $draft);
        $this->assertStringContainsString('Mohon lengkapi:', $draft);
        $this->assertStringContainsString('1. Perjelas rincian anggaran.', $draft);

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';
            $systemInstruction = $request->data()['systemInstruction']['parts'][0]['text'] ?? '';

            return str_contains($prompt, 'tolong perjelas rab konsumsi')
                && str_contains($prompt, 'Rincian kebutuhan belum mencantumkan satuan perlengkapan.')
                && str_contains($systemInstruction, 'Format baku wajib');
        });
    }

    public function test_review_laporan_langsung_omits_rencana_and_regular_only_fields(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'ringkasan' => ['Penanganan cepat temuan dugong di Kendawangan.'],
                                'pengecekan_silang' => [[
                                    'aspek' => 'Kesesuaian Deskripsi, Rangkaian & Hasil',
                                    'status' => 'sesuai',
                                    'catatan' => 'Deskripsi pelaksanaan, alur kegiatan, dan hasil sudah selaras.',
                                ]],
                                'kesimpulan' => 'Laporan langsung sudah baik secara substansi.',
                                'saran_poin_revisi' => [],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $analysis = $service->reviewSubmission('laporan', [
            'is_langsung' => true,
            'tipe_laporan' => 'Laporan Kegiatan Langsung (Tanpa Rencana Awal)',
            'nama_kegiatan' => 'Respon Cepat Penemuan Dugong',
            'lokasi' => 'Perairan Kendawangan',
            'waktu_realisasi' => '15 Des 2026',
            'deskripsi' => 'Penanganan temuan dugong mati bersama warga dan pihak terkait.',
            'rangkaian_kegiatan' => 'Pendataan, dokumentasi, dan penguburan bangkai.',
            'hasil_dicapai' => 'Bangkai dugong berhasil didokumentasikan dan ditangani.',
            'evaluasi_rekomendasi' => 'Perlu koordinasi cepat tim respon pesisir.',
            'kendala' => 'Harus diabaikan oleh builder karena laporan langsung',
        ]);

        $this->assertSame('sesuai', $analysis['pengecekan_silang'][0]['status']);

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

            return str_contains($prompt, 'CATATAN ATURAN LAPORAN LANGSUNG')
                && !str_contains($prompt, '- Kendala yang Dihadapi:')
                && !str_contains($prompt, '- Tujuan Rencana Awal:');
        });
    }

    public function test_narrative_request_sends_system_instruction_and_enriched_context(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');
        $user = $this->makeUser(109);
        RateLimiter::clear('ai-assist:' . $user->id);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '<p>Kegiatan berjalan lancar bersama Kelompok Nelayan Cempedak.</p>',
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson(route('ai.assist-narrative'), [
            'field' => 'hasil_dicapai',
            'mode' => 'generate',
            'context' => [
                'form_type' => 'laporan',
                'nama_kegiatan' => 'Patroli Pesisir',
                'kelompok' => 'Kelompok Nelayan Cempedak',
                'output_terisi' => '2 laporan lapangan dan dokumentasi.',
            ],
        ]);

        $response->assertOk();

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';
            $systemInstruction = $request->data()['systemInstruction']['parts'][0]['text'] ?? '';

            return str_contains($prompt, '- Kelompok / Komunitas Pelaksana: Kelompok Nelayan Cempedak')
                && str_contains($prompt, '- Isi Output Nyata: 2 laporan lapangan dan dokumentasi.')
                && str_contains($systemInstruction, 'Contoh ideal');
        });
    }

    public function test_review_flags_placeholder_text_such_as_tes_in_profil_peserta(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        // Simulasikan model AI yang keliru memberi status "sesuai" semua
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'ringkasan' => ['Kemah konservasi berjalan sesuai rencana.'],
                                'pengecekan_silang' => [[
                                    'aspek' => 'Kesesuaian Realisasi vs Rencana',
                                    'status' => 'sesuai',
                                    'catatan' => 'Sesuai rencana awal.',
                                ]],
                                'kesimpulan' => 'Layak disetujui.',
                                'saran_poin_revisi' => [],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $analysis = $service->reviewSubmission('laporan', [
            'is_langsung' => false,
            'tipe_laporan' => 'Laporan Realisasi dari Rencana Disetujui',
            'nama_kegiatan' => 'Kemah Konservasi Bahari',
            'rangkaian_kegiatan' => '<p>Pembukaan, diskusi konservasi, dan aksi bersih pantai bersama 30 peserta.</p>',
            'profil_peserta' => '<p>tes</p>',
            'hasil_dicapai' => '<p>Peserta memahami pentingnya konservasi pesisir.</p>',
            'output_nyata' => '<p>Daftar hadir, berita acara, dan data lapangan.</p>',
            'dampak_awal' => '<p>Meningkatnya partisipasi pemuda lokal menjaga pantai.</p>',
            'kendala' => '<p>Cuaca berangin saat sesi lapangan.</p>',
            'solusi' => '<p>Kegiatan dipindahkan ke pendopo terdekat.</p>',
            'evaluasi_rekomendasi' => '<p>Perlu koordinasi logistik lebih awal untuk kegiatan berikutnya.</p>',
        ]);

        $statuses = array_column($analysis['pengecekan_silang'], 'status');
        $this->assertContains('kurang_jelas', $statuses);
        $this->assertNotEmpty($analysis['saran_poin_revisi']);
        $this->assertStringContainsString('Profil Peserta', implode(' ', $analysis['saran_poin_revisi']));
        $this->assertStringContainsString('revisi', mb_strtolower($analysis['kesimpulan']));

        Http::assertSent(function ($request) {
            $prompt = $request->data()['contents'][0]['parts'][0]['text'] ?? '';

            return str_contains($prompt, 'Peringatan Pra-Pemeriksaan Sistem')
                && str_contains($prompt, 'Profil Peserta')
                && str_contains($prompt, '"tes"');
        });
    }

    public function test_review_flags_single_step_incomplete_rangkaian_kegiatan(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        // Simulasikan model AI yang keliru menilai rangkaian 1 poin sebagai "sesuai"
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'ringkasan' => ['Kemah konservasi berjalan 2 hari.'],
                                'pengecekan_silang' => [[
                                    'aspek' => 'Kualitas Rangkaian Kegiatan & Profil Peserta',
                                    'status' => 'sesuai',
                                    'catatan' => 'Rangkaian kegiatan informatif.',
                                ]],
                                'kesimpulan' => 'Layak disetujui.',
                                'saran_poin_revisi' => [],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $analysis = $service->reviewSubmission('laporan', [
            'is_langsung' => false,
            'tipe_laporan' => 'Laporan Realisasi dari Rencana Disetujui',
            'nama_kegiatan' => 'Kemah Konservasi Bahari',
            'rangkaian_kegiatan' => '<ol><li>Registrasi peserta dan pendirian tenda perkemahan di lokasi kegiatan Pulau Cempedak, Kendawangan.</li></ol>',
            'profil_peserta' => '<p>30 pemuda pesisir dan relawan konservasi dari Kecamatan Kendawangan.</p>',
            'hasil_dicapai' => '<p>Peserta mengikuti pelatihan konservasi penyu dan aksi bersih pantai.</p>',
            'output_nyata' => '<p>Daftar hadir, berita acara, dan data lapangan.</p>',
            'dampak_awal' => '<p>Meningkatnya kesadaran masyarakat menjaga pesisir.</p>',
            'kendala' => '<p>Cuaca berangin saat sesi malam.</p>',
            'solusi' => '<p>Jadwal diskusi disesuaikan ke pendopo.</p>',
            'evaluasi_rekomendasi' => '<p>Koordinasi logistik perlu disiapkan lebih awal.</p>',
        ]);

        $this->assertCount(1, $analysis['pengecekan_silang']);
        $this->assertSame('kurang_jelas', $analysis['pengecekan_silang'][0]['status']);
        $this->assertStringContainsString('belum lengkap', $analysis['pengecekan_silang'][0]['catatan']);
        $this->assertStringContainsString('Rangkaian Kegiatan', implode(' ', $analysis['saran_poin_revisi']));
        $this->assertStringContainsString('revisi', mb_strtolower($analysis['kesimpulan']));
    }

    public function test_review_flags_generic_or_too_brief_real_world_narratives(): void
    {
        Config::set('services.gemini.api_key', 'AIzaTestKey123');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'ringkasan' => ['Sosialisasi konservasi di sekolah.'],
                                'pengecekan_silang' => [[
                                    'aspek' => 'Kedalaman Output, Dampak & Evaluasi',
                                    'status' => 'sesuai',
                                    'catatan' => 'Cukup baik.',
                                ]],
                                'kesimpulan' => 'Sudah baik.',
                                'saran_poin_revisi' => [],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        /** @var AiAssistantService $service */
        $service = app(AiAssistantService::class);
        $analysis = $service->reviewSubmission('laporan', [
            'is_langsung' => false,
            'tipe_laporan' => 'Laporan Realisasi dari Rencana Disetujui',
            'nama_kegiatan' => 'Edukasi Konservasi Mangrove',
            'rangkaian_kegiatan' => '<ol><li>Pembukaan dan pengantar materi.</li><li>Praktik lapangan dan penutupan.</li></ol>',
            'profil_peserta' => '<p>25 siswa SMA dan 5 guru pendamping di Kecamatan Kendawangan.</p>',
            'hasil_dicapai' => '<p>Kegiatan berjalan lancar.</p>',
            'output_nyata' => '<p>Tersedia 1 laporan kegiatan, daftar hadir, dan dokumentasi lapangan.</p>',
            'dampak_awal' => '<p>Siswa mulai berinisiatif memilah sampah di lingkungan kelas masing-masing.</p>',
            'kendala' => '<p>Tidak ada kendala yang berarti</p>',
            'solusi' => '<p>Tim melakukan briefing singkat sebelum kegiatan dimulai bersama guru.</p>',
            'evaluasi_rekomendasi' => '<p>Sudah bagus.</p>',
        ]);

        $saranText = implode(' ', $analysis['saran_poin_revisi']);
        $this->assertStringContainsString('Hasil yang Dicapai', $saranText);
        $this->assertStringContainsString('Catatan Evaluasi & Rekomendasi', $saranText);
        $this->assertStringNotContainsString('Kendala yang Dihadapi', $saranText);

        $statuses = array_column($analysis['pengecekan_silang'], 'status');
        $this->assertContains('perlu_perhatian', $statuses);
    }
}
