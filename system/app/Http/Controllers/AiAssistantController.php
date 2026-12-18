<?php

namespace App\Http\Controllers;

use App\Models\LaporanKegiatan;
use App\Models\RencanaKegiatan;
use App\Services\AiAssistantService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use RuntimeException;

class AiAssistantController extends Controller
{
    public function __construct(private readonly AiAssistantService $aiService)
    {
    }

    /**
     * Bantu menyusun atau merapikan narasi editor Summernote via Gemini AI.
     */
    public function assistNarrative(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
        }

        $rateKey = 'ai-assist:' . $user->id;
        if ($limitResponse = $this->checkRateLimit($rateKey)) {
            return $limitResponse;
        }

        $validated = $request->validate([
            'field' => ['required', 'string', Rule::in(AiAssistantService::allowedFields())],
            'mode' => ['required', 'string', Rule::in(['refine', 'generate'])],
            'content' => ['nullable', 'string', 'max:15000'],
            'rencana_kegiatan_id' => ['nullable', 'string', 'max:100'],
            'context' => ['nullable', 'array'],
            'context.form_type' => ['nullable', 'string', Rule::in(['rencana', 'laporan', 'laporan_langsung'])],
            'context.nama_kegiatan' => ['nullable', 'string', 'max:255'],
            'context.jenis_kegiatan' => ['nullable', 'string', 'max:150'],
            'context.lokasi' => ['nullable', 'string', 'max:255'],
            'context.tanggal_mulai' => ['nullable', 'string', 'max:50'],
            'context.tanggal_selesai' => ['nullable', 'string', 'max:50'],
            'context.peserta' => ['nullable', 'string', 'max:50'],
            'context.kelompok' => ['nullable', 'string', 'max:255'],
            'context.deskripsi_rencana' => ['nullable', 'string', 'max:1500'],
            'context.deskripsi_terisi' => ['nullable', 'string', 'max:1500'],
            'context.tujuan_terisi' => ['nullable', 'string', 'max:1500'],
            'context.rangkaian_terisi' => ['nullable', 'string', 'max:1500'],
            'context.hasil_terisi' => ['nullable', 'string', 'max:1500'],
            'context.output_terisi' => ['nullable', 'string', 'max:1500'],
            'context.dampak_terisi' => ['nullable', 'string', 'max:1500'],
            'context.kendala_terisi' => ['nullable', 'string', 'max:1500'],
        ]);

        $content = (string) ($validated['content'] ?? '');
        $plainContent = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $context = $validated['context'] ?? [];

        // Jika form laporan terhubung ke rencana kegiatan, lengkapi konteks dari rencana awal
        if (!empty($validated['rencana_kegiatan_id'])) {
            $rencana = RencanaKegiatan::where('uuid', $validated['rencana_kegiatan_id'])->first();
            if ($rencana && $user->can('view', $rencana)) {
                $context['nama_kegiatan'] = $context['nama_kegiatan'] ?? $rencana->nama_kegiatan;
                $context['jenis_kegiatan'] = $context['jenis_kegiatan'] ?? $rencana->getJenisKegiatanLabel();
                $context['lokasi'] = $context['lokasi'] ?? $rencana->desa;
                $context['kelompok'] = $context['kelompok'] ?? $rencana->kelompok;
                $context['deskripsi_rencana'] = $rencana->deskripsi;
                $context['tujuan_rencana'] = $rencana->tujuan;
            }
        }

        if ($validated['mode'] === 'refine' && $plainContent === '') {
            return response()->json([
                'message' => 'Tuliskan isi atau poin terlebih dahulu sebelum dirapikan oleh AI.',
            ], 422);
        }

        if ($validated['mode'] === 'generate' && $plainContent === '' && empty(trim((string) ($context['nama_kegiatan'] ?? '')))) {
            return response()->json([
                'message' => 'Isi Nama Kegiatan atau tuliskan poin singkat terlebih dahulu agar AI dapat menyusun draf.',
            ], 422);
        }

