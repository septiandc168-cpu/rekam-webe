<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiAssistantService
{
    /**
     * Spesifikasi ketat per kolom form agar output AI tepat guna, ringkas, dan tidak melebar ke kolom lain.
     */
    private const FIELD_SPECS = [
        'deskripsi' => [
            'label' => 'Deskripsi Kegiatan',
            'rencana_guide' => 'Jelaskan gambaran umum kegiatan: apa yang akan dilakukan, di mana lokasinya, siapa sasarannya, dan bagaimana rencana pelaksanaannya.',
            'laporan_guide' => 'Jelaskan gambaran umum, latar belakang singkat, dan konteks kegiatan yang telah dilaksanakan di lapangan.',
            'format' => '1–2 paragraf singkat dan padat (sekitar 60–110 kata).',
            'avoid' => 'Jangan cantumkan judul dokumen, sub-judul I/II/A/B, daftar tujuan, ataupun rincian anggaran/perlengkapan.',
        ],
        'tujuan' => [
            'label' => 'Tujuan Kegiatan',
            'rencana_guide' => 'Sebutkan tujuan utama yang ingin dicapai dari kegiatan ini secara jelas, terukur, dan relevan dengan deskripsi kegiatan.',
            'laporan_guide' => 'Sebutkan tujuan utama pelaksanaan kegiatan.',
            'format' => 'Langsung daftar poin <ul><li>...</li></ul> berisi 3–5 poin tujuan singkat (tanpa paragraf latar belakang).',
            'avoid' => 'Jangan menulis nama kegiatan sebagai judul, jangan menulis latar belakang, dan jangan menulis sub-judul "Tujuan Kegiatan".',
        ],
        'rincian_kebutuhan' => [
            'label' => 'Rincian Kebutuhan',
            'rencana_guide' => 'Tuliskan daftar kebutuhan kegiatan seperti barang/alat, sewa, perlengkapan lapangan, konsumsi, atau dukungan operasional yang dibutuhkan.',
            'laporan_guide' => 'Tuliskan rincian kebutuhan operasional kegiatan.',
            'format' => 'Langsung daftar poin <ul><li>...</li></ul> yang dikelompokkan rapi (tanpa narasi panjang dan tanpa mengarang nominal harga/jumlah yang tidak disebutkan pengguna).',
            'avoid' => 'Jangan mengarang nominal rupiah atau jumlah unit fiktif jika tidak tertulis pada catatan pengguna.',
        ],
        'rangkaian_kegiatan' => [
            'label' => 'Rangkaian Kegiatan / Alur Acara',
            'rencana_guide' => 'Uraikan urutan pelaksanaan kegiatan dari awal hingga akhir.',
            'laporan_guide' => 'Uraikan urutan jalannya acara dari awal pembukaan, sesi inti, hingga penutupan sesuai pelaksanaan.',
            'format' => 'Langsung daftar berurutan <ol><li>...</li></ol> berisi 3–6 tahapan kegiatan yang runtut.',
            'avoid' => 'Jangan menulis latar belakang, hasil akhir, maupun evaluasi.',
        ],
        'profil_peserta' => [
            'label' => 'Profil Peserta',
            'rencana_guide' => 'Jelaskan kelompok sasaran dan latar belakang peserta.',
            'laporan_guide' => 'Jelaskan latar belakang peserta yang hadir: profesi/peran, asal daerah, rentang usia, atau kelompok sasaran.',
            'format' => '1 paragraf singkat atau 2–4 poin ringkas (sekitar 30–70 kata).',
            'avoid' => 'Jangan mengulang urutan acara atau hasil kegiatan, dan jangan mengarang jumlah angka peserta bila tidak ada di konteks.',
        ],
        'hasil_dicapai' => [
            'label' => 'Hasil yang Dicapai',
            'rencana_guide' => 'Jelaskan capaian utama yang diharapkan.',
            'laporan_guide' => 'Jelaskan pencapaian utama yang berhasil diperoleh dari pelaksanaan kegiatan ini (selaras dengan tujuan kegiatan jika tersedia).',
            'format' => '1 paragraf ringkas atau 3–5 poin <ul><li>...</li></ul> yang fokus pada capaian utama (sekitar 50–100 kata).',
            'avoid' => 'Jangan mengulang kronologi acara, jangan bahas kendala, dan jangan bahas rekomendasi.',
        ],
        'output_nyata' => [
            'label' => 'Output Nyata',
            'rencana_guide' => 'Sebutkan keluaran fisik/konkret yang ditargetkan.',
            'laporan_guide' => 'Sebutkan produk, dokumen, data, atau hasil fisik konkret yang benar-benar dihasilkan dari kegiatan (misal: berita acara, daftar hadir, dokumentasi, data lapangan, bibit/materi).',
            'format' => 'Langsung daftar poin <ul><li>...</li></ul> berisi 3–5 keluaran konkret.',
            'avoid' => 'Jangan menulis narasi latar belakang maupun dampak jangka panjang.',
        ],
        'dampak_awal' => [
            'label' => 'Dampak Awal yang Terlihat',
            'rencana_guide' => 'Deskripsikan dampak awal yang diharapkan.',
            'laporan_guide' => 'Deskripsikan perubahan positif atau respons awal yang sudah mulai terlihat di masyarakat, peserta, atau lingkungan setelah kegiatan berlangsung.',
            'format' => '1–2 paragraf singkat dan realistis (sekitar 50–90 kata).',
            'avoid' => 'Jangan mengulang daftar output fisik atau kendala teknis.',
        ],
        'kendala' => [
            'label' => 'Kendala yang Dihadapi',
            'rencana_guide' => 'Sebutkan potensi kendala pelaksanaan.',
            'laporan_guide' => 'Sebutkan hambatan, kendala teknis, atau tantangan yang muncul selama pelaksanaan kegiatan secara objektif.',
            'format' => '1 paragraf singkat atau 2–4 poin <ul><li>...</li></ul>.',
            'avoid' => 'Jangan memasukkan bagian solusi atau rekomendasi di kolom ini.',
        ],
        'solusi' => [
            'label' => 'Solusi yang Dilakukan',
            'rencana_guide' => 'Jelaskan langkah mitigasi kendala.',
            'laporan_guide' => 'Jelaskan langkah konkret yang telah dilakukan tim untuk mengatasi kendala yang terjadi (pastikan menjawab kendala pada kolom sebelumnya bila tersedia).',
            'format' => '1 paragraf singkat atau 2–4 poin <ul><li>...</li></ul> yang langsung menjawab kendala.',
            'avoid' => 'Jangan mengulang uraian panjang kendala dan jangan menulis evaluasi umum.',
        ],
        'evaluasi_rekomendasi' => [
            'label' => 'Catatan Evaluasi & Rekomendasi',
            'rencana_guide' => 'Berikan catatan evaluasi dan rekomendasi.',
            'laporan_guide' => 'Berikan penilaian keseluruhan terhadap efektivitas pelaksanaan kegiatan beserta saran perbaikan konkret untuk kegiatan serupa di masa depan.',
            'format' => '1 paragraf evaluasi singkat diikuti 2–3 poin rekomendasi <ul><li>...</li></ul>.',
            'avoid' => 'Jangan mengulang kembali deskripsi awal kegiatan atau susunan acara.',
        ],
    ];

    /**
     * Menghasilkan atau merapikan teks narasi form menggunakan Google Gemini API.
     *
     * @throws RuntimeException
     */
    public function assistNarrative(string $field, string $mode, string $content, array $context = []): string
    {
        $prompt = $this->buildPrompt($field, $mode, $content, $context);
        $rawText = $this->callGemini(
            $prompt,
            $mode === 'refine' ? 0.25 : 0.4,
            512,
            null,
            $this->buildNarrativeSystemInstruction()
        );
        $cleanedHtml = $this->sanitizeOutputHtml($rawText);

        if (trim(strip_tags($cleanedHtml)) === '') {
            throw new RuntimeException('AI tidak menghasilkan teks yang dapat digunakan. Silakan coba lagi.', 502);
        }

        return $cleanedHtml;
    }

    /**
     * Menganalisis ringkasan dan konsistensi pengajuan rencana/laporan untuk verifikasi Admin.
     *
     * @throws RuntimeException
     */
    public function reviewSubmission(string $type, array $data): array
    {
        $qualityFindings = $this->detectNarrativeQualityFindings($type, $data);
        $prompt = $this->buildReviewPrompt($type, $data, $qualityFindings);
        $rawText = $this->callGemini(
            $prompt,
            0.2,
            950,
            'application/json',
            $this->buildReviewSystemInstruction()
        );

        $analysis = $this->parseReviewJson($rawText);

        return $this->applyDeterministicReviewGuard($analysis, $qualityFindings);
    }

    /**
     * Menyusun draf catatan revisi formal berbahasa Indonesia untuk modal Minta Revisi Admin.
     *
     * @throws RuntimeException
     */
    public function draftRevisionNote(string $type, array $data, string $adminNotes = '', array $aiFindings = []): string
    {
        $mergedFindings = array_values(array_unique(array_merge(
            $aiFindings,
            array_map(fn (array $f): string => $f['message'], $this->detectNarrativeQualityFindings($type, $data))
        )));

        $prompt = $this->buildRevisionDraftPrompt($type, $data, $adminNotes, $mergedFindings);
        $rawText = $this->callGemini(
            $prompt,
            0.3,
            400,
            null,
            $this->buildRevisionSystemInstruction()
        );
        $cleaned = $this->sanitizePlainText($rawText);

        if ($cleaned === '') {
            throw new RuntimeException('AI tidak menghasilkan draf catatan revisi. Silakan coba lagi.', 502);
        }

        return $cleaned;
    }

    /**
     * Mengirim permintaan terpadu ke Google Gemini API dengan penanganan error yang konsisten.
     *
     * @throws RuntimeException
     */
    private function callGemini(
        string $prompt,
        float $temperature,
        int $maxOutputTokens,
        ?string $responseMimeType = null,
        ?string $systemInstruction = null
    ): string {
        $apiKey = trim((string) config('services.gemini.api_key'), " \t\n\r\0\x0B\"'");
        if ($apiKey === '') {
            throw new RuntimeException('Layanan AI belum dikonfigurasi. Silakan tambahkan GEMINI_API_KEY pada file .env sistem.', 503);
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(5, (int) config('services.gemini.timeout', 25));
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $generationConfig = [
            'temperature' => $temperature,
            'maxOutputTokens' => $maxOutputTokens,
        ];
        if ($responseMimeType !== null) {
            $generationConfig['responseMimeType'] = $responseMimeType;
        }

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => $generationConfig,
        ];
        if ($systemInstruction !== null && trim($systemInstruction) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ];
        }

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($endpoint, $payload);
        } catch (\Throwable $e) {
            Log::error('Gemini API request exception', ['error' => $e->getMessage()]);
            throw new RuntimeException('Gagal menghubungi layanan AI. Periksa koneksi internet server dan coba lagi.', 502);
        }

        if (!$response->successful()) {
            $status = $response->status();
            $body = $response->json();
            $apiMsg = (string) ($body['error']['message'] ?? $response->body());
            $reason = (string) data_get($body, 'error.details.0.reason', '');
            Log::warning('Gemini API error response', [
                'status' => $status,
                'model' => $model,
                'message' => $apiMsg,
            ]);

            if ($status === 401 || $status === 403 || $reason === 'API_KEY_INVALID' || stripos($apiMsg, 'API key not valid') !== false) {
                throw new RuntimeException('API Key Gemini tidak valid atau tidak memiliki izin akses. Periksa kembali nilai GEMINI_API_KEY di file .env.', 502);
            }
            if ($status === 404) {
                throw new RuntimeException("Model AI ({$model}) tidak tersedia pada API Gemini. Periksa konfigurasi GEMINI_MODEL di file .env.", 502);
            }
            if ($status === 429) {
                throw new RuntimeException('Kuota permintaan ke Gemini AI sedang penuh. Tunggu beberapa saat lalu coba lagi.', 429);
            }

            throw new RuntimeException('Layanan AI mengembalikan kesalahan (' . $status . '). Silakan coba beberapa saat lagi.', 502);
        }

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        if (trim($rawText) === '') {
            throw new RuntimeException('AI tidak menghasilkan teks yang dapat digunakan. Silakan coba lagi.', 502);
        }

        return $rawText;
    }

    /**
     * Daftar nama kolom yang valid untuk validasi request.
     */
    public static function allowedFields(): array
    {
        return array_keys(self::FIELD_SPECS);
    }

    private function buildPrompt(string $field, string $mode, string $content, array $context): string
    {
        $spec = self::FIELD_SPECS[$field] ?? [
            'label' => ucfirst(str_replace('_', ' ', $field)),
            'rencana_guide' => "Susun isi kolom {$field} secara jelas dan ringkas.",
            'laporan_guide' => "Susun isi kolom {$field} secara jelas dan ringkas.",
            'format' => '1–2 paragraf singkat.',
            'avoid' => 'Jangan menyertakan judul dokumen atau sub-judul section.',
        ];

        $formType = $context['form_type'] ?? 'laporan';
        $isRencana = $formType === 'rencana';
        $fieldGuide = $isRencana ? $spec['rencana_guide'] : $spec['laporan_guide'];
        $plainContent = $this->toPlainSnippet($content, 4000);

        $formLabel = match ($formType) {
            'rencana' => 'Form Rencana Kegiatan',
            'laporan_langsung' => 'Form Laporan Kegiatan Langsung',
            default => 'Form Laporan Kegiatan',
        };

        $contextLines = [];
        if (!empty($context['nama_kegiatan'])) {
            $contextLines[] = '- Nama Kegiatan: ' . trim((string) $context['nama_kegiatan']);
        }
        if (!empty($context['jenis_kegiatan'])) {
            $contextLines[] = '- Jenis Kegiatan: ' . trim((string) $context['jenis_kegiatan']);
        }
        if (!empty($context['lokasi'])) {
            $contextLines[] = '- Lokasi: ' . trim((string) $context['lokasi']);
        }
        if (!empty($context['tanggal_mulai'])) {
            $tgl = trim((string) $context['tanggal_mulai']);
            if (!empty($context['tanggal_selesai']) && $context['tanggal_selesai'] !== $context['tanggal_mulai']) {
                $tgl .= ' s/d ' . trim((string) $context['tanggal_selesai']);
            }
            $contextLines[] = '- Tanggal: ' . $tgl;
        }
        if (!empty($context['peserta'])) {
            $contextLines[] = '- Jumlah Peserta: ' . trim((string) $context['peserta']) . ' orang';
        }
        if (!empty($context['kelompok'])) {
            $contextLines[] = '- Kelompok / Komunitas Pelaksana: ' . trim((string) $context['kelompok']);
        }
        if (!empty($context['deskripsi_rencana'])) {
            $deskripsiRencanaSnippet = $this->toPlainSnippet((string) $context['deskripsi_rencana'], 400);
            if ($deskripsiRencanaSnippet !== '') {
                $contextLines[] = '- Deskripsi Rencana Awal: ' . $deskripsiRencanaSnippet;
            }
        }
        if (!empty($context['tujuan_rencana'])) {
            $tujuanSnippet = $this->toPlainSnippet((string) $context['tujuan_rencana'], 450);
            if ($tujuanSnippet !== '') {
                $contextLines[] = '- Tujuan Rencana Awal: ' . $tujuanSnippet;
            }
        }

        // Sertakan isian kolom lain yang sudah diisi user sebagai referensi silang agar konsisten
        $relatedMap = [
            'deskripsi_terisi' => 'Isi Deskripsi Kegiatan',
            'tujuan_terisi' => 'Isi Tujuan Kegiatan',
            'rangkaian_terisi' => 'Isi Rangkaian Kegiatan',
            'hasil_terisi' => 'Isi Hasil Dicapai',
            'output_terisi' => 'Isi Output Nyata',
            'dampak_terisi' => 'Isi Dampak Awal',
            'kendala_terisi' => 'Isi Kendala Dihadapi',
        ];
        foreach ($relatedMap as $key => $label) {
            if (!empty($context[$key])) {
                $snippet = $this->toPlainSnippet((string) $context[$key], 500);
                if ($snippet !== '') {
                    $contextLines[] = "- {$label}: {$snippet}";
                }
            }
        }

        $contextBlock = !empty($contextLines)
            ? implode("\n", $contextLines)
            : '- (Belum ada data konteks tambahan di form)';

        $taskInstruction = $mode === 'refine'
            ? "Mode: RAPIKAN BAHASA — Perbaiki ejaan (EYD), tanda baca, pilihan kata, dan struktur kalimat dari catatan pengguna di bawah agar menjadi Bahasa Indonesia formal yang ringkas dan profesional, tanpa menambah informasi baru yang tidak ada di catatan."
            : ($plainContent !== ''
                ? "Mode: KEMBANGKAN DARI POIN PENGGUNA — Ubah catatan/poin singkat pengguna di bawah menjadi isian kolom \"{$spec['label']}\" yang rapi, formal, dan siap pakai."
                : "Mode: BUAT DRAF KOLOM — Susun draf awal isian kolom \"{$spec['label']}\" yang langsung cocok ditempatkan di dalam kotak input tersebut berdasarkan konteks kegiatan.");

        $userInputBlock = $plainContent !== ''
            ? $plainContent
            : '(Kosong — susun draf langsung berdasarkan konteks kegiatan di atas)';

        return <<<PROMPT
Anda membantu pengguna mengisi SATU kolom input spesifik pada {$formLabel} milik Yayasan WeBe (organisasi konservasi lingkungan, edukasi, dan pemberdayaan masyarakat di Indonesia).

Kolom Target: {$spec['label']}
Fungsi Kolom: {$fieldGuide}
Format & Panjang Ideal: {$spec['format']}
Batasan Konten: {$spec['avoid']}
{$taskInstruction}

Konteks Form Saat Ini:
{$contextBlock}

Catatan / Teks Pengguna di Kolom Target:
{$userInputBlock}

ATURAN WAJIB OUTPUT:
1. Tulis HANYA isi untuk kolom "{$spec['label']}" saja — jangan membuat dokumen lengkap atau proposal multi-bagian.
2. DILARANG menulis judul dokumen (seperti "RENCANA KEGIATAN", "LAPORAN KEGIATAN"), nama kegiatan sebagai judul, sub-judul bernomor/berhuruf (seperti "I. Latar Belakang", "A. Tujuan Kegiatan", "II. Gambaran Umum"), atau mengulang label kolom.
3. Gunakan 100% Bahasa Indonesia formal yang baik dan benar (EYD). DILARANG mencampur kata bahasa Inggris (seperti "and", "or").
4. JANGAN mengarang fakta spesifik seperti angka peserta, nominal anggaran, tanggal, atau nama tempat/desa yang tidak ada pada konteks/catatan pengguna. Hindari tanda kurung siku [...] kecuali benar-benar diperlukan.
5. Kembalikan HANYA fragmen HTML bersih untuk editor Summernote memakai tag sederhana: <p>, <ul>, <ol>, <li>, <strong>, <br>. Tanpa heading (<h1>-<h6>), tanpa ```html, dan tanpa kalimat pengantar.
PROMPT;
    }

    private function toPlainSnippet(string $html, int $maxLength): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($plain === '') {
            return '';
        }

        return mb_strlen($plain) > $maxLength
            ? mb_substr($plain, 0, $maxLength) . '...'
            : $plain;
    }

    private function sanitizeOutputHtml(string $rawText): string
    {
        $cleaned = trim($rawText);

        // Hapus pembungkus markdown code fence jika model tetap mengembalikannya
        $cleaned = preg_replace('/^```(?:html)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned);

        // Hapus blok script/style beserta isinya sebelum strip_tags
        $cleaned = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $cleaned) ?? $cleaned;

        // Pertahankan hanya tag aman yang didukung rapi oleh toolbar Summernote
        $cleaned = strip_tags($cleaned, '<p><br><ul><ol><li><strong><b><em><i>');

        // Jika model mengembalikan plain text tanpa tag HTML, bungkus per paragraf
        if ($cleaned !== '' && !preg_match('/<(p|ul|ol|li|br)\b/i', $cleaned)) {
            $paragraphs = preg_split('/\R{2,}/', $cleaned) ?: [$cleaned];
            $cleaned = implode('', array_map(
                fn (string $p): string => '<p>' . nl2br(e(trim($p))) . '</p>',
                array_filter($paragraphs, fn (string $p): bool => trim($p) !== '')
            ));
        }

        return $cleaned;
    }

    private function buildNarrativeSystemInstruction(): string
    {
        return <<<SYSTEM
Anda adalah asisten penulisan profesional untuk Yayasan WeBe (organisasi konservasi lingkungan, edukasi, dan pemberdayaan masyarakat di Indonesia).
Tugas Anda selalu mengisi SATU kolom input spesifik di editor Summernote secara ringkas, faktual, dan langsung siap pakai dalam 100% Bahasa Indonesia formal (EYD).
DILARANG membuat dokumen lengkap, heading/sub-judul (seperti "I. Latar Belakang"), kalimat pengantar, atau mengarang angka/fakta di luar konteks pengguna.

Contoh ideal (Kolom Target: Tujuan Kegiatan):
<ul><li>Meningkatkan kesadaran siswa mengenai pemilahan sampah organik dan anorganik.</li><li>Membentuk kebiasaan pengelolaan sampah mandiri di lingkungan sekolah.</li></ul>
SYSTEM;
    }

    private function buildReviewSystemInstruction(): string
    {
        return <<<SYSTEM
Anda adalah asisten verifikator substansi untuk Admin Yayasan WeBe.
Fokus analisis HANYA pada kualitas substansi pelaporan nyata: kedalaman detail, keutuhan alur narasi, keterukuran hasil/output, kewajaran skala/durasi kegiatan, dan keselarasan antar bagian.
JANGAN memeriksa atau menegur kelengkapan kolom kosong maupun kelengkapan unggahan dokumen/foto wajib (karena hal tersebut sudah divalidasi sistem sebelum pengajuan dikirim).
Periksa dua hal penting pada setiap isian narasi:
1) Deteksi uraian yang terlalu singkat/generik atau hanya pernyataan klise tanpa rincian faktual (misalnya hanya menulis "Kegiatan berjalan lancar", "Sudah sesuai", atau kurang menjelaskan siapa/apa/bagaimana).
2) Deteksi narasi yang tidak utuh dibanding skala, durasi, maupun hasil kegiatan (misalnya Rangkaian Kegiatan hanya memuat 1 poin pembukaan/persiapan seperti registrasi tanpa sesi inti maupun penutupan, atau tidak menggambarkan proses yang menghasilkan output yang dilaporkan).
Jika ditemukan salah satu di atas, tandai aspek terkait sebagai "perlu_perhatian" atau "kurang_jelas", sebutkan nama kolomnya, dan tuliskan saran perbaikan konkret di "saran_poin_revisi".
Selalu kembalikan HANYA objek JSON valid berbahasa Indonesia formal (EYD).
SYSTEM;
    }

    private function buildRevisionSystemInstruction(): string
    {
        return <<<SYSTEM
Anda membantu Admin Yayasan WeBe menyusun catatan revisi yang ringkas, sopan, dan langsung ke inti perbaikan dalam teks biasa (plain text, tanpa HTML/markdown).
Format baku wajib:
1) Satu kalimat pembuka singkat dan sopan tanpa basa-basi panjang.
2) Daftar poin perbaikan bernomor (1., 2., ...) yang spesifik, faktual, dan hanya menyinggung kolom/lampiran yang memang ada pada jenis form tersebut.
3) Satu kalimat penutup singkat (tanpa tanda tangan/salam panjang).

