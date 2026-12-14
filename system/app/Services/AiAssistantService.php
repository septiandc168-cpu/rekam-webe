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
        $apiKey = trim((string) config('services.gemini.api_key'), " \t\n\r\0\x0B\"'");
        if ($apiKey === '') {
            throw new RuntimeException('Layanan AI belum dikonfigurasi. Silakan tambahkan GEMINI_API_KEY pada file .env sistem.', 503);
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(5, (int) config('services.gemini.timeout', 25));

        $prompt = $this->buildPrompt($field, $mode, $content, $context);
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => $mode === 'refine' ? 0.25 : 0.4,
                        'maxOutputTokens' => 512,
                    ],
                ]);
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
        $cleanedHtml = $this->sanitizeOutputHtml($rawText);

        if (trim(strip_tags($cleanedHtml)) === '') {
            throw new RuntimeException('AI tidak menghasilkan teks yang dapat digunakan. Silakan coba lagi.', 502);
        }

        return $cleanedHtml;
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
}