        try {
            RateLimiter::hit($rateKey, 3600);

            $html = $this->aiService->assistNarrative(
                $validated['field'],
                $validated['mode'],
                $content,
                $context
            );

            return response()->json([
                'html' => $html,
                'remaining' => RateLimiter::remaining($rateKey, 30),
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    /**
     * Hasilkan ringkasan & pemeriksaan konsistensi pengajuan untuk Admin.
     */
    public function reviewSubmission(Request $request): JsonResponse
    {
        if ($guard = $this->ensureAdmin($request)) {
            return $guard;
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['rencana', 'laporan'])],
            'id' => ['required', 'string', 'max:100'],
            'force' => ['nullable', 'boolean'],
        ]);

        $data = $this->loadSubmissionData($validated['type'], $validated['id']);
        if ($data === null) {
            return response()->json(['message' => 'Data pengajuan tidak ditemukan.'], 404);
        }

        $rateKey = 'ai-assist:' . $request->user()->id;
        $force = (bool) ($validated['force'] ?? false);
        $cacheKey = 'ai-review:v2:' . $validated['type'] . ':' . $validated['id'] . ':' . ($data['cache_version'] ?? '0');

        if (!$force) {
            $cachedAnalysis = Cache::get($cacheKey);
            if (is_array($cachedAnalysis)) {
                return response()->json([
                    'analysis' => $cachedAnalysis,
                    'cached' => true,
                    'remaining' => RateLimiter::remaining($rateKey, 30),
                ]);
            }
        }

        if ($limitResponse = $this->checkRateLimit($rateKey)) {
            return $limitResponse;
        }

        try {
            RateLimiter::hit($rateKey, 3600);
            $analysis = $this->aiService->reviewSubmission($validated['type'], $data);
            Cache::put($cacheKey, $analysis, now()->addHours(24));

            return response()->json([
                'analysis' => $analysis,
                'cached' => false,
                'remaining' => RateLimiter::remaining($rateKey, 30),
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    /**
     * Buat draf catatan revisi formal untuk modal Minta Revisi Admin.
     */
    public function draftRevision(Request $request): JsonResponse
    {
        if ($guard = $this->ensureAdmin($request)) {
            return $guard;
        }

        $rateKey = 'ai-assist:' . $request->user()->id;
        if ($limitResponse = $this->checkRateLimit($rateKey)) {
            return $limitResponse;
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['rencana', 'laporan'])],
            'id' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'findings' => ['nullable', 'array', 'max:10'],
            'findings.*' => ['nullable', 'string', 'max:500'],
        ]);

        $data = $this->loadSubmissionData($validated['type'], $validated['id']);
        if ($data === null) {
            return response()->json(['message' => 'Data pengajuan tidak ditemukan.'], 404);
        }

        try {
            RateLimiter::hit($rateKey, 3600);
            $draft = $this->aiService->draftRevisionNote(
                $validated['type'],
                $data,
                (string) ($validated['notes'] ?? ''),
                $validated['findings'] ?? []
            );

            return response()->json([
                'draft' => $draft,
                'remaining' => RateLimiter::remaining($rateKey, 30),
            ]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e);
        }
    }

    private function ensureAdmin(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
        }

        if ($user->role?->role_name !== 'admin') {
            return response()->json(['message' => 'Akses ditolak. Fitur verifikasi AI hanya tersedia untuk Admin.'], 403);
        }

        return null;
    }

    private function checkRateLimit(string $rateKey): ?JsonResponse
    {
        if (!RateLimiter::tooManyAttempts($rateKey, 30)) {
            return null;
        }

        $seconds = RateLimiter::availableIn($rateKey);
        $minutes = max(1, (int) ceil($seconds / 60));

        return response()->json([
            'message' => "Batas penggunaan asisten AI tercapai. Silakan coba lagi dalam {$minutes} menit.",
        ], 429);
    }

    private function errorResponse(RuntimeException $e): JsonResponse
    {
        $status = in_array($e->getCode(), [429, 502, 503], true) ? $e->getCode() : 500;

        return response()->json(['message' => $e->getMessage()], $status);
    }

