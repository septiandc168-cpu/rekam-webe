@extends('layouts.adminlte')

@section('content_title', 'Edit Laporan Kegiatan')

@section('content')
    <div class="container pb-5 text-sm">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0 fw-bold text-dark">Form Edit Laporan Kegiatan</h5>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger shadow-sm rounded mb-4">
                <h6 class="font-weight-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Terjadi Kesalahan Validasi:</h6>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!empty($laporanKegiatan->catatan_evaluasi))
            @php
                $lapSt = $laporanKegiatan->status;
                $theme = match ($lapSt) {
                    'final' => [
                        'bg' => '#f0fdf4',
                        'border' => '#22c55e',
                        'icon' => 'fa-check-circle',
                        'iconBg' => 'bg-success text-white',
                        'title' => 'Laporan Diterima / Final',
                        'badge' => 'Catatan Verifikasi',
                        'badgeClass' => 'bg-success text-white',
                        'borderColor' => '#bbf7d0',
                        'desc' => 'Laporan kegiatan telah diverifikasi dan disetujui oleh admin.',
                    ],
                    'revisi' => [
                        'bg' => '#fff8e6',
                        'border' => '#ffc107',
                        'icon' => 'fa-exclamation-triangle',
                        'iconBg' => 'bg-warning text-dark',
                        'title' => 'Laporan Perlu Revisi',
                        'badge' => 'Catatan Revisi',
                        'badgeClass' => 'bg-warning text-dark',
                        'borderColor' => '#ffe8a1',
                        'desc' =>
                            'Silakan lakukan perbaikan pada laporan kegiatan ini sesuai catatan berikut sebelum diajukan kembali.',
                    ],
                    default => [
                        'bg' => '#f0f4f8',
                        'border' => '#17a2b8',
                        'icon' => 'fa-info-circle',
                        'iconBg' => 'bg-info text-white',
                        'title' => 'Catatan Evaluasi / Admin',
                        'badge' => 'Informasi',
                        'badgeClass' => 'bg-info text-white',
                        'borderColor' => '#bee5eb',
                        'desc' => 'Catatan evaluasi terkait laporan kegiatan ini.',
                    ],
                };
            @endphp
            <div class="alert alert-important border-0 shadow-sm mb-4 p-3 rounded position-relative alert-dismissible fade show"
                role="alert"
                style="background-color: {{ $theme['bg'] }}; border-left: 4px solid {{ $theme['border'] }} !important;">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"
                    style="top: 10px; right: 15px; opacity: 0.7;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="d-flex align-items-start pr-4">
                    <div class="rounded-circle {{ $theme['iconBg'] }} d-flex align-items-center justify-content-center mr-3 mt-1"
                        style="width: 36px; height: 36px; flex-shrink: 0;">
                        <i class="fas {{ $theme['icon'] }}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <h6 class="font-weight-bold text-dark mb-0" style="font-size: 0.95rem;">{{ $theme['title'] }}
                            </h6>
                            <span class="badge {{ $theme['badgeClass'] }} font-weight-bold"
                                style="font-size: 0.75rem;">{{ $theme['badge'] }}</span>
                        </div>
                        <p class="text-muted mb-0 mt-1" style="font-size: 0.88rem;">
                            {{ $theme['desc'] }}
                        </p>
                        <div class="mt-2 p-2 rounded bg-white border"
                            style="border-color: {{ $theme['borderColor'] }} !important;">
                            <strong class="d-block text-dark mb-1" style="font-size: 0.8rem;">
                                <i class="fas fa-comment-dots mr-1" style="color: {{ $theme['border'] }};"></i> Catatan:
                            </strong>
                            <div class="text-dark" style="font-size: 0.88rem; line-height: 1.5;">
                                {!! nl2br(e($laporanKegiatan->catatan_evaluasi)) !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (!$laporanKegiatan->isDarurat())
            <!-- CALLOUT: Header Konteks Rencana Kegiatan -->
            <div class="card shadow-sm mb-4 bg-white p-3" style="border: 1px solid #e2e8f0; border-radius: 8px;">
                <h6 class="text-dark fw-bold mb-3"><i class="fas fa-info-circle mr-1 text-secondary"></i> Konteks Rencana
                    Kegiatan</h6>
                <div class="row">
                    <div class="col-md-4 pr-md-3 mb-2 mb-md-0">
                        <strong>Nama Kegiatan:</strong><br>
                        <span class="text-dark"
                            style="line-height: 1.5;">{{ $laporanKegiatan->rencanaKegiatan->nama_kegiatan }}</span>
                    </div>
                    <div class="col-md-5 px-md-3 mb-2 mb-md-0">
                        <strong>Waktu & Lokasi Rencana:</strong><br>
                        <span class="text-dark" style="line-height: 1.5;">
                            {{ \Carbon\Carbon::parse($laporanKegiatan->rencanaKegiatan->tanggal_mulai)->translatedFormat('d M Y') }}
                            s/d
                            {{ \Carbon\Carbon::parse($laporanKegiatan->rencanaKegiatan->tanggal_selesai)->translatedFormat('d M Y') }}<br>
                            Di {{ $laporanKegiatan->rencanaKegiatan->desa }}
                        </span>
                    </div>
                    <div class="col-md-3 pl-md-4 pl-lg-5">
                        <strong>Target Peserta:</strong><br>
                        <span class="text-dark">{{ $laporanKegiatan->rencanaKegiatan->estimasi_peserta ?? '-' }}
                            Orang</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- WIZARD PROGRESS BAR -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between position-relative">
                    <div class="progress position-absolute"
                        style="height: 4px; top: 20px; left: 15%; right: 15%; z-index: 1;">
                        <div class="progress-bar bg-primary" id="wizard-progress" role="progressbar" style="width: 0%;">
                        </div>
                    </div>

                    <div class="step-indicator text-center position-relative active"
                        style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-1">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                            style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">1</div>
                        <span
                            class="fw-bold text-primary d-block step-text">{{ $laporanKegiatan->isDarurat() ? 'Pelaksanaan Kegiatan' : 'Realisasi Kegiatan' }}</span>
                    </div>

                    <div class="step-indicator text-center position-relative"
                        style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-2">
                        <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                            style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">2</div>
                        <span
                            class="fw-bold text-muted d-block step-text">{{ $laporanKegiatan->isDarurat() ? 'Rangkaian & Evaluasi' : 'Evaluasi' }}</span>
                    </div>

                    <div class="step-indicator text-center position-relative"
                        style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-3">
                        <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                            style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">3</div>
                        <span class="fw-bold text-muted d-block step-text">Lampiran Bukti</span>
                    </div>
                </div>
            </div>
        </div>

        <form id="laporan-kegiatan-form"
            action="{{ route('laporan_kegiatan.update', $laporanKegiatan->uuid ?? $laporanKegiatan->id) }}" method="POST"
            enctype="multipart/form-data"
            @if (!$laporanKegiatan->isDarurat() && $laporanKegiatan->rencana_kegiatan_id) data-rencana-uuid="{{ $laporanKegiatan->rencana_kegiatan_id }}" @endif>
            @csrf
            @method('PUT')
            <input type="hidden" name="action" id="form-action"
                value="{{ in_array($laporanKegiatan->status, ['draft', 'revisi']) ? 'diajukan' : 'update' }}">
            @if ($laporanKegiatan->isDarurat())
                <input type="hidden" name="is_laporan_langsung" value="1">
            @endif

            <!-- STEP 1: Realisasi Kegiatan -->
            <div class="wizard-step" id="step-1">
                <!-- Detail Pelaksanaan Kegiatan -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark">
                            <i class="fas fa-tasks mr-1"></i> Detail Pelaksanaan Kegiatan
                        </h3>
                    </div>
                    <div class="card-body">
                        @if ($laporanKegiatan->isDarurat())
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                                    <input type="text" name="judul_kegiatan" class="form-control"
                                        placeholder="Masukkan nama kegiatan..." required
                                        value="{{ old('judul_kegiatan', $laporanKegiatan->judul_kegiatan) }}">
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tuliskan
                                        nama kegiatan yang jelas dan spesifik sesuai pelaksanaan di lapangan.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Lokasi Kegiatan <span class="text-danger">*</span></label>
                                    <input type="text" name="lokasi_kegiatan" class="form-control"
                                        placeholder="Masukkan lokasi kegiatan..." required
                                        value="{{ old('lokasi_kegiatan', $laporanKegiatan->lokasi_kegiatan) }}">
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Sebutkan
                                        lokasi spesifik tempat kegiatan berlangsung (nama desa/kecamatan/kabupaten).</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Titik Koordinat Lokasi <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group mb-2">
                                        <input type="text" id="location_lat" name="lat" class="form-control"
                                            placeholder="Latitude" value="{{ old('lat', $laporanKegiatan->lat) }}"
                                            readonly required>
                                        <input type="text" id="location_lng" name="lng" class="form-control"
                                            placeholder="Longitude" value="{{ old('lng', $laporanKegiatan->lng) }}"
                                            readonly required>
                                    </div>
                                    <small class="text-muted d-block mb-2"><i class="fas fa-info-circle mr-1"></i>Tentukan
                                        titik lokasi kegiatan dengan mengklik langsung pada peta, menggunakan tombol GPS
                                        lokasi saya, atau kotak pencarian.</small>
                                    <div id="map-laporan-langsung"
                                        style="width:100%; height:360px; border:1px solid #ddd; border-radius:4px; z-index:1;">
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label
                                    class="form-label">{{ $laporanKegiatan->isDarurat() ? 'Tanggal Mulai' : 'Realisasi Tanggal Mulai' }}
                                    <span class="text-danger">*</span></label>
                                <input type="date" name="realisasi_tanggal_mulai" class="form-control" required
                                    value="{{ old('realisasi_tanggal_mulai', $laporanKegiatan->realisasi_tanggal_mulai) }}">
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tanggal
                                    aktual kegiatan mulai dilaksanakan di lapangan.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label
                                    class="form-label">{{ $laporanKegiatan->isDarurat() ? 'Tanggal Selesai' : 'Realisasi Tanggal Selesai' }}
                                    <span class="text-danger">*</span></label>
                                <input type="date" name="realisasi_tanggal_selesai" class="form-control" required
                                    value="{{ old('realisasi_tanggal_selesai', $laporanKegiatan->realisasi_tanggal_selesai) }}">
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tanggal
                                    aktual kegiatan selesai. Jika 1 hari, isi sama dengan tanggal mulai.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label
                                    class="form-label">{{ $laporanKegiatan->isDarurat() ? 'Jumlah Peserta' : 'Realisasi Jumlah Peserta' }}
                                    @if (!$laporanKegiatan->isDarurat())
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <input type="number" name="realisasi_peserta" class="form-control"
                                    placeholder="{{ $laporanKegiatan->isDarurat() ? 'Masukkan jumlah peserta (opsional)...' : 'Masukkan realisasi jumlah peserta...' }}"
                                    min="0" {{ $laporanKegiatan->isDarurat() ? '' : 'required' }}
                                    value="{{ old('realisasi_peserta', $laporanKegiatan->realisasi_peserta) }}">
                                <small class="text-muted d-block mt-1"><i
                                        class="fas fa-info-circle mr-1"></i>{{ $laporanKegiatan->isDarurat() ? 'Jumlah peserta yang mengikuti kegiatan (opsional).' : 'Jumlah peserta yang benar-benar hadir berdasarkan daftar hadir.' }}</small>
                            </div>
                        </div>
                        @if ($laporanKegiatan->isDarurat())
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Deskripsi Kegiatan <span
                                            class="text-danger">*</span></label>
                                    <textarea name="deskripsi" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan deskripsi kegiatan / gambaran umum..." required>{!! old('deskripsi', $laporanKegiatan->deskripsi) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tuliskan
                                        gambaran umum, latar belakang, dan konteks kegiatan yang dilaksanakan.</small>
                                </div>
                            </div>
                        @else
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Rangkaian Kegiatan / Alur Acara <span
                                            class="text-danger">*</span></label>
                                    <textarea name="rangkaian_kegiatan" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan rangkaian kegiatan..." required>{!! old('rangkaian_kegiatan', $laporanKegiatan->rangkaian_kegiatan) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Uraikan
                                        urutan acara dari awal hingga akhir, termasuk waktu dan kegiatan di setiap
                                        sesi.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Profil Peserta <span class="text-danger">*</span></label>
                                    <textarea name="profil_peserta" class="form-control summernote-editor" rows="3"
                                        placeholder="Masukkan profil peserta..." required>{!! old('profil_peserta', $laporanKegiatan->profil_peserta) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                        latar belakang peserta: profesi, asal daerah, rentang usia, atau kelompok
                                        sasaran.</small>
                                </div>
                            </div>
                        @endif
                    </div>
                    @if ($laporanKegiatan->isDarurat())
                        <div class="card-footer bg-white clearfix wizard-card-footer">
                            <a href="{{ route('laporan_kegiatan.show', $laporanKegiatan->uuid ?? $laporanKegiatan->id) }}"
                                class="btn btn-secondary text-white float-left"><i class="fas fa-arrow-left mr-1"></i>
                                Kembali</a>
                            <div class="float-right d-flex">
                                @if (in_array($laporanKegiatan->status, ['draft', 'revisi']))
                                    <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft">
                                        <i class="fas fa-save mr-1"></i> Simpan Draft
                                    </button>
                                @endif
                                <button type="button" class="btn bg-navy text-white btn-next"
                                    data-next="step-2">Selanjutnya
                                    <i class="fas fa-arrow-right ml-1"></i></button>
                            </div>
                        </div>
                    @endif
                </div>

                @if (!$laporanKegiatan->isDarurat())
                    <!-- Hasil dan Output Kegiatan -->
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header bg-white">
                            <h3 class="card-title fw-bold text-dark">
                                <i class="fas fa-chart-line mr-1"></i> Hasil dan Output Kegiatan
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Hasil yang Dicapai <span
                                            class="text-danger">*</span></label>
                                    <textarea name="hasil_dicapai" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan hasil yang dicapai..." required>{!! old('hasil_dicapai', $laporanKegiatan->hasil_dicapai) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                        pencapaian utama yang diperoleh dari pelaksanaan kegiatan ini.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Output Nyata <span class="text-danger">*</span></label>
                                    <textarea name="output_nyata" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan output nyata..." required>{!! old('output_nyata', $laporanKegiatan->output_nyata) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Sebutkan
                                        produk/hasil fisik yang dihasilkan, seperti dokumen, data, atau barang yang
                                        terukur.</small>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Dampak Awal yang Terlihat <span
                                            class="text-danger">*</span></label>
                                    <textarea name="dampak_awal" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan dampak awal yang terlihat..." required>{!! old('dampak_awal', $laporanKegiatan->dampak_awal) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i
                                            class="fas fa-info-circle mr-1"></i>Deskripsikan
                                        perubahan awal yang sudah terlihat di masyarakat atau lingkungan setelah
                                        kegiatan.</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white clearfix wizard-card-footer">
                            <a href="{{ route('laporan_kegiatan.show', $laporanKegiatan->uuid ?? $laporanKegiatan->id) }}"
                                class="btn btn-secondary text-white float-left"><i class="fas fa-arrow-left mr-1"></i>
                                Kembali</a>
                            <div class="float-right d-flex">
                                @if (in_array($laporanKegiatan->status, ['draft', 'revisi']))
                                    <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft">
                                        <i class="fas fa-save mr-1"></i> Simpan Draft
                                    </button>
                                @endif
                                <button type="button" class="btn bg-navy text-white btn-next"
                                    data-next="step-2">Selanjutnya
                                    <i class="fas fa-arrow-right ml-1"></i></button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- STEP 2: Evaluasi & Hasil Kegiatan -->
            <div class="wizard-step" id="step-2" style="display: none;">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark">
                            <i class="fas fa-clipboard-check mr-1"></i>
                            {{ $laporanKegiatan->isDarurat() ? 'Rangkaian, Hasil & Evaluasi Kegiatan' : 'Kendala dan Evaluasi' }}
                        </h3>
                    </div>
                    <div class="card-body">
                        @if ($laporanKegiatan->isDarurat())
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Rangkaian Kegiatan / Alur Acara <span
                                            class="text-danger">*</span></label>
                                    <textarea name="rangkaian_kegiatan" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan rangkaian kegiatan..." required>{!! old('rangkaian_kegiatan', $laporanKegiatan->rangkaian_kegiatan) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Uraikan
                                        urutan acara dari awal hingga akhir, termasuk waktu dan kegiatan di setiap
                                        sesi.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Profil Peserta</label>
                                    <textarea name="profil_peserta" class="form-control summernote-editor" rows="3"
                                        placeholder="Masukkan profil peserta (opsional)...">{!! old('profil_peserta', $laporanKegiatan->profil_peserta) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                        latar belakang peserta: profesi, asal daerah, rentang usia, atau kelompok
                                        sasaran (opsional).</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Hasil yang Dicapai <span
                                            class="text-danger">*</span></label>
                                    <textarea name="hasil_dicapai" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan hasil yang dicapai..." required>{!! old('hasil_dicapai', $laporanKegiatan->hasil_dicapai) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                        pencapaian utama yang diperoleh dari pelaksanaan kegiatan ini.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Catatan Evaluasi & Rekomendasi <span
                                            class="text-danger">*</span></label>
                                    <textarea name="evaluasi_rekomendasi" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan catatan evaluasi & rekomendasi..." required>{!! old('evaluasi_rekomendasi', $laporanKegiatan->evaluasi_rekomendasi) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Berikan
                                        penilaian keseluruhan dan saran perbaikan untuk kegiatan serupa di masa
                                        depan.</small>
                                </div>
                            </div>
                        @else
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kendala yang Dihadapi <span
                                            class="text-danger">*</span></label>
                                    <textarea name="kendala" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan kendala yang dihadapi..." required>{!! old('kendala', $laporanKegiatan->kendala) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Sebutkan
                                        hambatan atau masalah yang muncul selama pelaksanaan kegiatan. Isi "Tidak ada" jika
                                        tidak ada kendala.</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Solusi yang Dilakukan <span
                                            class="text-danger">*</span></label>
                                    <textarea name="solusi" class="form-control summernote-editor" rows="4"
                                        placeholder="Masukkan solusi yang dilakukan..." required>{!! old('solusi', $laporanKegiatan->solusi) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                        langkah-langkah yang diambil untuk mengatasi kendala tersebut.</small>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Catatan Evaluasi & Rekomendasi <span
                                            class="text-danger">*</span></label>
                                    <textarea name="evaluasi_rekomendasi" class="form-control summernote-editor" rows="5"
                                        placeholder="Masukkan catatan evaluasi & rekomendasi..." required>{!! old('evaluasi_rekomendasi', $laporanKegiatan->evaluasi_rekomendasi) !!}</textarea>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Berikan
                                        penilaian keseluruhan dan saran perbaikan untuk kegiatan serupa di masa
                                        depan.</small>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="card-footer bg-white clearfix wizard-card-footer">
                        <button type="button" class="btn btn-secondary text-white btn-prev float-left"
                            data-prev="step-1"><i class="fas fa-arrow-left mr-1"></i> Sebelumnya</button>
                        <div class="float-right d-flex">
                            @if (in_array($laporanKegiatan->status, ['draft', 'revisi']))
                                <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft">
                                    <i class="fas fa-save mr-1"></i> Simpan Draft
                                </button>
                            @endif
                            <button type="button" class="btn bg-navy text-white btn-next" data-next="step-3">Selanjutnya
                                <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 3: Dokumentasi Kegiatan -->
            <div class="wizard-step" id="step-3" style="display: none;">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark">
                            <i class="fas fa-file-upload mr-1"></i> Lampiran Dokumentasi Kegiatan
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="{{ $laporanKegiatan->isDarurat() ? 'col-md-12' : 'col-md-6' }} mb-4">
                                @php $fotos = !empty($laporanKegiatan->foto_kegiatan) ? (is_string($laporanKegiatan->foto_kegiatan) ? json_decode($laporanKegiatan->foto_kegiatan, true) : $laporanKegiatan->foto_kegiatan) : []; @endphp
                                @if (is_array($fotos) && count($fotos) > 0)
                                    <div class="mb-2">
                                        <p class="mb-1 fw-bold text-muted" style="font-size: 0.85rem;"><i
                                                class="fas fa-camera text-navy mr-1"></i> Foto saat ini:</p>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($fotos as $foto)
                                                @php $path = is_array($foto) ? $foto['path'] : $foto; @endphp
                                                <div class="position-relative preview-img-wrapper existing-foto-item existing-foto_kegiatan-item"
                                                    style="margin:0;">
                                                    <a href="/public/storage/app/{{ $path }}" target="_blank">
                                                        <img src="/public/storage/app/{{ $path }}"
                                                            style="max-width: 100px; height: 75px;">
                                                    </a>
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger position-absolute shadow btn-delete-existing-foto"
                                                        data-path="{{ $path }}"
                                                        style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                                        title="Hapus foto ini">
                                                        <i class="fas fa-times" style="font-size:11px; margin:auto;"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <label class="form-label fw-bold mt-2">Foto Kegiatan <span
                                        class="text-danger">*</span></label>
                                <div class="custom-file mb-1">
                                    <input type="file" name="foto_kegiatan[]"
                                        class="custom-file-input custom-img-input" id="fotoInput"
                                        accept="image/*,.heic,.heif" multiple {{ empty($fotos) ? 'required' : '' }}>
                                    <label class="custom-file-label" for="fotoInput">Biarkan kosong jika tidak
                                        diubah...</label>
                                </div>
                                <small class="text-muted">Bebas format gambar & jumlah file, foto berukuran besar akan
                                    otomatis dikompres oleh sistem.</small>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah foto
                                    dokumentasi pelaksanaan kegiatan seperti suasana acara, narasumber, dan peserta.</small>
                                <div id="preview-foto_kegiatan" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                            @if (!$laporanKegiatan->isDarurat())
                                <div class="col-md-6 mb-4">
                                    @php $daftar_hadir = !empty($laporanKegiatan->daftar_hadir) ? (is_string($laporanKegiatan->daftar_hadir) ? json_decode($laporanKegiatan->daftar_hadir, true) : $laporanKegiatan->daftar_hadir) : []; @endphp
                                    @if (is_array($daftar_hadir) && count($daftar_hadir) > 0)
                                        <div class="mb-2">
                                            <p class="mb-1 fw-bold text-muted" style="font-size: 0.85rem;"><i
                                                    class="fas fa-file-alt text-navy mr-1"></i> Dokumen saat ini:</p>
                                            @foreach ($daftar_hadir as $file)
                                                @php
                                                    $path = is_array($file) ? $file['path'] : $file;
                                                    $name = is_array($file) ? $file['original_name'] : basename($file);
                                                @endphp
                                                <div
                                                    class="position-relative preview-file-item bg-white existing-dokumen-item existing-daftar_hadir-item pr-5">
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger position-absolute shadow-sm btn-delete-existing-dokumen"
                                                        data-path="{{ $path }}" data-type="dokumen"
                                                        data-field="daftar_hadir"
                                                        style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10; background-color:#dc3545; border-color:#dc3545;"
                                                        title="Hapus dokumen ini">
                                                        <i class="fas fa-times text-white"
                                                            style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                                                    </button>
                                                    <i class="fas fa-file-pdf text-danger"></i> <a
                                                        href="/public/storage/app/{{ $path }}" target="_blank"
                                                        class="text-truncate">{{ $name }}</a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <label class="form-label fw-bold mt-2">Daftar Hadir <span
                                            class="text-danger">*</span></label>
                                    <div class="custom-file mb-1">
                                        <input type="file" name="daftar_hadir[]"
                                            class="custom-file-input custom-doc-input" id="daftarHadirInput"
                                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                            multiple {{ empty($daftar_hadir) ? 'required' : '' }}>
                                        <label class="custom-file-label" for="daftarHadirInput">Biarkan kosong jika tidak
                                            diubah...</label>
                                    </div>
                                    <small class="text-muted">Bebas format file (PDF, Word, Excel, Foto, ZIP, dll) hingga
                                        50MB/file, foto akan otomatis dikompres oleh sistem.</small>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah
                                        scan/foto daftar hadir yang sudah ditandatangani oleh peserta kegiatan. Jika
                                        kegiatannya
                                        tidak memiliki daftar hadir, upload foto pesertanya.</small>
                                    <div id="preview-daftar_hadir" class="d-flex flex-column gap-1 mt-2"></div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    @php $notulen = !empty($laporanKegiatan->notulen) ? (is_string($laporanKegiatan->notulen) ? json_decode($laporanKegiatan->notulen, true) : $laporanKegiatan->notulen) : []; @endphp
                                    @if (is_array($notulen) && count($notulen) > 0)
                                        <div class="mb-2">
                                            <p class="mb-1 fw-bold text-muted" style="font-size: 0.85rem;"><i
                                                    class="fas fa-file-alt text-navy mr-1"></i> Dokumen saat ini:</p>
                                            @foreach ($notulen as $file)
                                                @php
                                                    $path = is_array($file) ? $file['path'] : $file;
                                                    $name = is_array($file) ? $file['original_name'] : basename($file);
                                                @endphp
                                                <div
                                                    class="position-relative preview-file-item bg-white existing-dokumen-item existing-notulen-item pr-5">
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger position-absolute shadow-sm btn-delete-existing-dokumen"
                                                        data-path="{{ $path }}" data-type="dokumen"
                                                        data-field="notulen"
                                                        style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10; background-color:#dc3545; border-color:#dc3545;"
                                                        title="Hapus dokumen ini">
                                                        <i class="fas fa-times text-white"
                                                            style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                                                    </button>
                                                    <i class="fas fa-file-pdf text-danger"></i> <a
                                                        href="/public/storage/app/{{ $path }}" target="_blank"
                                                        class="text-truncate">{{ $name }}</a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <label class="form-label fw-bold mt-2">Notulen</label>
                                    <div class="custom-file mb-1">
                                        <input type="file" name="notulen[]" class="custom-file-input custom-doc-input"
                                            id="notulenInput"
                                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                            multiple>
                                        <label class="custom-file-label" for="notulenInput">Biarkan kosong jika tidak
                                            diubah...</label>
                                    </div>
                                    <small class="text-muted">Bebas format dokumen/foto hingga 50MB/file, foto akan
                                        otomatis dikompres oleh sistem.</small>
                                    <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah
                                        catatan hasil rapat/diskusi selama kegiatan berlangsung. Jika kegiatan tidak berupa
                                        rapat, upload dokumen yang berisi proses pelaksanaan kegiatannya dan ini bersifat
                                        opsional.</small>
                                    <div id="preview-notulen" class="d-flex flex-column gap-1 mt-2"></div>
                                </div>
                            @endif

                            <div class="col-md-6 mb-4">
                                @php $materi = !empty($laporanKegiatan->materi) ? (is_string($laporanKegiatan->materi) ? json_decode($laporanKegiatan->materi, true) : $laporanKegiatan->materi) : []; @endphp
                                @if (is_array($materi) && count($materi) > 0)
                                    <div class="mb-2">
                                        <p class="mb-1 fw-bold text-muted" style="font-size: 0.85rem;"><i
                                                class="fas fa-file-alt text-navy mr-1"></i> Dokumen saat ini:</p>
                                        @foreach ($materi as $file)
                                            @php
                                                $path = is_array($file) ? $file['path'] : $file;
                                                $name = is_array($file) ? $file['original_name'] : basename($file);
                                            @endphp
                                            <div
                                                class="position-relative preview-file-item bg-white existing-dokumen-item existing-materi-item pr-5">
                                                <button type="button"
                                                    class="btn btn-sm btn-danger position-absolute shadow-sm btn-delete-existing-dokumen"
                                                    data-path="{{ $path }}" data-type="dokumen"
                                                    data-field="materi"
                                                    style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10; background-color:#dc3545; border-color:#dc3545;"
                                                    title="Hapus dokumen ini">
                                                    <i class="fas fa-times text-white"
                                                        style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                                                </button>
                                                <i class="fas fa-file-pdf text-danger"></i> <a
                                                    href="/public/storage/app/{{ $path }}" target="_blank"
                                                    class="text-truncate">{{ $name }}</a>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <label class="form-label fw-bold mt-2">Materi @if (!$laporanKegiatan->isDarurat())
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <div class="custom-file mb-1">
                                    <input type="file" name="materi[]" class="custom-file-input custom-doc-input"
                                        id="materiInput"
                                        accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                        multiple {{ !$laporanKegiatan->isDarurat() && empty($materi) ? 'required' : '' }}>
                                    <label class="custom-file-label" for="materiInput">Biarkan kosong jika tidak
                                        diubah...</label>
                                </div>
                                <small class="text-muted">Bebas format dokumen/presentasi/foto hingga
                                    50MB/file{{ $laporanKegiatan->isDarurat() ? ' (opsional).' : ', foto akan otomatis dikompres oleh sistem.' }}</small>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah
                                    materi presentasi, modul, atau bahan ajar yang digunakan saat kegiatan.</small>
                                <div id="preview-materi" class="d-flex flex-column gap-1 mt-2"></div>
                            </div>

                            <div class="col-md-6 mb-4">
                                @php $berita_acara = !empty($laporanKegiatan->berita_acara) ? (is_string($laporanKegiatan->berita_acara) ? json_decode($laporanKegiatan->berita_acara, true) : $laporanKegiatan->berita_acara) : []; @endphp
                                @if (is_array($berita_acara) && count($berita_acara) > 0)
                                    <div class="mb-2">
                                        <p class="mb-1 fw-bold text-muted" style="font-size: 0.85rem;"><i
                                                class="fas fa-file-alt text-navy mr-1"></i> Dokumen saat ini:</p>
                                        @foreach ($berita_acara as $file)
                                            @php
                                                $path = is_array($file) ? $file['path'] : $file;
                                                $name = is_array($file) ? $file['original_name'] : basename($file);
                                            @endphp
                                            <div
                                                class="position-relative preview-file-item bg-white existing-dokumen-item existing-berita_acara-item pr-5">
                                                <button type="button"
                                                    class="btn btn-sm btn-danger position-absolute shadow-sm btn-delete-existing-dokumen"
                                                    data-path="{{ $path }}" data-type="dokumen"
                                                    data-field="berita_acara"
                                                    style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10; background-color:#dc3545; border-color:#dc3545;"
                                                    title="Hapus dokumen ini">
                                                    <i class="fas fa-times text-white"
                                                        style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                                                </button>
                                                <i class="fas fa-file-pdf text-danger"></i> <a
                                                    href="/public/storage/app/{{ $path }}" target="_blank"
                                                    class="text-truncate">{{ $name }}</a>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <label class="form-label fw-bold mt-2">Berita Acara @if (!$laporanKegiatan->isDarurat())
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <div class="custom-file mb-1">
                                    <input type="file" name="berita_acara[]"
                                        class="custom-file-input custom-doc-input" id="beritaAcaraInput"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                        multiple
                                        {{ !$laporanKegiatan->isDarurat() && empty($berita_acara) ? 'required' : '' }}>
                                    <label class="custom-file-label" for="beritaAcaraInput">Biarkan kosong jika tidak
                                        diubah...</label>
                                </div>
                                <small class="text-muted">Bebas format dokumen/foto hingga
                                    50MB/file{{ $laporanKegiatan->isDarurat() ? ' (opsional).' : ', foto akan otomatis dikompres oleh sistem.' }}</small>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah
                                    berita acara resmi pelaksanaan kegiatan.</small>
                                <div id="preview-berita_acara" class="d-flex flex-column gap-1 mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white clearfix wizard-card-footer">
                        <button type="button" class="btn btn-secondary text-white btn-prev float-left"
                            data-prev="step-2"><i class="fas fa-arrow-left mr-1"></i> Sebelumnya</button>


                        <div class="float-right d-flex">
                            @if ($laporanKegiatan->status === 'draft' || $laporanKegiatan->status === 'revisi')
                                <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft">
                                    <i class="fas fa-save mr-1"></i> Simpan Draft
                                </button>
                                <button type="submit" name="action" value="diajukan" class="btn bg-navy text-white">
                                    <i class="fas fa-paper-plane mr-1"></i> Ajukan Laporan
                                </button>
                            @else
                                <button type="submit" name="action" value="update" class="btn bg-navy text-white">
                                    <i class="fas fa-save mr-1"></i> Perbarui Laporan
                                </button>
                            @endif
                        </div>

                    </div>
                </div>
            </div>
        </form>
    </div>

    @push('css')
        <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
        <style>
            .step-indicator {
                cursor: pointer;
                user-select: none;
                transition: transform 0.2s ease;
            }

            .step-indicator:hover .step-circle {
                transform: scale(1.08);
            }

            .step-circle {
                transition: all 0.25s ease;
            }

            .step-text {
                font-size: 0.85rem;
                margin-top: 5px;
            }

            .progress {
                overflow: visible;
                background-color: #e9ecef;
            }

            .preview-img-wrapper {
                position: relative;
                display: inline-block;
                margin-right: 10px;
                margin-bottom: 10px;
            }

            .preview-img-wrapper img {
                max-width: 150px;
                max-height: 110px;
                object-fit: cover;
                border-radius: 6px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                border: 1px solid #ddd;
            }

            .preview-file-item {
                display: flex;
                align-items: center;
                padding: 8px 12px;
                background: #f8f9fa;
                border: 1px solid #dee2e6;
                border-radius: 4px;
                margin-bottom: 5px;
                font-size: 0.9rem;
            }

            .preview-file-item>i:first-child {
                font-size: 1.2rem;
                color: #6c757d;
                margin-right: 10px;
            }

            .gap-2 {
                gap: 0.5rem;
            }

            .gap-1 {
                gap: 0.25rem;
            }

            .note-editor .note-placeholder {
                color: #6c757d !important;
                font-style: normal !important;
                pointer-events: none;
            }

            /* Penyesuaian tombol aksi form khusus tampilan mobile */
            @media (max-width: 767.98px) {
                .wizard-card-footer {
                    display: flex;
                    flex-direction: column-reverse;
                    gap: 8px;
                }

                .wizard-card-footer::after {
                    display: none;
                    content: none;
                }

                .wizard-card-footer>.float-left {
                    float: none !important;
                    width: 100%;
                }

                .wizard-card-footer>.float-right {
                    float: none !important;
                    width: 100%;
                    flex-direction: column-reverse;
                    gap: 8px;
                }

                .wizard-card-footer>.float-right .btn {
                    width: 100%;
                    margin-right: 0 !important;
                }
            }
        </style>
        @if ($laporanKegiatan->isDarurat())
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
            <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
            <style>
                .leaflet-control-locate {
                    position: relative;
                    background-color: #fff;
                    border-radius: 4px;
                    box-shadow: 0 1px 5px rgba(0, 0, 0, 0.4);
                    transition: background-color 0.2s ease;
                }

                .leaflet-control-locate:hover {
                    background-color: #f4f4f4;
                }

                .leaflet-control-locate .locate-tooltip {
                    visibility: hidden;
                    opacity: 0;
                    position: absolute;
                    top: 50%;
                    left: 40px;
                    transform: translateY(-50%);
                    background-color: rgba(30, 41, 59, 0.9);
                    color: #fff;
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 11px;
                    white-space: nowrap;
                    pointer-events: none;
                    transition: opacity 0.2s ease, visibility 0.2s ease;
                    z-index: 1000;
                }

                .leaflet-control-locate:hover .locate-tooltip {
                    visibility: visible;
                    opacity: 1;
                }
            </style>
        @endif
    @endpush

    @push('scripts')
        <script src="/public/adminlte/plugins/bs-custom-file-input/bs-custom-file-input.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                bsCustomFileInput.init();

                // --- FILE UPLOAD BUFFER & PREVIEW MANAGER ---
                const fileBuffers = {
                    foto_kegiatan: [],
                    daftar_hadir: [],
                    notulen: [],
                    materi: [],
                    berita_acara: []
                };

                const inputIdMap = {
                    foto_kegiatan: 'fotoInput',
                    daftar_hadir: 'daftarHadirInput',
                    notulen: 'notulenInput',
                    materi: 'materiInput',
                    berita_acara: 'beritaAcaraInput'
                };

                const fieldConfigs = {
                    foto_kegiatan: {
                        maxFiles: 100,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    },
                    daftar_hadir: {
                        maxFiles: 50,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    },
                    notulen: {
                        maxFiles: 50,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    },
                    materi: {
                        maxFiles: 50,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    },
                    berita_acara: {
                        maxFiles: 50,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    }
                };

                // --- WIZARD NAVIGATION ---
                let currentStepIndex = 1;
                const totalSteps = 3;

                // Helper untuk cek apakah konten Summernote/Textarea terisi
                function isSummernoteFilled(el) {
                    const $el = $(el);
                    if ($el.length && typeof $el.summernote === 'function') {
                        try {
                            if ($el.summernote('isEmpty')) return false;
                            const code = $el.summernote('code');
                            const cleanText = $('<div>').html(code).text().replace(/\u00a0/g, ' ').trim();
                            return cleanText.length > 0;
                        } catch (e) {}
                    }
                    const rawEl = typeof el === 'string' ? document.querySelector(el) : el;
                    if (rawEl && rawEl.value) {
                        const cleanText = rawEl.value.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
                        return cleanText.length > 0;
                    }
                    return false;
                }

                // Cek apakah seluruh kolom wajib pada tahap laporan sudah terisi
                // Cek apakah seluruh kolom wajib pada tahap laporan sudah terisi
                function isStepComplete(stepNum) {
                    const isLangsung = document.querySelector('input[name="is_laporan_langsung"]');
                    if (stepNum === 1) {
                        // Tahap 1: Realisasi Kegiatan
                        if (isLangsung) {
                            const judul = (document.querySelector('input[name="judul_kegiatan"]')?.value || '').trim();
                            const lokasi = (document.querySelector('input[name="lokasi_kegiatan"]')?.value || '')
                                .trim();
                            const lat = (document.querySelector('input[name="lat"]')?.value || '').trim();
                            const lng = (document.querySelector('input[name="lng"]')?.value || '').trim();
                            if (!judul || !lokasi || !lat || !lng) return false;
                        }

                        const tglMulai = (document.querySelector('input[name="realisasi_tanggal_mulai"]')?.value || '')
                            .trim();
                        const tglSelesai = (document.querySelector('input[name="realisasi_tanggal_selesai"]')?.value ||
                            '').trim();
                        if (!tglMulai || !tglSelesai) return false;

                        if (!isLangsung) {
                            const peserta = (document.querySelector('input[name="realisasi_peserta"]')?.value || '')
                                .trim();
                            if (!peserta) return false;
                        }

                        const summernoteFields = isLangsung ? ['deskripsi'] : ['rangkaian_kegiatan', 'profil_peserta',
                            'hasil_dicapai', 'output_nyata', 'dampak_awal'
                        ];
                        for (let name of summernoteFields) {
                            if (!isSummernoteFilled(`textarea[name="${name}"]`)) return false;
                        }
                        return true;
                    } else if (stepNum === 2) {
                        // Tahap 2: Evaluasi & Kendala
                        const summernoteFields = isLangsung ? ['rangkaian_kegiatan', 'hasil_dicapai',
                            'evaluasi_rekomendasi'
                        ] : ['kendala', 'solusi', 'evaluasi_rekomendasi'];
                        for (let name of summernoteFields) {
                            if (!isSummernoteFilled(`textarea[name="${name}"]`)) return false;
                        }
                        return true;
                    } else if (stepNum === 3) {
                        // Tahap 3: Lampiran Bukti
                        const isLangsung = document.querySelector('input[name="is_laporan_langsung"]');
                        const requiredFiles = [{
                            key: 'foto_kegiatan',
                            inputId: 'fotoInput'
                        }];

                        if (!isLangsung) {
                            requiredFiles.push({
                                key: 'daftar_hadir',
                                inputId: 'daftarHadirInput'
                            }, {
                                key: 'materi',
                                inputId: 'materiInput'
                            }, {
                                key: 'berita_acara',
                                inputId: 'beritaAcaraInput'
                            });
                        }

                        for (let req of requiredFiles) {
                            const hasBuffer = typeof fileBuffers !== 'undefined' && fileBuffers[req.key] && fileBuffers[
                                req.key].length > 0;
                            const inputEl = document.getElementById(req.inputId);
                            const hasInput = inputEl && inputEl.files && inputEl.files.length > 0;
                            const hasExisting = $(`.existing-${req.key}-item:not(.deleted-item)`).length > 0;
                            if (!hasBuffer && !hasInput && !hasExisting) return false;
                        }
                        return true;
                    }
                    return false;
                }

                function showStep(stepIndex) {
                    currentStepIndex = stepIndex;
                    $('.wizard-step').hide();
                    $('#step-' + stepIndex).fadeIn(300, function() {
                        $(this).find('.summernote-editor').each(function() {
                            const $t = $(this);
                            if (typeof $t.summernote === 'function') {
                                if ($t.summernote('isEmpty') || $t.val().trim() === '<p><br></p>' || $t
                                    .val().trim() === '') {
                                    $t.summernote('empty');
                                }
                            }
                        });
                    });
                    updateProgressUI(stepIndex);
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }

                function updateProgressUI(stepIndex) {
                    for (let i = 1; i <= totalSteps; i++) {
                        let indicator = $('#indicator-' + i);
                        let circle = indicator.find('.step-circle');
                        let text = indicator.find('.step-text');
                        let complete = isStepComplete(i);
                        let isCurrent = (i === stepIndex);

                        if (isCurrent) {
                            indicator.addClass('active');
                            if (complete) {
                                circle.removeClass('bg-secondary bg-primary text-muted').addClass(
                                    'bg-success text-white shadow');
                                circle.html('<i class="fas fa-check"></i>');
                                circle.css('box-shadow', '0 0 0 4px rgba(0, 123, 255, 0.45)');
                                text.removeClass('text-muted text-success').addClass('text-primary');
                                indicator.attr('title', 'Tahap ' + i + ': Sudah terisi lengkap (sedang aktif)');
                            } else {
                                circle.removeClass('bg-secondary bg-success text-muted').addClass(
                                    'bg-primary text-white shadow');
                                circle.html(i);
                                circle.css('box-shadow', '0 0 0 4px rgba(0, 123, 255, 0.25)');
                                text.removeClass('text-muted text-success').addClass('text-primary');
                                indicator.attr('title', 'Tahap ' + i + ': Belum lengkap (sedang aktif)');
                            }
                        } else {
                            indicator.removeClass('active');
                            circle.css('box-shadow', 'none');
                            if (complete) {
                                circle.removeClass('bg-secondary bg-primary text-muted').addClass(
                                    'bg-success text-white');
                                circle.html('<i class="fas fa-check"></i>');
                                text.removeClass('text-muted text-primary').addClass('text-success');
                                indicator.attr('title', 'Tahap ' + i + ': Sudah terisi lengkap');
                            } else {
                                circle.removeClass('bg-primary bg-success text-white').addClass(
                                    'bg-secondary text-white');
                                circle.html(i);
                                text.removeClass('text-primary text-success').addClass('text-muted');
                                indicator.attr('title', 'Tahap ' + i + ': Belum lengkap');
                            }
                        }
                    }

                    let progressPercent = 0;
                    if (isStepComplete(1) && isStepComplete(2)) {
                        progressPercent = 100;
                    } else if (isStepComplete(1)) {
                        progressPercent = 50;
                    } else {
                        progressPercent = 0;
                    }
                    $('#wizard-progress').css('width', progressPercent + '%');
                }

                // Klik indikator langsung menuju tahap
                for (let i = 1; i <= totalSteps; i++) {
                    $('#indicator-' + i).css('cursor', 'pointer').on('click', function() {
                        showStep(i);
                    });
                }

                // Realtime update listener
                let updateTimeout = null;

                function scheduleUpdateProgress() {
                    if (updateTimeout) clearTimeout(updateTimeout);
                    updateTimeout = setTimeout(() => {
                        updateProgressUI(currentStepIndex);
                    }, 100);
                }
                window.scheduleUpdateProgress = scheduleUpdateProgress;

                const laporanForm = document.getElementById('laporan-kegiatan-form');
                if (laporanForm) {
                    laporanForm.addEventListener('input', scheduleUpdateProgress);
                    laporanForm.addEventListener('change', scheduleUpdateProgress);
                }

                $('.btn-next').click(function() {
                    let nextStepId = $(this).data('next');
                    let nextIndex = parseInt(nextStepId.split('-')[1]);

                    currentStepIndex = nextIndex;
                    showStep(currentStepIndex);
                });

                $('.btn-save-draft').click(function(e) {
                    e.preventDefault();
                    let form = document.getElementById('laporan-kegiatan-form');
                    let judulInput = document.querySelector('input[name="judul_kegiatan"]');

                    if (judulInput && !judulInput.value.trim()) {
                        alert('Mohon isi Nama Kegiatan terlebih dahulu untuk menyimpan sebagai draft.');
                        showStep(1);
                        judulInput.focus();
                        return false;
                    }

                    // Sinkronkan konten summernote ke textarea
                    $('.summernote-editor').each(function() {
                        $(this).val($(this).summernote('code'));
                    });

                    // Periksa total ukuran file yang akan diunggah
                    let totalBytes = 0;
                    for (let k in fileBuffers) {
                        if (fileBuffers[k]) fileBuffers[k].forEach(f => totalBytes += (f.size || 0));
                    }
                    if (totalBytes > 25 * 1024 * 1024) {
                        const totalMB = (totalBytes / (1024 * 1024)).toFixed(1);
                        if (!confirm(
                                `Perhatian: Total ukuran seluruh file yang diunggah adalah ${totalMB} MB. Jika kapasitas upload server hosting terbatas, penyimpanan draft dapat gagal. Tetap lanjutkan?`
                            )) {
                            return false;
                        }
                    }

                    $('#form-action').val('draft');
                    if (form) {
                        form.noValidate = true;
                        form.submit();
                    }
                });

                $('.btn-prev').click(function() {
                    let prevStepId = $(this).data('prev');
                    currentStepIndex = parseInt(prevStepId.split('-')[1]);
                    showStep(currentStepIndex);
                });

                $('#laporan-kegiatan-form').on('submit', function(e) {
                    const actionVal = $('#form-action').val();
                    if (actionVal === 'draft') return true;

                    // 1. Validasi field required dari Step 1 sampai Step 3
                    for (let step = 1; step <= totalSteps; step++) {
                        let stepEl = $('#step-' + step);
                        let emptyRequired = null;

                        // Periksa input / select / textarea standar
                        stepEl.find(
                                'input[required], select[required], textarea[required]:not(.summernote-editor)')
                            .each(function() {
                                if (!this.checkValidity()) {
                                    emptyRequired = this;
                                    return false; // break loop
                                }
                            });

                        if (emptyRequired) {
                            e.preventDefault();
                            showStep(step);
                            emptyRequired.reportValidity();
                            emptyRequired.focus();
                            return false;
                        }

                        // Periksa summernote-editor required
                        let emptySummernote = null;
                        let summernoteLabel = '';
                        stepEl.find('textarea.summernote-editor[required]').each(function() {
                            let $el = $(this);
                            let code = $el.summernote('code');
                            let cleanText = $('<div>').html(code).text().trim();
                            if (!cleanText || cleanText === '') {
                                emptySummernote = $el;
                                summernoteLabel = $el.closest('.mb-3, .mb-4').find('label.form-label')
                                    .first().text().replace('*', '').trim() || 'Kolom isian';
                                return false; // break loop
                            } else {
                                $el.val(code);
                            }
                        });

                        if (emptySummernote) {
                            e.preventDefault();
                            showStep(step);
                            alert('Mohon lengkapi ' + summernoteLabel + ' terlebih dahulu.');
                            emptySummernote.summernote('focus');
                            return false;
                        }
                    }

                    // 2. Validasi file lampiran wajib di Step 3
                    const isLangsung = document.querySelector('input[name="is_laporan_langsung"]');
                    const requiredFiles = [{
                        key: 'foto_kegiatan',
                        name: 'Foto Kegiatan',
                        inputId: 'fotoInput'
                    }];

                    if (!isLangsung) {
                        requiredFiles.push({
                            key: 'daftar_hadir',
                            name: 'Daftar Hadir',
                            inputId: 'daftarHadirInput'
                        }, {
                            key: 'materi',
                            name: 'Materi',
                            inputId: 'materiInput'
                        }, {
                            key: 'berita_acara',
                            name: 'Berita Acara',
                            inputId: 'beritaAcaraInput'
                        });
                    }

                    for (let req of requiredFiles) {
                        const hasBuffer = fileBuffers[req.key] && fileBuffers[req.key].length > 0;
                        const inputEl = document.getElementById(req.inputId);
                        const hasInput = inputEl && inputEl.files && inputEl.files.length > 0;
                        const hasExisting = $(this).find(`.existing-${req.key}-item:not(.deleted-item)`)
                            .length > 0;

                        if (!hasBuffer && !hasInput && !hasExisting) {
                            e.preventDefault();
                            alert(`Mohon unggah ${req.name} terlebih dahulu.`);
                            showStep(3);
                            $(`#${req.inputId}`).focus();
                            return false;
                        }
                    }

                    // 3. Periksa total ukuran file yang akan diunggah
                    let totalBytes = 0;
                    for (let k in fileBuffers) {
                        if (fileBuffers[k]) fileBuffers[k].forEach(f => totalBytes += (f.size || 0));
                    }
                    if (totalBytes > 25 * 1024 * 1024) {
                        const totalMB = (totalBytes / (1024 * 1024)).toFixed(1);
                        if (!confirm(
                                `Perhatian: Total ukuran seluruh file yang diunggah adalah ${totalMB} MB. Jika kapasitas upload server hosting terbatas, penyimpanan dapat gagal. Tetap lanjutkan?`
                            )) {
                            e.preventDefault();
                            return false;
                        }
                    }
                });

                showStep(currentStepIndex);

                // Auto-render existing HEIC photos if any
                if (typeof heic2any !== 'undefined') {
                    document.querySelectorAll('.existing-foto-item img').forEach(async (img) => {
                        if (img.src.match(/\.(heic|heif)$/i)) {
                            try {
                                const resp = await fetch(img.src);
                                if (!resp.ok) return;
                                const blob = await resp.blob();
                                const converted = await heic2any({
                                    blob: blob,
                                    toType: 'image/jpeg',
                                    quality: 0.85
                                });
                                const finalBlob = Array.isArray(converted) ? converted[0] : converted;
                                const objUrl = URL.createObjectURL(finalBlob);
                                img.src = objUrl;
                                if (img.parentElement && img.parentElement.tagName === 'A') {
                                    img.parentElement.href = objUrl;
                                }
                            } catch (e) {
                                console.error('Gagal render foto HEIC lama:', img.src, e);
                            }
                        }
                    });
                }

                // Helper kompresi gambar di sisi klien sebelum diupload ke server
                function compressImageFile(file, maxWidth = 1920, maxHeight = 1920, quality = 0.82) {
                    if (!file.type || !file.type.match(/^image\/(jpeg|jpg|png|webp)$/i)) {
                        return Promise.resolve(file);
                    }

                    return new Promise((resolve) => {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const img = new Image();
                            img.onload = function() {
                                let width = img.naturalWidth || img.width;
                                let height = img.naturalHeight || img.height;

                                // Jika file sudah <= 800KB dan dimensinya tidak melebihi 1920px, biarkan asli
                                if (file.size <= 800 * 1024 && width <= maxWidth && height <=
                                    maxHeight) {
                                    return resolve(file);
                                }

                                if (width > maxWidth || height > maxHeight) {
                                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                                    width = Math.round(width * ratio);
                                    height = Math.round(height * ratio);
                                }

                                const canvas = document.createElement('canvas');
                                canvas.width = width;
                                canvas.height = height;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, width, height);

                                canvas.toBlob(function(blob) {
                                    if (!blob || blob.size >= file.size) {
                                        return resolve(file);
                                    }
                                    const newName = file.name.replace(/\.[^.]+$/, '.jpg');
                                    const compressedFile = new File([blob], newName, {
                                        type: 'image/jpeg',
                                        lastModified: Date.now()
                                    });
                                    resolve(compressedFile);
                                }, 'image/jpeg', quality);
                            };
                            img.onerror = function() {
                                resolve(file);
                            };
                            img.src = e.target.result;
                        };
                        reader.onerror = function() {
                            resolve(file);
                        };
                        reader.readAsDataURL(file);
                    });
                }

                function isImageFile(file) {
                    if (!file) return false;
                    const nameLower = (file.name || '').toLowerCase();
                    const typeLower = (file.type || '').toLowerCase();
                    return typeLower.startsWith('image/') || nameLower.match(
                        /\.(jpg|jpeg|png|webp|gif|bmp|heic|heif)$/i);
                }

                async function handleFileUpload(fieldName, inputElement, isImage) {
                    const rawFiles = Array.from(inputElement.files);
                    if (!rawFiles || rawFiles.length === 0) return;

                    const config = fieldConfigs[fieldName] || {
                        maxFiles: 10,
                        maxSize: 50 * 1024 * 1024,
                        sizeLabel: '50MB'
                    };
                    const currentBuffer = fileBuffers[fieldName];

                    // Count existing files if editing
                    const existingCount = $(inputElement).closest('.mb-4').find(
                            '.existing-foto-item:not(.deleted-item), .existing-dokumen-item:not(.deleted-item)')
                        .length;

                    if (existingCount + currentBuffer.length + rawFiles.length > config.maxFiles) {
                        alert(
                            `Maksimal ${config.maxFiles} file. Saat ini ada ${existingCount + currentBuffer.length} file.`
                        );
                        syncInputAndRender(fieldName, inputElement, isImage);
                        return;
                    }

                    let filesToProcess = [];
                    const hasImages = rawFiles.some(f => isImageFile(f));

                    // Optimasi khusus gambar (HEIC conversion + client-side compression)
                    if (hasImages) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Mengoptimalkan File...',
                                html: `Sedang memproses & mengompresi file foto/gambar agar ukuran efisien dan upload lancar.<br><small class="text-muted">Proses berlangsung otomatis di browser...</small>`,
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                        }

                        for (let file of rawFiles) {
                            let currentFile = file;

                            if (isImageFile(currentFile)) {
                                const nameLower = currentFile.name.toLowerCase();

                                // 1. Konversi format HEIC/HEIF jika berasal dari iPhone
                                if (nameLower.endsWith('.heic') || nameLower.endsWith('.heif') || currentFile
                                    .type ===
                                    'image/heic' || currentFile.type === 'image/heif') {
                                    try {
                                        if (typeof heic2any !== 'undefined') {
                                            const convertedBlob = await heic2any({
                                                blob: currentFile,
                                                toType: 'image/jpeg',
                                                quality: 0.85
                                            });
                                            const blob = Array.isArray(convertedBlob) ? convertedBlob[0] :
                                                convertedBlob;
                                            const newName = currentFile.name.replace(/\.(heic|heif)$/i, '.jpg');
                                            currentFile = new File([blob], newName, {
                                                type: 'image/jpeg',
                                                lastModified: currentFile.lastModified || Date.now()
                                            });
                                        }
                                    } catch (err) {
                                        console.error('Konversi HEIC gagal, gunakan file asli:', currentFile.name,
                                            err);
                                    }
                                }

                                // 2. Kompresi & proporsional resize gambar di browser
                                try {
                                    currentFile = await compressImageFile(currentFile);
                                } catch (err) {
                                    console.error('Kompresi foto gagal:', currentFile.name, err);
                                }
                            }

                            filesToProcess.push(currentFile);
                        }

                        if (typeof Swal !== 'undefined') {
                            Swal.close();
                        }
                    } else {
                        filesToProcess = rawFiles;
                    }

                    filesToProcess.forEach(file => {
                        if (file.size > config.maxSize) {
                            alert(
                                `File "${file.name}" terlalu besar. Maksimal ukuran ${config.sizeLabel}/file.`
                            );
                            return;
                        }

                        if (!currentBuffer.some(f => f.name === file.name && f.size === file.size)) {
                            currentBuffer.push(file);
                        }
                    });

                    syncInputAndRender(fieldName, inputElement, isImage);
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                }

                window.removeFileFromBuffer = function(fieldName, index) {
                    fileBuffers[fieldName].splice(index, 1);
                    const inputElement = document.getElementById(inputIdMap[fieldName]);
                    if (inputElement) {
                        syncInputAndRender(fieldName, inputElement, fieldName === 'foto_kegiatan');
                    }
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                };

                function syncInputAndRender(fieldName, inputElement, isImage) {
                    const dt = new DataTransfer();
                    fileBuffers[fieldName].forEach(file => dt.items.add(file));
                    inputElement.files = dt.files;

                    const previewContainer = document.getElementById('preview-' + fieldName);
                    if (!previewContainer) return;
                    previewContainer.innerHTML = '';

                    if (isImage) {
                        fileBuffers[fieldName].forEach((file, idx) => {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'position-relative preview-img-wrapper mr-2 mb-2';
                                wrapper.style.display = 'inline-block';
                                wrapper.innerHTML = `
                                    <img src="${e.target.result}" style="max-width:110px; max-height:85px; object-fit:cover; border-radius:6px; border:1px solid #ddd; box-shadow:0 2px 4px rgba(0,0,0,0.1);" title="${file.name}">
                                    <button type="button" class="btn btn-sm btn-danger position-absolute shadow"
                                            style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                            onclick="removeFileFromBuffer('${fieldName}', ${idx})" title="Hapus foto ini">
                                        <i class="fas fa-times" style="font-size:11px;"></i>
                                    </button>
                                `;
                                previewContainer.appendChild(wrapper);
                            };
                            reader.readAsDataURL(file);
                        });
                    } else {
                        fileBuffers[fieldName].forEach((file, idx) => {
                            let icon = 'fa-file-alt text-secondary';
                            const nameLower = file.name.toLowerCase();
                            if (nameLower.endsWith('.pdf')) icon = 'fa-file-pdf text-danger';
                            else if (nameLower.endsWith('.doc') || nameLower.endsWith('.docx')) icon =
                                'fa-file-word text-primary';
                            else if (nameLower.endsWith('.xls') || nameLower.endsWith('.xlsx') || nameLower
                                .endsWith('.csv')) icon = 'fa-file-excel text-success';
                            else if (nameLower.endsWith('.ppt') || nameLower.endsWith('.pptx')) icon =
                                'fa-file-powerpoint text-warning';
                            else if (nameLower.endsWith('.zip') || nameLower.endsWith('.rar') || nameLower
                                .endsWith('.7z')) icon = 'fa-file-archive text-info';
                            else if (nameLower.match(/\.(jpg|jpeg|png|webp|gif|bmp)$/)) icon =
                                'fa-file-image text-purple';

                            const div = document.createElement('div');
                            div.className =
                                'preview-file-item position-relative p-2 mb-2 border rounded bg-white shadow-sm';
                            div.style.paddingRight = '25px';
                            div.innerHTML = `
                                <div class="d-flex align-items-center text-truncate mr-2" style="max-width: 90%;">
                                    <i class="fas ${icon} mr-2" style="font-size:1.2rem;"></i>
                                    <div class="text-truncate">
                                        <div class="text-truncate font-weight-bold" style="font-size:0.85rem;" title="${file.name}">${file.name}</div>
                                        <small class="text-muted">${(file.size / 1024).toFixed(1)} KB</small>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-danger position-absolute shadow"
                                        style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                        onclick="removeFileFromBuffer('${fieldName}', ${idx})" title="Hapus file ini">
                                    <i class="fas fa-times text-white" style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                                </button>
                            `;
                            previewContainer.appendChild(div);
                        });
                    }

                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                }

                $('.custom-img-input').on('change', async function() {
                    const fieldName = $(this).attr('name').replace('[]', '');
                    await handleFileUpload(fieldName, this, true);
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                });

                $('.custom-doc-input').on('change', async function() {
                    const fieldName = $(this).attr('name').replace('[]', '');
                    await handleFileUpload(fieldName, this, false);
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                });
            });

            // Wait for jQuery & Initialize Summernote

            $('.btn-delete-existing-foto').click(function(e) {
                e.preventDefault();
                if (confirm('Hapus foto ini? File akan terhapus saat Anda menekan tombol simpan.')) {
                    const path = $(this).data('path');
                    // Insert hidden input
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'remove_foto_kegiatan[]',
                        value: path
                    }).appendTo('form');

                    const $item = $(this).closest('.existing-foto-item');
                    $item.addClass('deleted-item').fadeOut(300, function() {
                        $(this).remove();
                        if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                    });
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                }
            });

            $('.btn-delete-existing-dokumen').click(function(e) {
                e.preventDefault();
                if (confirm('Hapus dokumen ini? File akan terhapus saat Anda menekan tombol simpan.')) {
                    const path = $(this).data('path');
                    const field = $(this).data('field');
                    let inputName = 'remove_daftar_hadir[]';
                    if (field) {
                        inputName = `remove_${field}[]`;
                    } else if (path.includes('notulen')) {
                        inputName = 'remove_notulen[]';
                    } else if (path.includes('materi')) {
                        inputName = 'remove_materi[]';
                    } else if (path.includes('berita_acara')) {
                        inputName = 'remove_berita_acara[]';
                    }

                    $('<input>').attr({
                        type: 'hidden',
                        name: inputName,
                        value: path
                    }).appendTo('form');

                    const $item = $(this).closest('.existing-dokumen-item');
                    $item.addClass('deleted-item').fadeOut(300, function() {
                        $(this).remove();
                        if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                    });
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                }
            });

            // Inisialisasi Summernote Editor
            function initializeSummernoteEditors() {
                function setupEditors() {
                    $('.summernote-editor').each(function() {
                        var $el = $(this);
                        // Hancurkan instance lama jika sudah terlanjur diinisialisasi dengan konfigurasi default
                        if ($el.next().hasClass('note-editor') || $el.data('summernote')) {
                            try {
                                $el.summernote('destroy');
                            } catch (e) {}
                        }

                        $el.summernote({
                            placeholder: $el.attr('placeholder') || 'Masukkan isian...',
                            toolbar: [
                                ['style', ['style']],
                                ['font', ['bold', 'underline', 'clear']],
                                ['fontname', ['fontname']],
                                ['color', ['color']],
                                ['para', ['ul', 'ol', 'paragraph']]
                            ],
                            height: 120,
                            callbacks: {
                                onInit: function() {
                                    var $target = $(this);
                                    if ($target.summernote('isEmpty') || $target.val().trim() ===
                                        '<p><br></p>' || $target.val().trim() === '') {
                                        $target.summernote('empty');
                                    }
                                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                                },
                                onChange: function() {
                                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                                },
                                onBlur: function() {
                                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                                }
                            }
                        });
                    });
                }

                if (typeof $ !== 'undefined' && typeof $.fn.summernote !== 'undefined') {
                    setupEditors();
                } else if (typeof $ !== 'undefined') {
                    $.getScript('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js', function() {
                        setupEditors();
                    });
                } else {
                    setTimeout(initializeSummernoteEditors, 100);
                }
            }

            if (typeof $ !== 'undefined') {
                $(document).ready(initializeSummernoteEditors);
            } else {
                initializeSummernoteEditors();
            }
        </script>

        @if ($laporanKegiatan->isDarurat())
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const mapContainer = document.getElementById('map-laporan-langsung');
                    if (!mapContainer) return;

                    let defaultLat = {{ $laporanKegiatan->lat ?: -1.8465 }};
                    let defaultLng = {{ $laporanKegiatan->lng ?: 109.9714 }};

                    window.mapLaporan = L.map('map-laporan-langsung', {
                        minZoom: 2,
                        maxZoom: 20,
                        worldCopyJump: true
                    }).setView([defaultLat, defaultLng],
                        {{ $laporanKegiatan->lat && $laporanKegiatan->lng ? 15 : 12 }});

                    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        minZoom: 2,
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    });

                    const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                        minZoom: 2,
                        maxZoom: 20,
                        attribution: '&copy; Google Maps'
                    });

                    osmLayer.addTo(window.mapLaporan);

                    const baseMaps = {
                        "Peta Standar": osmLayer,
                        "Satelit": googleHybrid
                    };
                    L.control.layers(baseMaps, null, {
                        position: 'topright'
                    }).addTo(window.mapLaporan);

                    let pickMarker = null;

                    function updateLatLngInputs(lat, lng) {
                        const latInput = document.getElementById('location_lat');
                        const lngInput = document.getElementById('location_lng');
                        if (latInput) latInput.value = lat.toFixed(6);
                        if (lngInput) lngInput.value = lng.toFixed(6);
                        if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                    }

                    function createOrMoveMarker(latlng, autoCenter = false) {
                        if (pickMarker) {
                            pickMarker.setLatLng(latlng);
                        } else {
                            pickMarker = L.marker(latlng, {
                                draggable: true
                            }).addTo(window.mapLaporan);
                            pickMarker.on('dragend', function(e) {
                                const pos = e.target.getLatLng();
                                updateLatLngInputs(pos.lat, pos.lng);
                            });
                        }
                        if (autoCenter) {
                            window.mapLaporan.setView(latlng, 15);
                        }
                        updateLatLngInputs(latlng.lat, latlng.lng);
                    }

                    function showLocationToast(icon, title) {
                        if (typeof Swal !== 'undefined') {
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true
                            });
                            Toast.fire({
                                icon: icon,
                                title: title
                            });
                        }
                    }

                    function getUserLocation(isUserClick = false) {
                        const locateIcon = document.getElementById('locate-icon');
                        if (locateIcon) {
                            locateIcon.className = 'fas fa-spinner fa-spin text-primary';
                        }

                        function resetIcon() {
                            const icon = document.getElementById('locate-icon');
                            if (icon) {
                                icon.className = 'fas fa-map-marker-alt text-danger';
                            }
                        }

                        if (!navigator.geolocation) {
                            resetIcon();
                            if (isUserClick) {
                                showLocationToast('warning', 'Browser Anda tidak mendukung deteksi lokasi GPS.');
                            }
                            return;
                        }

                        navigator.geolocation.getCurrentPosition(
                            function(position) {
                                const userLatLng = {
                                    lat: position.coords.latitude,
                                    lng: position.coords.longitude
                                };
                                createOrMoveMarker(userLatLng, true);
                                resetIcon();

                                if (isUserClick) {
                                    showLocationToast('success', 'Lokasi Anda berhasil ditemukan!');
                                }
                            },
                            function(error) {
                                resetIcon();
                                if (isUserClick) {
                                    let msg =
                                        'Tidak dapat mendeteksi sinyal GPS perangkat. Silakan klik langsung pada peta atau gunakan kotak pencarian.';
                                    if (error.code === error.PERMISSION_DENIED) {
                                        msg =
                                            'Izin akses lokasi di browser ditolak. Mohon izinkan akses lokasi pada setelan browser Anda.';
                                    }
                                    showLocationToast('warning', msg);
                                }
                            }, {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 30000
                            }
                        );
                    }

                    const LocationControl = L.Control.extend({
                        options: {
                            position: 'topleft'
                        },
                        onAdd: function(map) {
                            const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                            const btn = L.DomUtil.create('a', 'leaflet-control-locate', container);
                            btn.id = 'btn-locate-user';
                            btn.href = '#';
                            btn.title = 'Gunakan lokasi saya';
                            btn.setAttribute('role', 'button');
                            btn.setAttribute('aria-label', 'Gunakan lokasi saya');
                            btn.style.width = '30px';
                            btn.style.height = '30px';
                            btn.style.lineHeight = '30px';
                            btn.style.textAlign = 'center';
                            btn.style.display = 'block';
                            btn.style.cursor = 'pointer';
                            btn.innerHTML =
                                '<i class="fas fa-map-marker-alt text-danger" id="locate-icon" style="font-size: 15px;"></i><span class="locate-tooltip">Gunakan lokasi saya</span>';

                            L.DomEvent.disableClickPropagation(container);
                            L.DomEvent.on(btn, 'click', function(e) {
                                L.DomEvent.preventDefault(e);
                                getUserLocation(true);
                            });

                            return container;
                        }
                    });
                    window.mapLaporan.addControl(new LocationControl());

                    let oldLat = document.getElementById('location_lat')?.value;
                    let oldLng = document.getElementById('location_lng')?.value;
                    if (oldLat && oldLng) {
                        let oldLatLng = {
                            lat: parseFloat(oldLat),
                            lng: parseFloat(oldLng)
                        };
                        window.mapLaporan.setView(oldLatLng, 15);
                        createOrMoveMarker(oldLatLng);
                    } else {
                        getUserLocation(false);
                    }

                    window.mapLaporan.on('click', function(e) {
                        createOrMoveMarker(e.latlng);
                    });

                    L.Control.geocoder({
                            geocoder: L.Control.Geocoder.arcgis(),
                            defaultMarkGeocode: false,
                            placeholder: "Cari desa, pulau, pantai...",
                        })
                        .on('markgeocode', function(e) {
                            const center = e.geocode.center;
                            window.mapLaporan.fitBounds(e.geocode.bbox);
                            createOrMoveMarker(center);
                        })
                        .addTo(window.mapLaporan);

                    setTimeout(function() {
                        if (window.mapLaporan) window.mapLaporan.invalidateSize();
                    }, 350);
                });
            </script>
        @endif
    @endpush
@endsection