Contoh ideal:
Mohon lakukan beberapa perbaikan berikut sebelum laporan diajukan kembali:

1. Lengkapi bagian Deskripsi Kegiatan dengan gambaran singkat lokasi dan pelaksanaan di lapangan.
2. Perjelas langkah penanganan pada kolom Solusi agar sesuai dengan kendala yang disebutkan.

Silakan perbarui data di atas dan ajukan kembali untuk diverifikasi.
SYSTEM;
    }

    private function buildReviewPrompt(string $type, array $data, array $placeholderFindings = []): string
    {
        $isLangsung = $type === 'laporan' && !empty($data['is_langsung']);
        $docLabel = match (true) {
            $type === 'rencana' => 'Pengajuan Rencana Kegiatan',
            $isLangsung => 'Pengajuan Laporan Kegiatan Langsung (Tanpa Rencana Awal)',
            default => 'Pengajuan Laporan Realisasi dari Rencana Disetujui',
        };
        $dataBlock = $this->buildSubmissionSummaryLines($type, $data);

        if ($type === 'rencana') {
            $checkCriteria = <<<CRITERIA
CATATAN ATURAN: Kelengkapan kolom wajib dan dokumen/anggaran wajib sudah diperiksa sistem sebelum pengajuan — JANGAN menganalisis atau meminta upload dokumen. Fokus hanya pada kualitas substansi isi:
Lakukan 3 pengecekan substansi pada aspek berikut:
1. "Kesesuaian Deskripsi & Tujuan": Apakah deskripsi dan tujuan diuraikan secara spesifik, konkret (apa yang dilakukan, sasaran, dan manfaatnya), serta saling selaras?
2. "Kewajaran Jadwal, Lokasi & Estimasi Peserta": Apakah jadwal, lokasi, dan estimasi peserta realistis terhadap skala kegiatan yang dijelaskan?
3. "Kejelasan Rincian Kebutuhan": Apakah uraian rincian kebutuhan cukup rinci dan selaras dengan aktivitas kegiatan (catatan: "Tertera pada file" atau "In-kind" adalah isian yang sah)?
CRITERIA;
        } elseif ($isLangsung) {
            $checkCriteria = <<<CRITERIA
CATATAN ATURAN LAPORAN LANGSUNG: Kelengkapan kolom dan foto/dokumen wajib sudah diperiksa sistem sebelum pengajuan — JANGAN menganalisis atau meminta lampiran/dokumen, dan JANGAN menuntut kolom Rencana Awal, Output Nyata, Dampak Awal, Kendala, atau Solusi karena tidak tersedia di form Laporan Langsung.
Lakukan 2 pengecekan substansi pada aspek berikut:
1. "Kedalaman Deskripsi, Rangkaian & Hasil": Apakah deskripsi pelaksanaan, urutan rangkaian kegiatan (harus utuh dari awal, kegiatan inti, hingga penutup — bukan hanya 1 poin persiapan), profil peserta (jika diisi), dan hasil yang dicapai diuraikan secara rinci, konkret, dan saling selaras?
2. "Kualitas Catatan Evaluasi & Rekomendasi": Apakah catatan evaluasi memberikan penilaian pelaksanaan yang objektif beserta saran tindak lanjut yang konkret (bukan sekadar pernyataan umum yang terlalu singkat)?
CRITERIA;
        } else {
            $checkCriteria = <<<CRITERIA
CATATAN ATURAN LAPORAN REALISASI: Kelengkapan kolom wajib dan foto/dokumen wajib sudah diperiksa sistem sebelum pengajuan — JANGAN menganalisis atau meminta unggahan dokumen/foto/daftar hadir. Fokus hanya pada kualitas dan keselarasan substansi:
Lakukan 4 pengecekan substansi pada aspek berikut:
1. "Kesesuaian Realisasi vs Rencana": Apakah waktu realisasi, jumlah peserta, dan hasil yang dicapai konkret serta menjawab tujuan rencana awal?
2. "Keutuhan Rangkaian Kegiatan & Profil Peserta": Apakah Rangkaian Kegiatan menguraikan alur acara secara utuh dari persiapan/awal, kegiatan inti sesuai durasi dan hasil yang dicapai, hingga penutupan (BUKAN hanya 1 poin pembukaan saja), serta apakah Profil Peserta menjelaskan latar belakang peserta secara jelas dan informatif?
3. "Keselarasan Kendala & Solusi": Apakah kendala dijelaskan secara objektif dan solusi yang dilakukan konkret serta benar-benar menjawab kendala tersebut?
4. "Kedalaman Output, Dampak & Evaluasi": Apakah output nyata terukur dan spesifik, dampak awal realistis sesuai hasil, serta catatan evaluasi/rekomendasi memberi pembelajaran atau tindak lanjut konkret (bukan pernyataan klise yang terlalu singkat)?
CRITERIA;
        }

        $precheckBlock = '';
        if (!empty($placeholderFindings)) {
            $warnings = implode("\n", array_map(fn (array $f): string => '- ' . $f['message'], $placeholderFindings));
            $precheckBlock = "\nPeringatan Pra-Pemeriksaan Sistem (WAJIB ditindaklanjuti dalam hasil analisis & saran_poin_revisi):\n{$warnings}\n";
        }

        return <<<PROMPT
Analisis {$docLabel} berikut secara objektif untuk membantu Admin mengambil keputusan verifikasi.

Data Pengajuan:
{$dataBlock}
{$precheckBlock}
{$checkCriteria}

ATURAN WAJIB OUTPUT:
1. Kembalikan HANYA objek JSON valid (tanpa markdown fence, tanpa teks pengantar di luar JSON) dengan struktur persis berikut:
{
  "ringkasan": ["3 sampai 4 poin ringkasan objektif isi pengajuan dalam 1 kalimat singkat per poin"],
  "pengecekan_silang": [
    {"aspek": "Nama Aspek", "status": "sesuai|perlu_perhatian|kurang_jelas", "catatan": "1-2 kalimat temuan faktual berdasarkan data pengajuan"}
  ],
  "kesimpulan": "1 kalimat ringkas penilaian awal kelayakan pengajuan untuk dipertimbangkan Admin.",
  "saran_poin_revisi": ["0 sampai 4 poin perbaikan spesifik jika ada aspek yang perlu_perhatian atau kurang_jelas; kosong [] jika semua sudah sesuai"]
}
2. Nilai "status" hanya boleh: "sesuai", "perlu_perhatian", atau "kurang_jelas".
3. Gunakan 100% Bahasa Indonesia formal (EYD). Jangan mengarang fakta dan jangan menegur kolom yang tidak ada di form jenis pengajuan ini.
PROMPT;
    }

    private function buildRevisionDraftPrompt(string $type, array $data, string $adminNotes, array $aiFindings): string
    {
        $isLangsung = $type === 'laporan' && !empty($data['is_langsung']);
        $docLabel = match (true) {
            $type === 'rencana' => 'Rencana Kegiatan',
            $isLangsung => 'Laporan Kegiatan Langsung',
            default => 'Laporan Kegiatan',
        };
        $dataBlock = $this->buildSubmissionSummaryLines($type, $data);

        $notesBlock = trim($adminNotes) !== ''
            ? $this->toPlainSnippet($adminNotes, 1000)
            : '(Admin belum menuliskan catatan manual)';

        $findingsLines = array_values(array_filter(array_map(
            fn ($item): string => trim((string) $item),
            $aiFindings
        )));
        $findingsBlock = !empty($findingsLines)
            ? '- ' . implode("\n- ", array_slice($findingsLines, 0, 5))
            : '(Tidak ada daftar temuan terpisah — identifikasi poin perbaikan paling relevan langsung dari data pengajuan)';

        $formScopeRule = $isLangsung
            ? 'PENTING: Ini adalah Laporan Langsung — DILARANG meminta Daftar Hadir, Output Nyata, Dampak Awal, Kendala, Solusi, maupun unggahan dokumen/foto (kelengkapan wajib sudah diperiksa sistem).'
            : 'Fokus HANYA pada perbaikan kualitas substansi/narasi (JANGAN meminta kelengkapan kolom kosong atau unggahan dokumen/foto wajib karena sudah diperiksa sistem).';

        return <<<PROMPT
Susun draf catatan revisi ringkas dan siap kirim untuk {$docLabel} berikut.

Data Pengajuan:
{$dataBlock}

Catatan / Poin Kasar dari Admin:
{$notesBlock}

Temuan Hasil Pemeriksaan:
{$findingsBlock}

ATURAN WAJIB OUTPUT:
1. Tulis dalam teks biasa (plain text) Bahasa Indonesia formal yang sopan dan langsung ke inti (maksimal ~120 kata, tanpa salam pembuka/penutup bertele-tele).
2. Jika Admin sudah menulis catatan/poin kasar, prioritaskan dan rapikan poin Admin tersebut agar jelas dan actionable.
3. Jika Admin belum menulis poin khusus, susun 2–3 poin bernomor (1., 2., ...) paling relevan berdasarkan kekosongan/ketidakkonsistenan nyata pada data pengajuan.
4. {$formScopeRule}
5. DILARANG menggunakan HTML tags (<p>, <br>, <b>, dll) atau simbol markdown (**bold**, ###, ```).
PROMPT;
    }

    private function buildSubmissionSummaryLines(string $type, array $data): string
    {
        if ($type === 'rencana') {
            $fields = [
                'nama_kegiatan' => 'Nama Kegiatan',
                'jenis_kegiatan' => 'Jenis Kegiatan',
                'lokasi' => 'Lokasi',
                'waktu' => 'Jadwal Rencana',
                'estimasi_peserta' => 'Estimasi Peserta',
                'deskripsi' => 'Deskripsi Kegiatan',
                'tujuan' => 'Tujuan Kegiatan',
                'rincian_kebutuhan' => 'Rincian Kebutuhan',
            ];
        } elseif (!empty($data['is_langsung'])) {
            $fields = [
                'tipe_laporan' => 'Jenis Laporan',
                'nama_kegiatan' => 'Nama Kegiatan',
                'lokasi' => 'Lokasi',
                'waktu_realisasi' => 'Waktu Realisasi',
                'peserta_realisasi' => 'Realisasi Peserta (opsional)',
                'deskripsi' => 'Deskripsi Kegiatan',
                'rangkaian_kegiatan' => 'Rangkaian Kegiatan',
                'profil_peserta' => 'Profil Peserta (opsional)',
                'hasil_dicapai' => 'Hasil yang Dicapai',
                'evaluasi_rekomendasi' => 'Catatan Evaluasi & Rekomendasi',
            ];
        } else {
            $fields = [
                'tipe_laporan' => 'Jenis Laporan',
                'nama_kegiatan' => 'Nama Kegiatan',
                'lokasi' => 'Lokasi',
                'waktu_realisasi' => 'Waktu Realisasi',
                'peserta_realisasi' => 'Realisasi Peserta',
                'rencana_waktu' => 'Waktu Rencana Awal',
                'rencana_peserta' => 'Target Peserta Rencana',
                'rencana_tujuan' => 'Tujuan Rencana Awal',
                'deskripsi' => 'Deskripsi Kegiatan',
                'rangkaian_kegiatan' => 'Rangkaian Kegiatan',
                'profil_peserta' => 'Profil Peserta',
                'hasil_dicapai' => 'Hasil yang Dicapai',
                'output_nyata' => 'Output Nyata',
                'dampak_awal' => 'Dampak Awal',
                'kendala' => 'Kendala yang Dihadapi',
                'solusi' => 'Solusi yang Dilakukan',
                'evaluasi_rekomendasi' => 'Catatan Evaluasi & Rekomendasi',
            ];
        }

        $lines = [];
        foreach ($fields as $key => $label) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $snippet = $this->toPlainSnippet((string) ($data[$key] ?? ''), 900);
            $lines[] = '- ' . $label . ': ' . ($snippet !== '' ? $snippet : '(kosong)');
        }

        return implode("\n", $lines);
    }

    private function parseReviewJson(string $rawText): array
    {
        $cleaned = trim($rawText);
        $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;
        $decoded = json_decode(trim($cleaned), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Format hasil analisis AI tidak valid. Silakan coba analisis ulang.', 502);
        }

        $ringkasan = array_values(array_filter(array_map(
            fn ($item): string => trim(strip_tags((string) $item)),
            is_array($decoded['ringkasan'] ?? null) ? $decoded['ringkasan'] : []
        )));

        $pengecekan = [];
        if (is_array($decoded['pengecekan_silang'] ?? null)) {
            foreach ($decoded['pengecekan_silang'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $status = (string) ($item['status'] ?? 'perlu_perhatian');
                if (!in_array($status, ['sesuai', 'perlu_perhatian', 'kurang_jelas'], true)) {
                    $status = 'perlu_perhatian';
                }
                $aspek = trim(strip_tags((string) ($item['aspek'] ?? 'Aspek Verifikasi')));
                $catatan = trim(strip_tags((string) ($item['catatan'] ?? '')));
                if ($catatan !== '') {
                    $pengecekan[] = [
                        'aspek' => $aspek !== '' ? $aspek : 'Aspek Verifikasi',
                        'status' => $status,
                        'catatan' => $catatan,
                    ];
                }
            }
        }

        $kesimpulan = trim(strip_tags((string) ($decoded['kesimpulan'] ?? '')));
        $saranRevisi = array_values(array_filter(array_map(
            fn ($item): string => trim(strip_tags((string) $item)),
            is_array($decoded['saran_poin_revisi'] ?? null) ? $decoded['saran_poin_revisi'] : []
        )));

        if (empty($ringkasan) && empty($pengecekan)) {
            throw new RuntimeException('AI tidak mengembalikan ringkasan atau hasil pemeriksaan yang lengkap.', 502);
        }

        return [
            'ringkasan' => array_slice($ringkasan, 0, 5),
            'pengecekan_silang' => array_slice($pengecekan, 0, 5),
            'kesimpulan' => $kesimpulan,
            'saran_poin_revisi' => array_slice($saranRevisi, 0, 5),
        ];
    }

    private function sanitizePlainText(string $rawText): string
    {
        $cleaned = trim($rawText);
        $cleaned = preg_replace('/^```(?:\w+)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/<br\s*\/?>/i', "\n", $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/<\/(?:p|div|li)>/i', "\n", $cleaned) ?? $cleaned;
        $cleaned = html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = str_replace(['**', '__'], '', $cleaned);
        $cleaned = preg_replace("/\n{3,}/", "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    /**
     * Deteksi deterministik isian narasi yang kurang detail/generik, tidak utuh, maupun terlalu minim.
     *
     * @return array<int, array{field: string, label: string, value: string, status: string, message: string}>
     */
    private function detectNarrativeQualityFindings(string $type, array $data): array
    {
        if ($type === 'rencana') {
            $targets = [
                'nama_kegiatan' => ['label' => 'Nama Kegiatan', 'required' => true],
                'deskripsi' => ['label' => 'Deskripsi Kegiatan', 'required' => true],
                'tujuan' => ['label' => 'Tujuan Kegiatan', 'required' => true],
                'rincian_kebutuhan' => ['label' => 'Rincian Kebutuhan', 'required' => true],
            ];
        } elseif (!empty($data['is_langsung'])) {
            $targets = [
                'nama_kegiatan' => ['label' => 'Nama Kegiatan', 'required' => true],
                'deskripsi' => ['label' => 'Deskripsi Kegiatan', 'required' => true],
                'rangkaian_kegiatan' => ['label' => 'Rangkaian Kegiatan', 'required' => true],
                'profil_peserta' => ['label' => 'Profil Peserta', 'required' => false],
                'hasil_dicapai' => ['label' => 'Hasil yang Dicapai', 'required' => true],
                'evaluasi_rekomendasi' => ['label' => 'Catatan Evaluasi & Rekomendasi', 'required' => true],
            ];
        } else {
            $targets = [
                'rangkaian_kegiatan' => ['label' => 'Rangkaian Kegiatan', 'required' => true],
                'profil_peserta' => ['label' => 'Profil Peserta', 'required' => true],
                'hasil_dicapai' => ['label' => 'Hasil yang Dicapai', 'required' => true],
                'output_nyata' => ['label' => 'Output Nyata', 'required' => true],
                'dampak_awal' => ['label' => 'Dampak Awal', 'required' => true],
                'kendala' => ['label' => 'Kendala yang Dihadapi', 'required' => true],
                'solusi' => ['label' => 'Solusi yang Dilakukan', 'required' => true],
                'evaluasi_rekomendasi' => ['label' => 'Catatan Evaluasi & Rekomendasi', 'required' => true],
            ];
        }

        $findings = [];
        foreach ($targets as $key => $meta) {
            if (!array_key_exists($key, $data)) {
                continue;
            }

            $rawHtml = (string) ($data[$key] ?? '');
            $plain = $this->toPlainSnippet($rawHtml, 300);
            if ($plain === '') {
                continue;
            }

            $normalized = mb_strtolower(trim($plain, " \t\n\r\0\x0B.,:;!?\"'()[]"));
            if ($key === 'kendala' && preg_match('/^(tidak|belum|nihil)(\s+(ada|terdapat))?(\s+(kendala|hambatan))?(\s+yang\s+berarti)?$/iu', $normalized)) {
                continue;
            }
            if ($key === 'rincian_kebutuhan' && preg_match('/^(in[\s-]?kind|tertera\s+(di|pada)\s+file|sudah\s+terlampir)$/iu', $normalized)) {
                continue;
            }

            $isDummyWord = (bool) preg_match('/^(tes+|test(ing)?|coba|uji\s*coba|asdf+|qwer+|zxcv+|xxx+|placeholder|lorem\s+ipsum|isi\s+disini|-+|\.+|n\/a)$/iu', $normalized);
            $wordCount = count(preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: []);

            if ($isDummyWord) {
                $findings[] = [
                    'field' => $key,
                    'label' => $meta['label'],
                    'value' => $plain,
                    'status' => 'kurang_jelas',
                    'message' => "Kolom {$meta['label']} belum berisi uraian sebenarnya (\"{$plain}\") dan perlu dilengkapi dengan penjelasan faktual.",
                ];
                continue;
            }

            // Cek khusus Rangkaian Kegiatan: alur acara wajib memuat urutan utuh (bukan hanya 1 poin awal)
            if ($key === 'rangkaian_kegiatan') {
                $liCount = preg_match_all('/<li\b/i', $rawHtml);
                $numberedStepsCount = preg_match_all('/(?:^|\s|<p>|<br\s*\/?>)\s*(?:\d+[\.\)]|[-•])\s+/iu', strip_tags($rawHtml, '<p><br>'));
                $hasOnlySingleListItem = $liCount === 1 || ($liCount === 0 && $numberedStepsCount === 1);
                $hasSequenceProgression = (bool) preg_match('/\b(dilanjutkan|kemudian|selanjutnya|sesi\s+(?:inti|kedua|penutup)|penutupan|diakhiri|ditutup)\b/iu', $normalized);

                if ($hasOnlySingleListItem && !$hasSequenceProgression) {
                    $findings[] = [
                        'field' => $key,
                        'label' => $meta['label'],
                        'value' => $plain,
                        'status' => 'kurang_jelas',
                        'message' => "Kolom {$meta['label']} belum lengkap (baru memuat 1 poin tahapan dan belum menguraikan sesi inti kegiatan hingga penutupan).",
                    ];
                    continue;
                }
            }

            // Cek narasi terlalu umum/klise atau terlalu minim detail di kolom inti nyata
            if ($key !== 'nama_kegiatan') {
                $isGenericCliche = (bool) preg_match('/^(kegiatan\s+)?(berjalan|terlaksana|dilaksanakan|berlangsung|selesai)(\s+dengan)?\s+(baik|lancar|sukses|aman|tertib)$/iu', $normalized)
                    || (bool) preg_match('/^(tidak\s+ada\s+catatan|sudah\s+(baik|bagus|sesuai|selesai)|cukup\s+(baik|bagus))$/iu', $normalized);
                $isTooBrief = ($meta['required'] || $key === 'profil_peserta') && ($wordCount < 5 || mb_strlen($normalized) < 25);

                if ($isGenericCliche) {
                    $findings[] = [
                        'field' => $key,
                        'label' => $meta['label'],
                        'value' => $plain,
                        'status' => 'perlu_perhatian',
                        'message' => "Isian kolom {$meta['label']} masih terlalu umum (\"{$plain}\") dan sebaiknya diperjelas dengan rincian hasil atau tindak lanjut yang konkret.",
                    ];
                } elseif ($isTooBrief) {
                    $findings[] = [
                        'field' => $key,
                        'label' => $meta['label'],
                        'value' => $plain,
                        'status' => 'perlu_perhatian',
                        'message' => "Isian kolom {$meta['label']} masih terlalu singkat (\"{$plain}\") sehingga perlu diperjelas dengan informasi yang lebih rinci.",
                    ];
                }
            }
        }

        return $findings;
    }

    /**
     * Pengaman ganda agar temuan kualitas substansi selalu tercermin konsisten di output analisis AI.
     */
    private function applyDeterministicReviewGuard(array $analysis, array $findings): array
    {
        if (empty($findings)) {
            return $analysis;
        }

        $checks = $analysis['pengecekan_silang'] ?? [];
        $saran = $analysis['saran_poin_revisi'] ?? [];

        $missingFlaggedMessages = [];
        $hasKurangJelas = false;
        foreach ($findings as $finding) {
            if (($finding['status'] ?? '') === 'kurang_jelas') {
                $hasKurangJelas = true;
            }
            $labelLower = mb_strtolower($finding['label']);
            $flaggedInChecks = false;
            $matchedCheckIndex = null;

            foreach ($checks as $idx => $check) {
                $text = mb_strtolower(($check['aspek'] ?? '') . ' ' . ($check['catatan'] ?? ''));
                if (!str_contains($text, $labelLower)) {
                    continue;
                }

                $matchedCheckIndex = $idx;
                if (in_array($check['status'] ?? '', ['perlu_perhatian', 'kurang_jelas'], true)) {
                    $flaggedInChecks = true;
                    break;
                }
            }

            if (!$flaggedInChecks) {
                if ($matchedCheckIndex !== null) {
                    // Selaraskan status & catatan check yang sudah ada agar tidak bertentangan
                    $checks[$matchedCheckIndex]['status'] = $finding['status'];
                    $checks[$matchedCheckIndex]['catatan'] = $finding['message'];
                } else {
                    $missingFlaggedMessages[] = $finding['label'];
                }
            }

            $alreadyInSaran = false;
            foreach ($saran as $item) {
                if (str_contains(mb_strtolower($item), $labelLower)) {
                    $alreadyInSaran = true;
                    break;
                }
            }
            if (!$alreadyInSaran) {
                $saran[] = $finding['message'];
            }
        }

        if (!empty($missingFlaggedMessages)) {
            $checks[] = [
                'aspek' => 'Kelayakan Substansi Narasi',
                'status' => $hasKurangJelas ? 'kurang_jelas' : 'perlu_perhatian',
                'catatan' => 'Perlu pendalaman atau pelengkapan substansi pada kolom: ' . implode(', ', $missingFlaggedMessages) . '.',
            ];
        }

        $allLabels = implode(', ', array_unique(array_map(fn (array $f): string => $f['label'], $findings)));
        $analysis['kesimpulan'] = $hasKurangJelas
            ? "Pengajuan memerlukan revisi karena terdapat bagian yang belum lengkap atau belum memadai pada kolom: {$allLabels}."
            : "Pengajuan perlu perhatian Admin terkait rincian substansi yang masih singkat/umum pada kolom: {$allLabels}.";
        $analysis['pengecekan_silang'] = array_slice($checks, 0, 6);
        $analysis['saran_poin_revisi'] = array_slice($saran, 0, 5);

        return $analysis;
    }
}