    private function loadSubmissionData(string $type, string $uuid): ?array
    {
        if ($type === 'rencana') {
            $rencana = RencanaKegiatan::where('uuid', $uuid)->first();
            if (!$rencana) {
                return null;
            }

            $waktu = $this->formatDateRange($rencana->tanggal_mulai, $rencana->tanggal_selesai);
            $hasAnggaran = !empty($rencana->anggaran_kegiatan) && (is_string($rencana->anggaran_kegiatan) || !empty($rencana->anggaran_kegiatan['path'] ?? null));
            $fotoCount = $this->countAttachments($rencana->foto);
            $dokumenCount = $this->countAttachments($rencana->dokumen);

            return [
                'cache_version' => (string) optional($rencana->updated_at)->timestamp,
                'nama_kegiatan' => $rencana->nama_kegiatan,
                'jenis_kegiatan' => $rencana->getJenisKegiatanLabel(),
                'lokasi' => $rencana->desa ?: ($rencana->lat && $rencana->lng ? "{$rencana->lat}, {$rencana->lng}" : ''),
                'waktu' => $waktu,
                'estimasi_peserta' => $rencana->estimasi_peserta ? "{$rencana->estimasi_peserta} orang" : '',
                'deskripsi' => (string) $rencana->deskripsi,
                'tujuan' => (string) $rencana->tujuan,
                'rincian_kebutuhan' => (string) $rencana->rincian_kebutuhan,
                'lampiran_info' => sprintf(
                    'File anggaran (wajib): %s; Foto rencana: %d file; Dokumen pendukung: %d file.',
                    $hasAnggaran ? 'tersedia' : 'belum ada',
                    $fotoCount,
                    $dokumenCount
                ),
            ];
        }

        $laporan = LaporanKegiatan::with('rencanaKegiatan')->where('uuid', $uuid)->first();
        if (!$laporan) {
            return null;
        }

        $rencana = $laporan->rencanaKegiatan;
        $isLangsung = $laporan->isDarurat();
        $cacheVersion = (string) optional($laporan->updated_at)->timestamp . '-' . (string) optional($rencana?->updated_at)->timestamp;

        if ($isLangsung) {
            return [
                'cache_version' => $cacheVersion,
                'is_langsung' => true,
                'tipe_laporan' => 'Laporan Kegiatan Langsung (Tanpa Rencana Awal)',
                'nama_kegiatan' => $laporan->judul_kegiatan ?? '',
                'lokasi' => $laporan->lokasi_kegiatan ?? '',
                'waktu_realisasi' => $this->formatDateRange($laporan->realisasi_tanggal_mulai, $laporan->realisasi_tanggal_selesai),
                'peserta_realisasi' => $laporan->realisasi_peserta ? "{$laporan->realisasi_peserta} orang" : '',
                'deskripsi' => (string) $laporan->deskripsi,
                'rangkaian_kegiatan' => (string) $laporan->rangkaian_kegiatan,
                'profil_peserta' => (string) $laporan->profil_peserta,
                'hasil_dicapai' => (string) $laporan->hasil_dicapai,
                'evaluasi_rekomendasi' => (string) $laporan->evaluasi_rekomendasi,
                'lampiran_info' => sprintf(
                    'Foto kegiatan (wajib): %d file; Lampiran opsional -> Materi: %d file, Berita acara: %d file.',
                    $this->countAttachments($laporan->foto_kegiatan),
                    $this->countAttachments($laporan->materi),
                    $this->countAttachments($laporan->berita_acara)
                ),
            ];
        }

        return [
            'cache_version' => $cacheVersion,
            'is_langsung' => false,
            'tipe_laporan' => 'Laporan Realisasi dari Rencana Disetujui',
            'nama_kegiatan' => $rencana?->nama_kegiatan ?? '',
            'lokasi' => $rencana?->desa ?? '',
            'waktu_realisasi' => $this->formatDateRange($laporan->realisasi_tanggal_mulai, $laporan->realisasi_tanggal_selesai),
            'peserta_realisasi' => $laporan->realisasi_peserta ? "{$laporan->realisasi_peserta} orang" : '',
            'rencana_waktu' => $rencana ? $this->formatDateRange($rencana->tanggal_mulai, $rencana->tanggal_selesai) : '-',
            'rencana_peserta' => $rencana?->estimasi_peserta ? "{$rencana->estimasi_peserta} orang" : '-',
            'rencana_tujuan' => $rencana?->tujuan ?? '-',
            'deskripsi' => (string) ($rencana?->deskripsi ?? ''),
            'rangkaian_kegiatan' => (string) $laporan->rangkaian_kegiatan,
            'profil_peserta' => (string) $laporan->profil_peserta,
            'hasil_dicapai' => (string) $laporan->hasil_dicapai,
            'output_nyata' => (string) $laporan->output_nyata,
            'dampak_awal' => (string) $laporan->dampak_awal,
            'kendala' => (string) $laporan->kendala,
            'solusi' => (string) $laporan->solusi,
            'evaluasi_rekomendasi' => (string) $laporan->evaluasi_rekomendasi,
            'lampiran_info' => sprintf(
                'Foto kegiatan (wajib): %d file; Daftar hadir (wajib): %d file; Materi (wajib): %d file; Berita acara (wajib): %d file.',
                $this->countAttachments($laporan->foto_kegiatan),
                $this->countAttachments($laporan->daftar_hadir),
                $this->countAttachments($laporan->materi),
                $this->countAttachments($laporan->berita_acara)
            ),
        ];
    }

    private function formatDateRange($start, $end): string
    {
        if (empty($start)) {
            return '';
        }
        $startStr = Carbon::parse($start)->format('d M Y');
        if (!empty($end) && (string) $end !== (string) $start) {
            return $startStr . ' s/d ' . Carbon::parse($end)->format('d M Y');
        }

        return $startStr;
    }

    private function countAttachments($files): int
    {
        if (empty($files)) {
            return 0;
        }
        if (is_string($files)) {
            $files = json_decode($files, true) ?? [];
        }
        if (!is_array($files)) {
            return 0;
        }

        return count(array_filter($files, function ($item): bool {
            if (is_string($item)) {
                return trim($item) !== '';
            }
            if (is_array($item)) {
                return !empty($item['path']) || !empty($item['original_name']);
            }

            return !empty($item);
        }));
    }
}
