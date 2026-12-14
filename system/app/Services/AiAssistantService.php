<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiAssistantService
{
    /**
     * Daftar kolom narasi yang didukung beserta panduan instruksi khususnya.
     */
    private const FIELD_GUIDES = [
        'deskripsi' => 'Deskripsi kegiatan: jelaskan latar belakang, gambaran umum, dan konteks pelaksanaan kegiatan secara ringkas, jelas, dan informatif.',
        'tujuan' => 'Tujuan kegiatan: rumuskan tujuan utama yang ingin dicapai secara terarah (boleh menggunakan poin-poin bila lebih dari satu).',
        'rincian_kebutuhan' => 'Rincian kebutuhan kegiatan: kelompokkan kebutuhan logistik, alat, konsumsi, atau dukungan operasional secara rapi dan terstruktur.',
        'rangkaian_kegiatan' => 'Rangkaian kegiatan / alur acara: uraikan urutan pelaksanaan kegiatan dari awal pembukaan hingga penutupan secara runtut.',
        'profil_peserta' => 'Profil peserta: jelaskan kelompok sasaran, latar belakang peserta, peran, atau wilayah asal peserta secara ringkas.',
        'hasil_dicapai' => 'Hasil yang dicapai: jelaskan capaian utama yang berhasil diwujudkan dari pelaksanaan kegiatan.',
        'output_nyata' => 'Output nyata: sebutkan keluaran fisik/konkret atau dokumen/produk terukur yang dihasilkan.',
        'dampak_awal' => 'Dampak awal: uraikan manfaat atau perubahan awal yang mulai terlihat di masyarakat/lingkungan setelah kegiatan.',
        'kendala' => 'Kendala yang dihadapi: jelaskan hambatan atau tantangan nyata di lapangan secara objektif dan profesional.',
        'solusi' => 'Solusi yang dilakukan: uraikan langkah konkret yang ditempuh tim untuk mengatasi kendala di lapangan.',
        'evaluasi_rekomendasi' => 'Catatan evaluasi & rekomendasi: berikan evaluasi keseluruhan serta saran perbaikan yang aplikatif untuk kegiatan mendatang.',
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
                        'temperature' => $mode === 'refine' ? 0.35 : 0.6,
                        'maxOutputTokens' => 1024,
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
        return array_keys(self::FIELD_GUIDES);
    }

    private function buildPrompt(string $field, string $mode, string $content, array $context): string
    {
        $fieldGuide = self::FIELD_GUIDES[$field] ?? "Kolom {$field}: susun narasi yang jelas dan profesional.";
        $plainContent = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $formLabel = match ($context['form_type'] ?? '') {
            'rencana' => 'Rencana Kegiatan',
            'laporan_langsung' => 'Laporan Kegiatan Langsung (Tanpa Rencana Awal)',
            default => 'Laporan Kegiatan',
        };

        $contextLines = [];
        if (!empty($context['nama_kegiatan'])) {
            $contextLines[] = '- Nama Kegiatan: ' . trim((string) $context['nama_kegiatan']);
        }
        if (!empty($context['jenis_kegiatan'])) {
            $contextLines[] = '- Bidang / Jenis Kegiatan: ' . trim((string) $context['jenis_kegiatan']);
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
            $tujuanPlain = trim(html_entity_decode(strip_tags((string) $context['tujuan_rencana']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($tujuanPlain !== '') {
                $contextLines[] = '- Tujuan pada Rencana Awal: ' . mb_substr($tujuanPlain, 0, 500);
            }
        }

        $contextBlock = !empty($contextLines)
            ? implode("\n", $contextLines)
            : '- (Belum ada detail konteks tambahan yang diisi di form)';

        $taskInstruction = $mode === 'refine'
            ? "Tugas: Rapikan tata bahasa, ejaan (EYD), struktur kalimat, dan alur penyampaian dari teks pengguna di bawah ini agar menjadi Bahasa Indonesia formal yang profesional tanpa mengubah makna atau fakta aslinya."
            : ($plainContent !== ''
                ? "Tugas: Kembangkan catatan/poin singkat pengguna di bawah ini beserta konteks kegiatan menjadi draf narasi {$formLabel} yang rapi, lengkap, dan siap disunting."
                : "Tugas: Buatkan kerangka draf awal narasi {$formLabel} berdasarkan konteks kegiatan di bawah ini sebagai panduan pengisian pengguna (gunakan placeholder singkat dalam kurung siku [seperti ini] bila ada detail spesifik lapangan yang perlu dilengkapi pengguna).");

        $userInputBlock = $plainContent !== ''
            ? $plainContent
            : '(Kosong — buat draf awal berdasarkan konteks kegiatan)';

        return <<<PROMPT
Anda adalah asisten penulisan dokumen resmi untuk Yayasan WeBe (organisasi konservasi lingkungan, edukasi, dan pemberdayaan masyarakat di Indonesia).

Jenis Dokumen: {$formLabel}
Panduan Kolom: {$fieldGuide}
{$taskInstruction}

Konteks Kegiatan dari Form:
{$contextBlock}

Teks / Catatan Pengguna Saat Ini:
{$userInputBlock}

Aturan Penting Output:
1. Tulis dalam Bahasa Indonesia formal, jelas, objektif, dan profesional.
2. JANGAN mengarang angka, jumlah dana, tanggal, atau fakta spesifik yang tidak ada pada konteks/catatan pengguna.
3. Kembalikan HANYA fragmen HTML bersih untuk editor Summernote menggunakan tag sederhana: <p>, <ul>, <ol>, <li>, <strong>, <br>.
4. JANGAN sertakan pembungkus markdown seperti ```html atau ```, dan JANGAN sertakan kalimat pembuka/penutup seperti "Berikut hasilnya:".
PROMPT;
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
