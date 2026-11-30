<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LaporanKegiatanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Check if a file field has at least 1 file (newly uploaded or existing in edit mode).
     */
    private function hasFileOrExisting(string $field): bool
    {
        if ($this->hasFile($field) && count(array_filter($this->file($field))) > 0) {
            return true;
        }

        if (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan')) {
            $laporan = $this->route('laporan_kegiatan');
            $existing = $laporan->$field ?? [];
            if (is_string($existing)) {
                $existing = json_decode($existing, true) ?? [];
            }
            if (!is_array($existing)) {
                $existing = [];
            }

            $removed = $this->input('remove_' . $field, []);
            if (!is_array($removed)) {
                $removed = [];
            }

            $remainingCount = count($existing) - count($removed);
            return $remainingCount > 0;
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isDraft = $this->input('action') === 'draft';

        if ($isDraft) {
            $rules = [
                // Informasi Pelaksanaan - all nullable for draft
                'deskripsi' => 'nullable|string',
                'realisasi_tanggal_mulai' => 'nullable|date',
                'realisasi_tanggal_selesai' => 'nullable|date|after_or_equal:realisasi_tanggal_mulai',
                'rangkaian_kegiatan' => 'nullable|string',
                'realisasi_peserta' => 'nullable|integer',
                'profil_peserta' => 'nullable|string',

                // Hasil dan Output - all nullable for draft
                'hasil_dicapai' => 'nullable|string',
                'output_nyata' => 'nullable|string',
                'dampak_awal' => 'nullable|string',

                // Kendala dan Evaluasi
                'kendala' => 'nullable|string',
                'solusi' => 'nullable|string',
                'evaluasi_rekomendasi' => 'nullable|string',

                // Dokumentasi
                'foto_kegiatan' => 'nullable|array',
                'foto_kegiatan.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp,svg,heic,heif|max:51200',
                'daftar_hadir' => 'nullable|array',
                'daftar_hadir.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
                'notulen' => 'nullable|array',
                'notulen.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
                'materi' => 'nullable|array',
                'materi.*' => 'nullable|file|mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
                'berita_acara' => 'nullable|array',
                'berita_acara.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',

                // Remove files (for edit)
                'remove_foto_kegiatan' => 'nullable|array',
                'remove_foto_kegiatan.*' => 'string',
                'remove_daftar_hadir' => 'nullable|array',
                'remove_daftar_hadir.*' => 'string',
                'remove_notulen' => 'nullable|array',
                'remove_notulen.*' => 'string',
                'remove_materi' => 'nullable|array',
                'remove_materi.*' => 'string',
                'remove_berita_acara' => 'nullable|array',
                'remove_berita_acara.*' => 'string',
            ];

            if ($this->isMethod('POST')) {
                if ($this->has('is_laporan_langsung') && $this->is_laporan_langsung == '1') {
                    $rules['rencana_kegiatan_id'] = 'nullable';
                    $rules['judul_kegiatan'] = 'required|string|max:255';
                    $rules['lokasi_kegiatan'] = 'nullable|string|max:255';
                    $rules['lat'] = 'nullable|numeric|between:-90,90';
                    $rules['lng'] = 'nullable|numeric|between:-180,180';
                } else {
                    $rules['rencana_kegiatan_id'] = 'required|exists:rencana_kegiatans,uuid';
                }
            }

            if (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan') && $this->route('laporan_kegiatan')->isDarurat()) {
                $rules['judul_kegiatan'] = 'required|string|max:255';
                $rules['lokasi_kegiatan'] = 'nullable|string|max:255';
                $rules['lat'] = 'nullable|numeric|between:-90,90';
                $rules['lng'] = 'nullable|numeric|between:-180,180';
            }

            return $rules;
        }

        $isLaporanLangsung = ($this->has('is_laporan_langsung') && $this->is_laporan_langsung == '1') ||
            (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan') && $this->route('laporan_kegiatan')->isDarurat());

        $rules = [
            // Informasi Pelaksanaan
            'deskripsi' => $isLaporanLangsung ? 'required|string' : 'nullable|string',
            'realisasi_tanggal_mulai' => 'required|date',
            'realisasi_tanggal_selesai' => 'required|date|after_or_equal:realisasi_tanggal_mulai',
            'rangkaian_kegiatan' => 'required|string',
            'realisasi_peserta' => $isLaporanLangsung ? 'nullable|integer|min:0' : 'required|integer',
            'profil_peserta' => $isLaporanLangsung ? 'nullable|string' : 'required|string',

            // Hasil dan Output
            'hasil_dicapai' => 'required|string',
            'output_nyata' => $isLaporanLangsung ? 'nullable|string' : 'required|string',
            'dampak_awal' => $isLaporanLangsung ? 'nullable|string' : 'required|string',

            // Kendala dan Evaluasi
            'kendala' => $isLaporanLangsung ? 'nullable|string' : 'required|string',
            'solusi' => $isLaporanLangsung ? 'nullable|string' : 'required|string',
            'evaluasi_rekomendasi' => 'required|string',

            // Dokumentasi (Required saat diajukan untuk laporan biasa, opsional untuk laporan langsung)
            'foto_kegiatan' => $this->hasFileOrExisting('foto_kegiatan') ? 'nullable|array' : 'required|array|min:1',
            'foto_kegiatan.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp,svg,heic,heif|max:51200',
            'daftar_hadir' => (!$isLaporanLangsung && !$this->hasFileOrExisting('daftar_hadir')) ? 'required|array|min:1' : 'nullable|array',
            'daftar_hadir.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
            'notulen' => 'nullable|array',
            'notulen.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
            'materi' => (!$isLaporanLangsung && !$this->hasFileOrExisting('materi')) ? 'required|array|min:1' : 'nullable|array',
            'materi.*' => 'nullable|file|mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',
            'berita_acara' => (!$isLaporanLangsung && !$this->hasFileOrExisting('berita_acara')) ? 'required|array|min:1' : 'nullable|array',
            'berita_acara.*' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,rtf,zip,rar,7z,jpg,jpeg,png,webp,gif,bmp,heic,heif|max:51200',

            // Remove files (for edit)
            'remove_foto_kegiatan' => 'nullable|array',
            'remove_foto_kegiatan.*' => 'string',
            'remove_daftar_hadir' => 'nullable|array',
            'remove_daftar_hadir.*' => 'string',
            'remove_notulen' => 'nullable|array',
            'remove_notulen.*' => 'string',
            'remove_materi' => 'nullable|array',
            'remove_materi.*' => 'string',
            'remove_berita_acara' => 'nullable|array',
            'remove_berita_acara.*' => 'string',
        ];

        // Add rencana_kegiatan_id only for store, but make it nullable if it's a laporan langsung
        if ($this->isMethod('POST')) {
            if ($this->has('is_laporan_langsung') && $this->is_laporan_langsung == '1') {
                $rules['rencana_kegiatan_id'] = 'nullable';
                $rules['judul_kegiatan'] = 'required|string|max:255';
                $rules['lokasi_kegiatan'] = 'required|string|max:255';
                $rules['lat'] = 'required|numeric|between:-90,90';
                $rules['lng'] = 'required|numeric|between:-180,180';
            } else {
                $rules['rencana_kegiatan_id'] = 'required|exists:rencana_kegiatans,uuid';
            }
        }
        
        // Validation for edit if it's laporan langsung
        if (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan') && $this->route('laporan_kegiatan')->isDarurat()) {
            $rules['judul_kegiatan'] = 'required|string|max:255';
            $rules['lokasi_kegiatan'] = 'required|string|max:255';
            $rules['lat'] = 'required|numeric|between:-90,90';
            $rules['lng'] = 'required|numeric|between:-180,180';
        }

        return $rules;
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $isLaporanLangsung = ($this->has('is_laporan_langsung') && $this->is_laporan_langsung == '1') ||
            (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan') && $this->route('laporan_kegiatan')->isDarurat());

        return [
            // Informasi Pelaksanaan
            'deskripsi.required' => 'Deskripsi kegiatan wajib diisi.',
            'realisasi_tanggal_mulai.required' => $isLaporanLangsung ? 'Tanggal mulai wajib diisi.' : 'Realisasi tanggal mulai wajib diisi.',
            'realisasi_tanggal_mulai.date' => $isLaporanLangsung ? 'Tanggal mulai harus berupa tanggal yang valid.' : 'Realisasi tanggal mulai harus berupa tanggal yang valid.',
            'realisasi_tanggal_selesai.required' => $isLaporanLangsung ? 'Tanggal selesai wajib diisi.' : 'Realisasi tanggal selesai wajib diisi.',
            'realisasi_tanggal_selesai.date' => $isLaporanLangsung ? 'Tanggal selesai harus berupa tanggal yang valid.' : 'Realisasi tanggal selesai harus berupa tanggal yang valid.',
            'realisasi_tanggal_selesai.after_or_equal' => $isLaporanLangsung ? 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.' : 'Realisasi tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'rangkaian_kegiatan.required' => 'Rangkaian kegiatan wajib diisi.',
            'realisasi_peserta.required' => 'Realisasi jumlah peserta wajib diisi.',
            'realisasi_peserta.integer' => $isLaporanLangsung ? 'Jumlah peserta harus berupa angka.' : 'Realisasi jumlah peserta harus berupa angka.',
            'realisasi_peserta.min' => $isLaporanLangsung ? 'Jumlah peserta tidak boleh kurang dari 0.' : 'Realisasi jumlah peserta tidak boleh kurang dari 0.',
            'profil_peserta.required' => 'Profil peserta wajib diisi.',

            // Hasil dan Output
            'hasil_dicapai.required' => 'Hasil yang dicapai wajib diisi.',
            'output_nyata.required' => 'Output nyata wajib diisi.',
            'dampak_awal.required' => 'Dampak awal yang terlihat wajib diisi.',

            // Kendala dan Evaluasi
            'kendala.required' => 'Kendala yang dihadapi wajib diisi.',
            'solusi.required' => 'Solusi yang dilakukan wajib diisi.',
            'evaluasi_rekomendasi.required' => 'Catatan evaluasi & rekomendasi wajib diisi.',

            // Dokumentasi (Required error messages)
            'foto_kegiatan.required' => 'Foto kegiatan wajib diunggah.',
            'foto_kegiatan.min' => 'Foto kegiatan wajib diunggah minimal 1 foto.',
            'daftar_hadir.required' => 'Daftar hadir wajib diunggah.',
            'daftar_hadir.min' => 'Daftar hadir wajib diunggah minimal 1 file.',
            'materi.required' => 'Materi wajib diunggah.',
            'materi.min' => 'Materi wajib diunggah minimal 1 file.',
            'berita_acara.required' => 'Berita acara wajib diunggah.',
            'berita_acara.min' => 'Berita acara wajib diunggah minimal 1 file.',

            // Dokumentasi
            'foto_kegiatan.*.file' => 'Foto kegiatan harus berupa file yang valid.',
            'foto_kegiatan.*.max' => 'Ukuran maksimal foto kegiatan 50MB.',
            'daftar_hadir.*.file' => 'Daftar hadir harus berupa file.',
            'daftar_hadir.*.max' => 'Ukuran maksimal file daftar hadir 50MB.',
            'notulen.*.file' => 'Notulen harus berupa file.',
            'notulen.*.max' => 'Ukuran maksimal file notulen 50MB.',
            'materi.*.file' => 'Materi harus berupa file.',
            'materi.*.max' => 'Ukuran maksimal file materi 50MB.',
            'berita_acara.*.file' => 'Berita acara harus berupa file.',
            'berita_acara.*.max' => 'Ukuran maksimal file berita acara 50MB.',

            // Rencana Kegiatan
            'rencana_kegiatan_id.required' => 'Rencana kegiatan wajib dipilih.',
            'rencana_kegiatan_id.exists' => 'Rencana kegiatan tidak valid.',
            'judul_kegiatan.required' => 'Nama kegiatan wajib diisi untuk laporan langsung.',
            'lokasi_kegiatan.required' => 'Lokasi kegiatan wajib diisi untuk laporan langsung.',
            'lat.required' => 'Titik koordinat (Latitude) pada peta wajib ditentukan.',
            'lng.required' => 'Titik koordinat (Longitude) pada peta wajib ditentukan.',
            'lat.numeric' => 'Format Latitude tidak valid.',
            'lng.numeric' => 'Format Longitude tidak valid.',
            'lat.between' => 'Titik Latitude di luar rentang valid.',
            'lng.between' => 'Titik Longitude di luar rentang valid.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $isLaporanLangsung = ($this->has('is_laporan_langsung') && $this->is_laporan_langsung == '1') ||
            (in_array($this->method(), ['PUT', 'PATCH']) && $this->route('laporan_kegiatan') && $this->route('laporan_kegiatan')->isDarurat());

        return [
            'judul_kegiatan' => 'Nama Kegiatan',
            'lokasi_kegiatan' => 'Lokasi Kegiatan',
            'lat' => 'Latitude',
            'lng' => 'Longitude',
            'deskripsi' => 'Deskripsi Kegiatan',
            'realisasi_tanggal_mulai' => $isLaporanLangsung ? 'Tanggal Mulai' : 'Realisasi Tanggal Mulai',
            'realisasi_tanggal_selesai' => $isLaporanLangsung ? 'Tanggal Selesai' : 'Realisasi Tanggal Selesai',
            'rangkaian_kegiatan' => 'Rangkaian Kegiatan',
            'realisasi_peserta' => $isLaporanLangsung ? 'Jumlah Peserta' : 'Realisasi Jumlah Peserta',
            'profil_peserta' => 'Profil Peserta',
            'hasil_dicapai' => 'Hasil yang Dicapai',
            'output_nyata' => 'Output Nyata',
            'dampak_awal' => 'Dampak Awal yang Terlihat',
            'kendala' => 'Kendala yang Dihadapi',
            'solusi' => 'Solusi yang Dilakukan',
            'evaluasi_rekomendasi' => 'Catatan Evaluasi & Rekomendasi',
        ];
    }
}
