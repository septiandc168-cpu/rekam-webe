@extends('layouts.adminlte')

@section('content_title', 'Edit Rencana Kegiatan')

@section('content')
    <div class="container text-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Form Rencana Kegiatan</h5>
        </div>

        <form id="rencana-kegiatan-form"
            action="{{ route('rencana_kegiatan.update', $rencana_kegiatan->uuid ?? $rencana_kegiatan->id) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" id="form-action"
                value="{{ in_array($rencana_kegiatan->status, ['draft', 'revisi']) ? 'diajukan' : 'simpan' }}">
            <!-- ALERT ERROR VALIDASI -->
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Gagal Menyimpan!</strong> Silakan periksa
                    kembali isian form Anda.
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if (!empty($rencana_kegiatan->keterangan_status))
                @php
                    $st = $rencana_kegiatan->status;
                    $theme = match ($st) {
                        'disetujui' => [
                            'bg' => '#f3faf7',
                            'border' => '#0e9f6e',
                            'icon' => 'fa-check-circle',
                            'iconBg' => 'bg-success text-white',
                            'title' => 'Rencana Disetujui',
                            'badge' => 'Catatan Persetujuan',
                            'badgeClass' => 'bg-success text-white',
                            'borderColor' => '#bcf0da',
                            'desc' => 'Rencana kegiatan telah disetujui oleh admin.',
                        ],
                        'selesai' => [
                            'bg' => '#f0fdf4',
                            'border' => '#22c55e',
                            'icon' => 'fa-check-circle',
                            'iconBg' => 'bg-success text-white',
                            'title' => 'Kegiatan Selesai',
                            'badge' => 'Catatan Verifikasi',
                            'badgeClass' => 'bg-success text-white',
                            'borderColor' => '#bbf7d0',
                            'desc' => 'Kegiatan telah diverifikasi dan selesai.',
                        ],
                        'ditolak' => [
                            'bg' => '#fdf2f2',
                            'border' => '#e02424',
                            'icon' => 'fa-times-circle',
                            'iconBg' => 'bg-danger text-white',
                            'title' => 'Rencana Ditolak',
                            'badge' => 'Catatan Penolakan',
                            'badgeClass' => 'bg-danger text-white',
                            'borderColor' => '#fbd5d5',
                            'desc' => 'Rencana kegiatan ini ditolak oleh admin dengan catatan berikut.',
                        ],
                        'revisi' => [
                            'bg' => '#fff8e6',
                            'border' => '#ffc107',
                            'icon' => 'fa-exclamation-triangle',
                            'iconBg' => 'bg-warning text-dark',
                            'title' => 'Rencana Perlu Revisi',
                            'badge' => 'Catatan dari Admin',
                            'badgeClass' => 'bg-warning text-dark',
                            'borderColor' => '#ffe8a1',
                            'desc' =>
                                'Silakan lakukan perbaikan pada rencana kegiatan ini sesuai catatan berikut sebelum diajukan kembali.',
                        ],
                        default => [
                            'bg' => '#f0f4f8',
                            'border' => '#17a2b8',
                            'icon' => 'fa-info-circle',
                            'iconBg' => 'bg-info text-white',
                            'title' => 'Catatan Status',
                            'badge' => 'Informasi',
                            'badgeClass' => 'bg-info text-white',
                            'borderColor' => '#bee5eb',
                            'desc' => 'Catatan status terkait rencana kegiatan ini.',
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
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 0.95rem;">
                                    {{ $theme['title'] }}</h6>
                                <span class="badge {{ $theme['badgeClass'] }} font-weight-bold"
                                    style="font-size: 0.75rem;">{{ $theme['badge'] }}</span>
                            </div>
                            <p class="text-muted mb-0 mt-1" style="font-size: 0.88rem;">
                                {{ $theme['desc'] }}
                            </p>
                            <div class="mt-2 p-2 rounded bg-white border"
                                style="border-color: {{ $theme['borderColor'] }} !important;">
                                <strong class="d-block text-dark mb-1" style="font-size: 0.8rem;">
                                    <i class="fas fa-comment-dots mr-1" style="color: {{ $theme['border'] }};"></i>
                                    Catatan:
                                </strong>
                                <div class="text-dark" style="font-size: 0.88rem; line-height: 1.5;">
                                    {!! nl2br(e($rencana_kegiatan->keterangan_status)) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- WIZARD PROGRESS BAR -->
            <div class="row mb-5 mt-2">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center position-relative wizard-steps-row">
                        <div class="progress position-absolute"
                            style="height: 4px; top: 20px; left: 10%; right: 10%; z-index: 1;">
                            <div class="progress-bar bg-success" id="wizard-progress" role="progressbar" style="width: 0%;"
                                aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="step-indicator active text-center position-relative"
                            style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-1">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                                style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">1</div>
                            <span class="fw-bold d-block step-text text-primary">Detail Kegiatan</span>
                        </div>
                        <div class="step-indicator text-center position-relative"
                            style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-2">
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                                style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">2</div>
                            <span class="fw-bold text-muted d-block step-text">Waktu & Lokasi</span>
                        </div>
                        <div class="step-indicator text-center position-relative"
                            style="z-index: 2; width: 33%; cursor: pointer;" id="indicator-3">
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle"
                                style="width: 40px; height: 40px; border: 4px solid #fff; font-weight: bold;">3</div>
                            <span class="fw-bold text-muted d-block step-text">Dokumen Pendukung</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 1: Detail Kegiatan -->
            <div class="wizard-step" id="step-1">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark"><i class="fas fa-info-circle mr-1"></i> Informasi Dasar
                            Kegiatan</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_kegiatan" class="form-control"
                                    placeholder="Masukkan nama kegiatan..."
                                    value="{{ old('nama_kegiatan', $rencana_kegiatan->nama_kegiatan) }}" required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tuliskan nama
                                    kegiatan yang jelas dan spesifik agar mudah diidentifikasi oleh Admin.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estimasi Jumlah Peserta <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="estimasi_peserta" class="form-control" min="0"
                                    placeholder="Masukkan estimasi jumlah peserta..."
                                    value="{{ old('estimasi_peserta', $rencana_kegiatan->estimasi_peserta) }}" required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Perkiraan
                                    jumlah peserta yang akan hadir dalam kegiatan.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Penanggung Jawab <span class="text-danger">*</span></label>
                                <input type="text" name="penanggung_jawab" class="form-control"
                                    placeholder="Masukkan nama penanggung jawab..."
                                    value="{{ old('penanggung_jawab', $rencana_kegiatan->penanggung_jawab) }}" required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Nama
                                    individu yang bertanggung jawab atas pelaksanaan kegiatan ini.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kelompok / Komunitas Pelaksana <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="kelompok" class="form-control"
                                    placeholder="Masukkan nama kelompok / komunitas pelaksana..."
                                    value="{{ old('kelompok', $rencana_kegiatan->kelompok) }}" required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Nama
                                    kelompok, komunitas, atau lembaga yang bertanggung jawab melaksanakan kegiatan.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Kegiatan <span class="text-danger">*</span></label>
                                <select name="jenis_kegiatan" class="form-select" id="jenis_kegiatan_select" required>
                                    <option value="">-- Pilih Jenis Kegiatan --</option>
                                    @foreach (\App\Models\RencanaKegiatan::getJenisKegiatanOptions() as $value => $label)
                                        <option value="{{ $value }}"
                                            {{ old('jenis_kegiatan', $rencana_kegiatan->jenis_kegiatan) == $value ? 'selected' : '' }}>
                                            {{ $label }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Pilih
                                    kategori yang paling sesuai dengan kegiatan yang akan dilaksanakan.</small>
                            </div>
                            <div class="col-md-6 mb-3" id="jenis_kegiatan_lainnya_row"
                                style="display: {{ old('jenis_kegiatan', $rencana_kegiatan->jenis_kegiatan) === 'lainnya' ? 'block' : 'none' }};">
                                <label class="form-label">Deskripsi Jenis Kegiatan Lainnya <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="jenis_kegiatan_lainnya" class="form-control"
                                    placeholder="Masukkan jenis kegiatan lainnya..."
                                    value="{{ old('jenis_kegiatan_lainnya', $rencana_kegiatan->jenis_kegiatan_lainnya) }}">
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                    secara singkat jenis kegiatan yang tidak tercantum dalam daftar pilihan.</small>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Deskripsi Kegiatan <span class="text-danger">*</span></label>
                                <textarea name="deskripsi" class="form-control summernote-editor" id="summernote-deskripsi" rows="3"
                                    placeholder="Masukkan deskripsi kegiatan...">{!! old('deskripsi', $rencana_kegiatan->deskripsi) !!}</textarea>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jelaskan
                                    gambaran umum kegiatan: apa yang dilakukan, di mana, dan bagaimana
                                    pelaksanaannya.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tujuan Kegiatan <span class="text-danger">*</span></label>
                                <textarea name="tujuan" class="form-control summernote-editor" id="summernote-tujuan" rows="2"
                                    placeholder="Masukkan tujuan kegiatan...">{!! old('tujuan', $rencana_kegiatan->tujuan) !!}</textarea>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Sebutkan
                                    tujuan utama kegiatan secara jelas. Gunakan format poin jika lebih dari satu
                                    tujuan.</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white clearfix wizard-card-footer">
                        <a href="{{ route('rencana_kegiatan.show', $rencana_kegiatan) }}"
                            class="btn btn-secondary text-white float-left"><i class="fas fa-times mr-1"></i> Batal</a>
                        <div class="float-right d-flex">
                            @if (in_array($rencana_kegiatan->status, ['draft', 'revisi']))
                                <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft"><i
                                        class="fas fa-save mr-1"></i> Simpan Draft</button>
                            @endif
                            <button type="button" class="btn bg-navy text-white btn-next" data-next="step-2">Selanjutnya
                                <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 2: Waktu & Lokasi -->
            <div class="wizard-step" id="step-2" style="display: none;">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark"><i class="fas fa-calendar-alt mr-1"></i> Waktu
                            Pelaksanaan</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control"
                                    value="{{ old('tanggal_mulai', $rencana_kegiatan->tanggal_mulai ? \Carbon\Carbon::parse($rencana_kegiatan->tanggal_mulai)->format('Y-m-d') : '') }}"
                                    required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tanggal
                                    pertama kegiatan dimulai.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control"
                                    value="{{ old('tanggal_selesai', $rencana_kegiatan->tanggal_selesai ? \Carbon\Carbon::parse($rencana_kegiatan->tanggal_selesai)->format('Y-m-d') : '') }}"
                                    required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tanggal
                                    terakhir kegiatan berlangsung. Jika hanya 1 hari, isi sama dengan tanggal mulai.</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Waktu Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="waktu_mulai" class="form-control"
                                    value="{{ old('waktu_mulai', $rencana_kegiatan->waktu_mulai ? \Carbon\Carbon::parse($rencana_kegiatan->waktu_mulai)->format('H:i') : '') }}"
                                    required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Jam kegiatan
                                    dimulai (format 24 jam, contoh: 08:00).</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Waktu Selesai <span class="text-danger">*</span></label>
                                <input type="time" name="waktu_selesai" class="form-control"
                                    value="{{ old('waktu_selesai', $rencana_kegiatan->waktu_selesai ? \Carbon\Carbon::parse($rencana_kegiatan->waktu_selesai)->format('H:i') : '') }}"
                                    required>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Perkiraan
                                    jam kegiatan selesai (format 24 jam, contoh: 16:00).</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark"><i class="fas fa-map-marker-alt mr-1"></i> Lokasi
                            Kegiatan</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Desa / Wilayah <span class="text-danger">*</span></label>
                            <input type="text" id="lokasi" name="desa" class="form-control bg-white"
                                placeholder="Masukkan nama desa / wilayah..."
                                value="{{ old('desa', $rencana_kegiatan->desa) }}" required>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Tuliskan nama desa atau
                                wilayah tempat kegiatan akan dilaksanakan.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Koordinat Lokasi <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="location_lat" name="lat" class="form-control"
                                    placeholder="Latitude" value="{{ old('lat', $rencana_kegiatan->lat) }}" readonly
                                    required>
                                <input type="text" id="location_lng" name="lng" class="form-control"
                                    placeholder="Longitude" value="{{ old('lng', $rencana_kegiatan->lng) }}" readonly
                                    required>
                            </div>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Klik langsung pada peta atau
                                gunakan kotak pencarian untuk menentukan titik lokasi kegiatan secara akurat.</small>
                        </div>
                        <div class="mb-3" id="map-create"
                            style="width:100%; height:400px; border:1px solid #ddd; border-radius:4px;"></div>
                    </div>
                    <div class="card-footer bg-white clearfix wizard-card-footer">
                        <button type="button" class="btn btn-secondary text-white btn-prev float-left"
                            data-prev="step-1"><i class="fas fa-arrow-left mr-1"></i> Sebelumnya</button>
                        <div class="float-right d-flex">
                            @if (in_array($rencana_kegiatan->status, ['draft', 'revisi']))
                                <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft"><i
                                        class="fas fa-save mr-1"></i> Simpan Draft</button>
                            @endif
                            <button type="button" class="btn bg-navy text-white btn-next" data-next="step-3">Selanjutnya
                                <i class="fas fa-arrow-right ml-1"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 3: Kebutuhan & Dokumen -->
            <div class="wizard-step" id="step-3" style="display: none;">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark"><i class="fas fa-list-alt mr-1"></i> Rincian Kebutuhan &
                            Anggaran</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark mb-1">Rincian Kebutuhan <span
                                    class="text-danger">*</span></label>
                            <textarea name="rincian_kebutuhan" id="summernote-rincian" class="form-control summernote-editor" rows="4"
                                placeholder="Tuliskan rincian kebutuhan kegiatan..." required>{!! old('rincian_kebutuhan', $rencana_kegiatan->rincian_kebutuhan) !!}</textarea>
                            <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tuliskan rincian
                                kebutuhan kegiatan seperti barang/alat, sewa, konsumsi, atau rincian anggaran yang
                                dibutuhkan. Jika rincian kebutuhan sudah tertera pada file atau in-kind, cukup tuliskan
                                keterangan singkat (contoh: "Tertera pada file" atau "In-kind").</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark mb-1">File Anggaran Kegiatan <span
                                    class="text-danger">*</span></label>
                            @if ($rencana_kegiatan->anggaran_kegiatan)
                                @php
                                    $anggaran = is_string($rencana_kegiatan->anggaran_kegiatan)
                                        ? json_decode($rencana_kegiatan->anggaran_kegiatan, true)
                                        : $rencana_kegiatan->anggaran_kegiatan;
                                    $anggaranPath = is_array($anggaran) ? $anggaran['path'] ?? '' : $anggaran;
                                @endphp
                                @if ($anggaranPath)
                                    <div class="mb-2">
                                        <div class="d-inline-block position-relative mr-2 mb-2 existing-anggaran-item">
                                            <a href="/public/storage/app/{{ $anggaranPath }}" target="_blank"
                                                class="badge bg-navy text-white p-2"><i
                                                    class="fas fa-file-download mr-1"></i> Lihat File Saat Ini</a>
                                            <button type="button"
                                                class="btn btn-sm btn-danger position-absolute shadow btn-delete-existing-anggaran"
                                                data-path="{{ $anggaranPath }}"
                                                style="top:-5px; right:-5px; border-radius:50%; width:20px; height:20px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                                title="Hapus file anggaran ini">
                                                <i class="fas fa-times" style="font-size:10px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endif
                            <div class="custom-file mb-1">
                                <input type="file" id="anggaranKegiatanInput" name="anggaran_kegiatan"
                                    class="custom-file-input"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                    @if (!$rencana_kegiatan->anggaran_kegiatan) required @endif>
                                <label class="custom-file-label" for="anggaranKegiatanInput"
                                    id="anggaranKegiatanLabel">Pilih file anggaran...</label>
                            </div>
                            <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Unggah file
                                proposal/RAB/rincian anggaran kegiatan. Format dokumen (PDF, Word, Excel, ZIP) atau
                                gambar/foto hingga 50MB. Gambar akan otomatis dikompres.</small>
                            <div id="preview-anggaran" class="d-flex flex-column mt-2"></div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-white">
                        <h3 class="card-title fw-bold text-dark"><i class="fas fa-file-alt mr-1"></i> Media & Dokumen
                            Pendukung</h3>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Media Publikasi (Foto/Banner)</label>
                            @if ($rencana_kegiatan->foto)
                                @php
                                    $fotos = is_string($rencana_kegiatan->foto)
                                        ? json_decode($rencana_kegiatan->foto, true)
                                        : $rencana_kegiatan->foto;
                                @endphp
                                @if (is_array($fotos) && count($fotos) > 0)
                                    <div class="mb-2 d-flex flex-wrap">
                                        @foreach ($fotos as $idx => $foto)
                                            @php $fotoPath = is_array($foto) ? ($foto['path'] ?? '') : $foto; @endphp
                                            @if ($fotoPath)
                                                <div class="position-relative mr-2 mb-2 existing-foto-item">
                                                    <a href="/public/storage/app/{{ $fotoPath }}" target="_blank">
                                                        <img src="/public/storage/app/{{ $fotoPath }}"
                                                            style="width:100px; height:100px; object-fit:cover; border-radius:8px;"
                                                            class="border shadow-sm">
                                                    </a>
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger position-absolute shadow btn-delete-existing-foto"
                                                        data-path="{{ $fotoPath }}"
                                                        style="top:-5px; right:-5px; border-radius:50%; width:24px; height:24px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                                        title="Hapus foto ini">
                                                        <i class="fas fa-times" style="font-size:12px;"></i>
                                                    </button>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                            <div class="custom-file mb-1">
                                <input type="file" id="fotoInput" name="foto[]" class="custom-file-input"
                                    accept="image/*,.heic,.heif" multiple>
                                <label class="custom-file-label" for="fotoInput">Pilih file foto/banner...</label>
                            </div>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Unggah foto/banner terkait
                                kegiatan. Bebas format gambar & jumlah file, foto berukuran besar akan otomatis dikompres
                                oleh sistem.</small>
                            <div id="image-preview-container" class="row mt-2"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Dokumen Pendukung (Opsional)</label>
                            @if ($rencana_kegiatan->dokumen)
                                @php
                                    $dokumens = is_string($rencana_kegiatan->dokumen)
                                        ? json_decode($rencana_kegiatan->dokumen, true)
                                        : $rencana_kegiatan->dokumen;
                                @endphp
                                @if (is_array($dokumens) && count($dokumens) > 0)
                                    <div class="mb-2">
                                        @foreach ($dokumens as $idx => $dok)
                                            @php $dokPath = is_array($dok) ? ($dok['path'] ?? '') : $dok; @endphp
                                            @if ($dokPath)
                                                <div
                                                    class="d-inline-block position-relative mr-2 mb-2 existing-dokumen-item">
                                                    <a href="/public/storage/app/{{ $dokPath }}" target="_blank"
                                                        class="badge bg-navy text-white p-2"><i
                                                            class="fas fa-file-download mr-1"></i> Dokumen
                                                        {{ $idx + 1 }}</a>
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger position-absolute shadow btn-delete-existing-dokumen"
                                                        data-path="{{ $dokPath }}"
                                                        style="top:-5px; right:-5px; border-radius:50%; width:20px; height:20px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                                                        title="Hapus dokumen ini">
                                                        <i class="fas fa-times" style="font-size:10px;"></i>
                                                    </button>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                            <div class="custom-file mb-1">
                                <input type="file" id="dokumenInput" name="dokumen[]" class="custom-file-input"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.rtf,.zip,.rar,.7z,image/*,.heic,.heif"
                                    multiple>
                                <label class="custom-file-label" for="dokumenInput">Pilih file dokumen...</label>
                            </div>
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Lampirkan dokumen pendukung
                                seperti surat izin, proposal, jadwal, atau foto. Dokumen atau foto hingga 50MB/file.
                                Foto/gambar akan otomatis dikompres.</small>
                            <div id="preview-dokumen" class="d-flex flex-column mt-2"></div>
                        </div>
                    </div>
                    <div class="card-footer bg-white clearfix wizard-card-footer">
                        <button type="button" class="btn btn-secondary text-white btn-prev float-left"
                            data-prev="step-2"><i class="fas fa-arrow-left mr-1"></i> Sebelumnya</button>
                        <div class="float-right d-flex">
                            @if (in_array($rencana_kegiatan->status, ['draft', 'revisi']))
                                <button type="button" class="btn btn-secondary text-white mr-2 btn-save-draft"><i
                                        class="fas fa-save mr-1"></i> Simpan Draft</button>
                                <button type="submit" name="action" value="diajukan" class="btn bg-navy text-white"><i
                                        class="fas fa-paper-plane mr-1"></i> Kirim Rencana</button>
                            @else
                                <button type="submit" name="action" value="simpan"
                                    class="btn btn-secondary text-white mr-2"><i class="fas fa-save mr-1"></i> Simpan
                                    Perubahan</button>
                                @if (auth()->user()->role->role_name !== 'admin')
                                    <button type="submit" name="action" value="diajukan"
                                        class="btn bg-navy text-white"><i class="fas fa-paper-plane mr-1"></i> Ajukan
                                        Rencana</button>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        const fotoInput = document.getElementById('fotoInput');
        const preview = document.getElementById('image-preview-container');

        let filesBuffer = [];

        function isImageFile(file) {
            if (!file) return false;
            if (file.type && file.type.startsWith('image/')) return true;
            const nameLower = (file.name || '').toLowerCase();
            return /\.(jpe?g|png|gif|webp|bmp|heic|heif)$/i.test(nameLower);
        }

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
                        if (file.size <= 800 * 1024 && width <= maxWidth && height <= maxHeight) {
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
                            if (!blob || blob.size >= file.size) return resolve(file);
                            const newName = file.name.replace(/\.[^.]+$/, '.jpg');
                            resolve(new File([blob], newName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            }));
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = () => resolve(file);
                    img.src = e.target.result;
                };
                reader.onerror = () => resolve(file);
                reader.readAsDataURL(file);
            });
        }

        async function processFileIfImage(file) {
            if (!isImageFile(file)) return file;
            let currentFile = file;
            const nameLower = (currentFile.name || '').toLowerCase();
            if (nameLower.endsWith('.heic') || nameLower.endsWith('.heif') || currentFile.type === 'image/heic') {
                if (typeof heic2any !== 'undefined') {
                    try {
                        const convertedBlob = await heic2any({
                            blob: currentFile,
                            toType: 'image/jpeg',
                            quality: 0.85
                        });
                        const blob = Array.isArray(convertedBlob) ? convertedBlob[0] : convertedBlob;
                        currentFile = new File([blob], currentFile.name.replace(/\.(heic|heif)$/i, '.jpg'), {
                            type: 'image/jpeg'
                        });
                    } catch (e) {
                        console.warn('HEIC conversion failed:', e);
                    }
                }
            }
            try {
                currentFile = await compressImageFile(currentFile);
            } catch (e) {}
            return currentFile;
        }

        fotoInput.addEventListener('change', async function() {
            const rawFiles = Array.from(this.files);
            if (rawFiles.length === 0) return;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Memproses Foto...',
                    text: 'Mengompres foto yang diunggah...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            for (let file of rawFiles) {
                if (!isImageFile(file)) continue;

                let currentFile = await processFileIfImage(file);

                // Hindari duplikasi
                if (!filesBuffer.some(f => f.name === currentFile.name && f.size === currentFile.size)) {
                    filesBuffer.push(currentFile);
                }
            }

            if (typeof Swal !== 'undefined') {
                Swal.close();
            }

            renderPreview();
            syncInputFiles();
        });

        function renderPreview() {
            preview.innerHTML = '';

            filesBuffer.forEach((file, index) => {
                const reader = new FileReader();

                reader.onload = e => {
                    const div = document.createElement('div');
                    div.className = 'col-auto position-relative mb-2 mr-2';

                    div.innerHTML = `
                    <img src="${e.target.result}"
                         style="width:100px; height:100px; object-fit:cover; border-radius:8px;"
                         class="border shadow-sm">
                    <button type="button"
                            class="btn btn-sm btn-danger position-absolute shadow"
                            style="top:-5px; right:-5px; border-radius:50%; width:24px; height:24px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                            onclick="removeFoto(${index})">
                        <i class="fas fa-times" style="font-size:12px;"></i>
                    </button>
                `;

                    preview.appendChild(div);
                };

                reader.readAsDataURL(file);
            });
        }

        function removeFoto(index) {
            filesBuffer.splice(index, 1);
            renderPreview();
            syncInputFiles();
        }

        function syncInputFiles() {
            const dataTransfer = new DataTransfer();
            filesBuffer.forEach(file => dataTransfer.items.add(file));
            fotoInput.files = dataTransfer.files;
        }
    </script>

    <script>
        const dokumenInput = document.getElementById('dokumenInput');
        const previewDokumen = document.getElementById('preview-dokumen');

        let dokumenBuffer = [];

        dokumenInput.addEventListener('change', async function() {
            const maxSize = 50 * 1024 * 1024; // 50MB
            const rawFiles = Array.from(this.files);
            if (rawFiles.length === 0) return;

            const hasImage = rawFiles.some(f => isImageFile(f));
            if (hasImage && typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Memproses Dokumen...',
                    text: 'Mengompres gambar yang diunggah...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            for (let file of rawFiles) {
                // Validasi ukuran file
                if (file.size > maxSize) {
                    alert(`File ${file.name} melebihi batas 50MB.`);
                    continue;
                }

                let processedFile = await processFileIfImage(file);

                const exists = dokumenBuffer.some(
                    f => f.name === processedFile.name && f.size === processedFile.size
                );

                if (!exists) {
                    dokumenBuffer.push(processedFile);
                }
            }

            if (hasImage && typeof Swal !== 'undefined') {
                Swal.close();
            }

            syncDokumenInput();
            renderDokumenPreview();
        });

        function renderDokumenPreview() {
            previewDokumen.innerHTML = '';

            dokumenBuffer.forEach((file, index) => {
                let icon = 'fa-file-alt text-secondary';
                const nameLower = file.name.toLowerCase();
                if (nameLower.endsWith('.pdf')) icon = 'fa-file-pdf text-danger';
                else if (nameLower.endsWith('.doc') || nameLower.endsWith('.docx')) icon =
                    'fa-file-word text-primary';
                else if (nameLower.endsWith('.xls') || nameLower.endsWith('.xlsx') || nameLower.endsWith('.csv'))
                    icon = 'fa-file-excel text-success';
                else if (nameLower.endsWith('.ppt') || nameLower.endsWith('.pptx')) icon =
                    'fa-file-powerpoint text-warning';
                else if (nameLower.endsWith('.zip') || nameLower.endsWith('.rar') || nameLower.endsWith('.7z'))
                    icon = 'fa-file-archive text-info';
                else if (nameLower.match(/\.(jpe?g|png|webp|gif|bmp|heic|heif)$/i))
                    icon = 'fa-file-image text-primary';

                const div = document.createElement('div');
                div.className = 'preview-file-item position-relative p-2 mb-2 border rounded bg-white shadow-sm';
                div.style.paddingRight = '25px';
                div.innerHTML = `
                    <div class="d-flex align-items-center text-truncate mr-2" style="max-width: 90%;">
                        <i class="fas ${icon} mr-2" style="font-size:1.2rem;"></i>
                        <div class="text-truncate">
                            <div class="text-truncate font-weight-bold" style="font-size:0.85rem;" title="${file.name}">${file.name}</div>
                            <small class="text-muted">${(file.size/1024).toFixed(1)} KB</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-danger position-absolute shadow"
                            style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                            onclick="removeDokumen(${index})" title="Hapus file ini">
                        <i class="fas fa-times text-white" style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                    </button>
                `;

                previewDokumen.appendChild(div);
            });
        }

        function removeDokumen(index) {
            dokumenBuffer.splice(index, 1);
            syncDokumenInput();
            renderDokumenPreview();
        }

        function syncDokumenInput() {
            const dt = new DataTransfer();
            dokumenBuffer.forEach(file => dt.items.add(file));
            dokumenInput.files = dt.files;
        }

        // Handle anggaran kegiatan file upload
        const anggaranKegiatanInput = document.getElementById('anggaranKegiatanInput');
        const previewAnggaran = document.getElementById('preview-anggaran');
        let anggaranBuffer = [];

        anggaranKegiatanInput.addEventListener('change', async function() {
            const maxSize = 50 * 1024 * 1024; // 50MB

            if (this.files.length > 1) {
                alert('Maksimal 1 file anggaran kegiatan.');
                this.value = '';
                return;
            }

            const rawFiles = Array.from(this.files);
            if (rawFiles.length === 0) return;

            let file = rawFiles[0];
            if (file.size > maxSize) {
                alert('Ukuran file maksimal 50MB.');
                this.value = '';
                return;
            }

            if (isImageFile(file)) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Memproses File...',
                        text: 'Mengompres gambar file anggaran kegiatan...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                }
                file = await processFileIfImage(file);
                if (typeof Swal !== 'undefined') {
                    Swal.close();
                }
            }

            anggaranBuffer = [file];
            syncAnggaranInput();
            renderAnggaranPreview();
            if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
        });

        function syncAnggaranInput() {
            if (!anggaranKegiatanInput) return;
            const dt = new DataTransfer();
            anggaranBuffer.forEach(file => dt.items.add(file));
            anggaranKegiatanInput.files = dt.files;
            const label = document.getElementById('anggaranKegiatanLabel') || document.querySelector(
                'label[for="anggaranKegiatanInput"]');
            if (label && anggaranBuffer.length > 0) {
                label.innerText = anggaranBuffer[0].name;
            }
        }

        function renderAnggaranPreview() {
            if (!previewAnggaran) return;
            previewAnggaran.innerHTML = '';

            anggaranBuffer.forEach((file, index) => {
                let icon = 'fa-file-alt text-secondary';
                const nameLower = file.name.toLowerCase();
                if (nameLower.endsWith('.pdf')) icon = 'fa-file-pdf text-danger';
                else if (nameLower.endsWith('.doc') || nameLower.endsWith('.docx')) icon =
                    'fa-file-word text-primary';
                else if (nameLower.endsWith('.xls') || nameLower.endsWith('.xlsx') || nameLower.endsWith('.csv'))
                    icon = 'fa-file-excel text-success';
                else if (nameLower.endsWith('.ppt') || nameLower.endsWith('.pptx')) icon =
                    'fa-file-powerpoint text-warning';
                else if (nameLower.endsWith('.zip') || nameLower.endsWith('.rar') || nameLower.endsWith('.7z'))
                    icon = 'fa-file-archive text-info';
                else if (nameLower.match(/\.(jpe?g|png|webp|gif|bmp|heic|heif)$/i))
                    icon = 'fa-file-image text-primary';

                const div = document.createElement('div');
                div.className = 'preview-file-item position-relative p-2 mb-2 border rounded bg-white shadow-sm';
                div.style.paddingRight = '25px';
                div.innerHTML = `
                    <div class="d-flex align-items-center text-truncate mr-2" style="max-width: 90%;">
                        <i class="fas ${icon} mr-2" style="font-size:1.2rem;"></i>
                        <div class="text-truncate">
                            <div class="text-truncate font-weight-bold" style="font-size:0.85rem;" title="${file.name}">${file.name}</div>
                            <small class="text-muted">${(file.size/1024).toFixed(1)} KB</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-danger position-absolute shadow"
                            style="top:-6px; right:-6px; border-radius:50%; width:22px; height:22px; padding:0; display:flex; align-items:center; justify-content:center; z-index:10;"
                            onclick="removeAnggaran(${index})" title="Hapus file ini">
                        <i class="fas fa-times text-white" style="color:#ffffff !important; font-size:11px !important; line-height:1 !important; margin:0 !important;"></i>
                    </button>
                `;

                previewAnggaran.appendChild(div);
            });
        }

        function removeAnggaran(index) {
            anggaranBuffer = [];
            syncAnggaranInput();
            renderAnggaranPreview();
            const label = document.getElementById('anggaranKegiatanLabel') || document.querySelector(
                'label[for="anggaranKegiatanInput"]');
            if (label) {
                label.innerText = 'Pilih file anggaran...';
            }
            if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
        }
    </script>

    <script>
        // Toggle jenis kegiatan lainnya field
        document.addEventListener('DOMContentLoaded', function() {
            const jenisKegiatanSelect = document.querySelector('select[name="jenis_kegiatan"]');
            if (jenisKegiatanSelect) {
                jenisKegiatanSelect.addEventListener('change', function() {
                    const jenisKegiatanLainnyaRow = document.getElementById('jenis_kegiatan_lainnya_row');
                    const jenisKegiatanLainnyaInput = document.querySelector(
                        'input[name="jenis_kegiatan_lainnya"]');

                    if (this.value === 'lainnya') {
                        jenisKegiatanLainnyaRow.style.display = 'block';
                        jenisKegiatanLainnyaInput.required = true;
                    } else {
                        jenisKegiatanLainnyaRow.style.display = 'none';
                        jenisKegiatanLainnyaInput.required = false;
                        jenisKegiatanLainnyaInput.value = '';
                    }
                });
            }
        });
    </script>

    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
        <style>
            #map-create {
                background: #f7fafc;
            }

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

            .progress {
                overflow: visible;
                background-color: #e9ecef;
            }

            /* Penyesuaian step wizard & tombol aksi khusus tampilan mobile */
            @media (max-width: 767.98px) {
                .wizard-steps-row {
                    align-items: flex-start !important;
                }

                .wizard-steps-row .progress {
                    left: 16% !important;
                    right: 16% !important;
                    top: 18px !important;
                }

                .wizard-steps-row .step-indicator {
                    padding: 0 4px;
                }

                .wizard-steps-row .step-text {
                    font-size: 0.74rem;
                    line-height: 1.25;
                }

                .wizard-card-footer {
                    display: flex;
                    flex-direction: column-reverse;
                    gap: 8px;
                }

                .wizard-card-footer::after {
                    display: none;
                    content: none;
                }

                .wizard-card-footer > .float-left {
                    float: none !important;
                    width: 100%;
                }

                .wizard-card-footer > .float-right {
                    float: none !important;
                    width: 100%;
                    flex-direction: column-reverse;
                    gap: 8px;
                }

                .wizard-card-footer > .float-right .btn {
                    width: 100%;
                    margin-right: 0 !important;
                }
            }

            .note-editor .note-placeholder {
                color: #6c757d !important;
                font-style: normal !important;
                pointer-events: none;
            }

            /* Leaflet Locate Control Tooltip */
            .leaflet-control-locate {
                position: relative;
                background-color: #fff !important;
                display: flex !important;
                align-items: center;
                justify-content: center;
            }

            .leaflet-control-locate:hover {
                background-color: #f8f9fa !important;
            }

            .leaflet-control-locate .locate-tooltip {
                display: none;
                position: absolute;
                left: 38px;
                top: 50%;
                transform: translateY(-50%);
                background: #ffffff;
                color: #333333;
                padding: 4px 8px;
                font-size: 11px;
                font-weight: 600;
                white-space: nowrap;
                border: 1px solid #777;
                border-radius: 3px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
                pointer-events: none;
                z-index: 1000;
            }

            .leaflet-control-locate:hover .locate-tooltip {
                display: block;
            }
        </style>
    @endpush

    @push('css')
        <!-- Include Summernote CSS -->
        <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
    @endpush

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // 1. Inisialisasi Peta (minZoom: 2 agar pas menampilkan satu dunia tanpa terulang/terpotong)
                const initialLat = {{ old('lat', $rencana_kegiatan->lat) ?: -1.8465 }};
                const initialLng = {{ old('lng', $rencana_kegiatan->lng) ?: 109.9714 }};
                window.map = L.map('map-create', {
                    minZoom: 2,
                    maxZoom: 20,
                    worldCopyJump: true
                }).setView([initialLat, initialLng], 13);

                // Base Layers: Standar (OSM) dan Satelit (Google Hybrid)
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

                // Pasang layer default (Peta Standar)
                osmLayer.addTo(window.map);

                // Fitur Tampilan Satelit (Layer Switcher Control)
                const baseMaps = {
                    "Peta Standar": osmLayer,
                    "Satelit": googleHybrid
                };
                L.control.layers(baseMaps, null, {
                    position: 'topright'
                }).addTo(window.map);

                // Variabel Global Marker
                let pickMarker = null;

                // Fungsi Update Input Field
                function updateLatLngInputs(lat, lng) {
                    document.getElementById('location_lat').value = lat.toFixed(6);
                    document.getElementById('location_lng').value = lng.toFixed(6);
                    if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                }

                // Fungsi Buat/Pindah Marker
                function createOrMoveMarker(latlng, autoCenter = false) {
                    if (pickMarker) {
                        pickMarker.setLatLng(latlng);
                    } else {
                        pickMarker = L.marker(latlng, {
                            draggable: true
                        }).addTo(window.map);
                        // Update lat/lng jika marker digeser manual (drag)
                        pickMarker.on('dragend', function(e) {
                            const pos = e.target.getLatLng();
                            updateLatLngInputs(pos.lat, pos.lng);
                        });
                    }
                    if (autoCenter) {
                        window.map.setView(latlng, 15);
                    }
                    updateLatLngInputs(latlng.lat, latlng.lng);
                }

                // Tambahkan Marker Default dari Database/Old Input
                @if (old('lat', $rencana_kegiatan->lat) && old('lng', $rencana_kegiatan->lng))
                    pickMarker = L.marker([initialLat, initialLng], {
                        draggable: true
                    }).addTo(window.map);
                    pickMarker.on('dragend', function(e) {
                        const pos = e.target.getLatLng();
                        updateLatLngInputs(pos.lat, pos.lng);
                    });
                @endif

                // Helper Notifikasi Toast Lokasi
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

                // Fungsi Deteksi Lokasi Pengguna (Gunakan Lokasi Saya)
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
                                    'Tidak dapat mendeteksi sinyal GPS perangkat (terutama pada PC/Laptop). Silakan klik langsung pada peta atau gunakan kotak pencarian.';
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

                // Custom Leaflet Control: Tombol "Gunakan lokasi saya"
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
                window.map.addControl(new LocationControl());

                // Expose fungsi agar bisa diakses saat membuka step 2
                window.getUserLocation = getUserLocation;

                // Jika data koordinat awal kosong, gunakan lokasi saya
                @if (!old('lat', $rencana_kegiatan->lat) || !old('lng', $rencana_kegiatan->lng))
                    getUserLocation(false);
                @endif

                // 2. Event Klik Manual pada Peta
                window.map.on('click', function(e) {
                    createOrMoveMarker(e.latlng);
                });

                // 3. Inisialisasi Kotak Pencarian (Geocoder)
                L.Control.geocoder({
                        geocoder: L.Control.Geocoder.arcgis(),
                        defaultMarkGeocode: false,
                        placeholder: "Cari desa, pulau, pantai...",
                    })
                    .on('markgeocode', function(e) {
                        const center = e.geocode.center;

                        // Geser kamera ke hasil pencarian
                        window.map.fitBounds(e.geocode.bbox);

                        // Buat/pindahkan marker ke hasil pencarian
                        createOrMoveMarker(center);
                    })
                    .addTo(window.map);

                // Fix render peta di dalam card Bootstrap
                setTimeout(function() {
                    if (window.map) window.map.invalidateSize();
                }, 250);
            });
            // --- LOGIKA MULTI-STEP WIZARD & SUBMIT ---
            document.addEventListener('DOMContentLoaded', function() {
                const form = document.getElementById('rencana-kegiatan-form');
                const steps = ['step-1', 'step-2', 'step-3'];
                let currentStepIndex = 0;

                // Elemen Progress
                const progressBar = document.getElementById('wizard-progress');

                // Helper untuk cek apakah konten Summernote/Textarea terisi
                function isSummernoteFilled(selector) {
                    const $el = $(selector);
                    if ($el.length && typeof $el.summernote === 'function') {
                        try {
                            if ($el.summernote('isEmpty')) return false;
                            const code = $el.summernote('code');
                            const cleanText = $('<div>').html(code).text().replace(/\u00a0/g, ' ').trim();
                            return cleanText.length > 0;
                        } catch (e) {}
                    }
                    const rawEl = typeof selector === 'string' ? document.querySelector(selector) : selector;
                    if (rawEl && rawEl.value) {
                        const cleanText = rawEl.value.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
                        return cleanText.length > 0;
                    }
                    return false;
                }

                // Cek apakah seluruh kolom wajib pada tahap tertentu sudah terisi
                function isStepComplete(stepIdx) {
                    if (stepIdx === 0) {
                        // Tahap 1: Detail Kegiatan
                        const nama = (document.querySelector('input[name="nama_kegiatan"]')?.value || '').trim();
                        const estimasi = (document.querySelector('input[name="estimasi_peserta"]')?.value || '').trim();
                        const pj = (document.querySelector('input[name="penanggung_jawab"]')?.value || '').trim();
                        const kelompok = (document.querySelector('input[name="kelompok"]')?.value || '').trim();
                        const jenisSelect = document.querySelector('select[name="jenis_kegiatan"]');
                        const jenis = (jenisSelect?.value || '').trim();

                        let jenisValid = jenis !== '';
                        if (jenis === 'lainnya') {
                            const jenisLainnya = (document.querySelector('input[name="jenis_kegiatan_lainnya"]')
                                ?.value || '').trim();
                            jenisValid = jenisLainnya !== '';
                        }

                        const deskripsiValid = isSummernoteFilled('#summernote-deskripsi');
                        const tujuanValid = isSummernoteFilled('#summernote-tujuan');

                        return !!(nama && estimasi && pj && kelompok && jenisValid && deskripsiValid && tujuanValid);
                    } else if (stepIdx === 1) {
                        // Tahap 2: Waktu & Lokasi
                        const tglMulai = (document.querySelector('input[name="tanggal_mulai"]')?.value || '').trim();
                        const tglSelesai = (document.querySelector('input[name="tanggal_selesai"]')?.value || '')
                            .trim();
                        const waktuMulai = (document.querySelector('input[name="waktu_mulai"]')?.value || '').trim();
                        const waktuSelesai = (document.querySelector('input[name="waktu_selesai"]')?.value || '')
                            .trim();
                        const desa = (document.querySelector('input[name="desa"]')?.value || '').trim();
                        const lat = (document.querySelector('input[name="lat"]')?.value || '').trim();
                        const lng = (document.querySelector('input[name="lng"]')?.value || '').trim();

                        return !!(tglMulai && tglSelesai && waktuMulai && waktuSelesai && desa && lat && lng);
                    } else if (stepIdx === 2) {
                        // Tahap 3: Kebutuhan & Dokumen
                        const rincianValid = isSummernoteFilled('#summernote-rincian');
                        const anggaranInput = document.getElementById('anggaranKegiatanInput');
                        const hasNewFile = (anggaranInput && anggaranInput.files && anggaranInput.files.length > 0) || (
                            typeof anggaranBuffer !== 'undefined' && anggaranBuffer.length > 0);
                        const hasExistingFile = $('.existing-anggaran-item:not(.deleted-item)').length > 0 && !document
                            .querySelector('input[name="remove_anggaran_kegiatan"]');
                        const anggaranValid = hasNewFile || hasExistingFile;

                        return !!(rincianValid && anggaranValid);
                    }
                    return false;
                }

                function showStep(index) {
                    currentStepIndex = index;
                    // Hide all steps
                    steps.forEach(step => {
                        const el = document.getElementById(step);
                        if (el) el.style.display = 'none';
                    });

                    // Show current step
                    const currentEl = document.getElementById(steps[index]);
                    if (currentEl) {
                        currentEl.style.display = 'block';
                        $(currentEl).find('.summernote-editor').each(function() {
                            const $t = $(this);
                            if (typeof $t.summernote === 'function') {
                                if ($t.summernote('isEmpty') || $t.val().trim() === '<p><br></p>' || $t.val()
                                    .trim() === '') {
                                    $t.summernote('empty');
                                }
                            }
                        });
                    }

                    // Khusus Step 2: Trigger Leaflet agar me-render ulang ukuran container
                    if (steps[index] === 'step-2' && typeof window.map !== 'undefined') {
                        setTimeout(() => {
                            window.map.invalidateSize();
                            let curLat = document.getElementById('location_lat').value;
                            let curLng = document.getElementById('location_lng').value;
                            if (curLat && curLng) {
                                window.map.setView([parseFloat(curLat), parseFloat(curLng)], window.map
                                    .getZoom() || 15);
                            } else if (typeof window.getUserLocation === 'function') {
                                window.getUserLocation(false);
                            }
                        }, 300);
                    }

                    // Update UI Progress Bar
                    updateProgressUI(index);
                }

                function updateProgressUI(index) {
                    // Update Circles and Texts sesuai kelengkapan kolom yang terisi
                    for (let i = 0; i < steps.length; i++) {
                        const indicator = document.getElementById('indicator-' + (i + 1));
                        if (!indicator) continue;
                        const circle = indicator.querySelector('.step-circle');
                        const text = indicator.querySelector('.step-text');
                        const complete = isStepComplete(i);
                        const isCurrent = (i === index);

                        if (isCurrent) {
                            indicator.classList.add('active');
                            if (complete) {
                                // Tahap aktif dan sudah lengkap terisi
                                circle.className =
                                    'rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle shadow';
                                circle.innerHTML = '<i class="fas fa-check"></i>';
                                circle.style.boxShadow = '0 0 0 4px rgba(0, 123, 255, 0.45)';
                                text.className = 'fw-bold text-primary d-block step-text';
                                indicator.setAttribute('title', 'Tahap ' + (i + 1) +
                                    ': Sudah terisi lengkap (sedang aktif)');
                            } else {
                                // Tahap aktif dan belum lengkap
                                circle.className =
                                    'rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle shadow';
                                circle.innerHTML = (i + 1);
                                circle.style.boxShadow = '0 0 0 4px rgba(0, 123, 255, 0.25)';
                                text.className = 'fw-bold text-primary d-block step-text';
                                indicator.setAttribute('title', 'Tahap ' + (i + 1) + ': Belum lengkap (sedang aktif)');
                            }
                        } else {
                            indicator.classList.remove('active');
                            circle.style.boxShadow = 'none';
                            if (complete) {
                                // Tahap tidak aktif dan sudah lengkap terisi
                                circle.className =
                                    'rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle';
                                circle.innerHTML = '<i class="fas fa-check"></i>';
                                text.className = 'fw-bold text-success d-block step-text';
                                indicator.setAttribute('title', 'Tahap ' + (i + 1) + ': Sudah terisi lengkap');
                            } else {
                                // Tahap tidak aktif dan belum lengkap
                                circle.className =
                                    'rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-2 step-circle';
                                circle.innerHTML = (i + 1);
                                text.className = 'fw-bold text-muted d-block step-text';
                                indicator.setAttribute('title', 'Tahap ' + (i + 1) + ': Belum lengkap');
                            }
                        }
                    }

                    // Update lebar bar garis penghubung sesuai tahap yang terisi
                    let progressPercentage = 0;
                    if (isStepComplete(0) && isStepComplete(1)) {
                        progressPercentage = 100;
                    } else if (isStepComplete(0)) {
                        progressPercentage = 50;
                    } else {
                        progressPercentage = 0;
                    }
                    if (progressBar) {
                        progressBar.style.width = progressPercentage + '%';
                        progressBar.style.transition = 'width 0.3s ease';
                    }
                }

                // Klik langsung pada lingkaran / label indikator untuk navigasi ke tahap tersebut
                for (let i = 0; i < steps.length; i++) {
                    const indicator = document.getElementById('indicator-' + (i + 1));
                    if (indicator) {
                        indicator.style.cursor = 'pointer';
                        indicator.addEventListener('click', function() {
                            showStep(i);
                            window.scrollTo(0, 0);
                        });
                    }
                }

                // Pembaruan realtime saat form diinput / diubah
                let updateTimeout = null;

                function scheduleUpdateProgress() {
                    if (updateTimeout) clearTimeout(updateTimeout);
                    updateTimeout = setTimeout(() => {
                        updateProgressUI(currentStepIndex);
                    }, 100);
                }
                window.scheduleUpdateProgress = scheduleUpdateProgress;

                if (form) {
                    form.addEventListener('input', scheduleUpdateProgress);
                    form.addEventListener('change', scheduleUpdateProgress);
                }

                // Inisialisasi awal
                updateProgressUI(0);

                // Event Listener Tombol "Simpan Draft" di semua bagian
                document.querySelectorAll('.btn-save-draft').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const namaKegiatanInput = document.querySelector('input[name="nama_kegiatan"]');
                        const namaKegiatan = namaKegiatanInput ? namaKegiatanInput.value.trim() : '';
                        if (!namaKegiatan) {
                            alert(
                                'Mohon isi Nama Kegiatan terlebih dahulu untuk menyimpan sebagai draft.'
                            );
                            showStep(0);
                            if (namaKegiatanInput) namaKegiatanInput.focus();
                            return false;
                        }

                        // Sinkronkan summernote ke textarea
                        if (typeof $ !== 'undefined') {
                            $('.summernote-editor').each(function() {
                                if (typeof $(this).summernote === 'function') {
                                    $(this).val($(this).summernote('code'));
                                }
                            });
                        }

                        const actionInput = document.getElementById('form-action');
                        if (actionInput) actionInput.value = 'draft';
                        if (form) {
                            form.noValidate = true;
                            form.submit();
                        }
                    });
                });

                // Event Listener Tombol "Selanjutnya"
                document.querySelectorAll('.btn-next').forEach(btn => {
                    btn.addEventListener('click', function() {
                        currentStepIndex++;
                        showStep(currentStepIndex);
                        window.scrollTo(0, 0); // Gulir ke atas
                    });
                });

                // Event Listener Tombol "Sebelumnya"
                document.querySelectorAll('.btn-prev').forEach(btn => {
                    btn.addEventListener('click', function() {
                        currentStepIndex--;
                        showStep(currentStepIndex);
                        window.scrollTo(0, 0);
                    });
                });

                // --- LOGIKA SMART DATE RANGE ---
                const tglMulai = document.getElementById('tanggal_mulai');
                const tglSelesai = document.getElementById('tanggal_selesai');

                if (tglMulai && tglSelesai) {
                    tglMulai.addEventListener('change', function() {
                        // Set attribut min (tanggal minimal) pada field tanggal selesai
                        tglSelesai.min = this.value;

                        // Reset tanggal selesai jika tanggalnya lebih kecil dari tanggal mulai yang baru
                        if (tglSelesai.value && tglSelesai.value < this.value) {
                            tglSelesai.value = this.value;
                        }
                    });
                }

                // Handle Form Submit
                if (form) {
                    form.addEventListener('submit', function(e) {
                        const actionVal = document.getElementById('form-action').value;
                        if (actionVal === 'draft') {
                            return true;
                        }

                        // Sinkronkan summernote ke textarea
                        if (typeof $ !== 'undefined') {
                            $('.summernote-editor').each(function() {
                                if (typeof $(this).summernote === 'function') {
                                    $(this).val($(this).summernote('code'));
                                }
                            });
                        }

                        // Check if coordinates are filled
                        const latEl = document.querySelector('input[name="lat"]');
                        const lngEl = document.querySelector('input[name="lng"]');
                        const lat = latEl ? latEl.value : '';
                        const lng = lngEl ? lngEl.value : '';

                        if (!lat || !lng) {
                            e.preventDefault();
                            alert(
                                'Silakan pilih lokasi pada peta terlebih dahulu dengan mengklik pada area peta.'
                            );
                            showStep(1);
                            return false;
                        }

                        // Date validation
                        const startEl = document.querySelector('input[name="tanggal_mulai"]');
                        const endEl = document.querySelector('input[name="tanggal_selesai"]');
                        const s = startEl ? startEl.value : '';
                        const t = endEl ? endEl.value : '';
                        if (s && t) {
                            const sd = new Date(s);
                            const ed = new Date(t);
                            if (ed < sd) {
                                e.preventDefault();
                                if (confirm('Tanggal selesai lebih awal dari tanggal mulai. Tukar otomatis?')) {
                                    startEl.value = t;
                                    endEl.value = s;
                                    form.submit();
                                } else {
                                    alert('Silakan koreksi tanggal sebelum mengirim.');
                                    showStep(1);
                                }
                                return false;
                            }
                        }
                    });
                }

                // Init view awal
                showStep(currentStepIndex);
            });
            // ---------------------------------
        </script>
        <script src="/public/adminlte/plugins/bs-custom-file-input/bs-custom-file-input.min.js"></script>
        <script>
            $(document).ready(function() {
                bsCustomFileInput.init();

                // Logika Hapus File Existing (Media Publikasi)
                $('.btn-delete-existing-foto').click(function(e) {
                    e.preventDefault();
                    if (confirm(
                            'Hapus foto ini? File akan terhapus saat Anda klik Perbarui Rencana Kegiatan.')) {
                        let path = $(this).data('path');
                        // Tambahkan hidden input untuk backend (RencanaKegiatanController)
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'remove_foto[]',
                            value: path
                        }).appendTo('form');

                        // Efek visual hilang perlahan
                        $(this).closest('.existing-foto-item').fadeOut(300, function() {
                            $(this).remove();
                        });
                    }
                });

                // Logika Hapus File Existing (Dokumen Tambahan)
                $('.btn-delete-existing-dokumen').click(function(e) {
                    e.preventDefault();
                    if (confirm(
                            'Hapus dokumen ini? File akan terhapus saat Anda klik Perbarui Rencana Kegiatan.'
                        )) {
                        let path = $(this).data('path');
                        // Tambahkan hidden input
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'remove_dokumen[]',
                            value: path
                        }).appendTo('form');

                        // Efek visual hilang perlahan
                        $(this).closest('.existing-dokumen-item').fadeOut(300, function() {
                            $(this).remove();
                        });
                    }
                });

                // Logika Hapus File Existing (File Anggaran Kegiatan)
                $('.btn-delete-existing-anggaran').click(function(e) {
                    e.preventDefault();
                    if (confirm(
                            'Hapus file anggaran ini? File akan terhapus saat Anda klik Perbarui Rencana Kegiatan.'
                        )) {
                        let path = $(this).data('path');
                        // Tambahkan hidden input untuk backend (RencanaKegiatanController)
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'remove_anggaran_kegiatan',
                            value: path || '1'
                        }).appendTo('form');

                        // Sesuaikan label input file anggaran
                        const label = document.getElementById('anggaranKegiatanLabel');
                        if (label) {
                            label.innerText = 'Pilih file anggaran...';
                        }

                        // Sesuaikan atribut required pada input anggaran
                        const inputAnggaran = document.getElementById('anggaranKegiatanInput');
                        if (inputAnggaran) {
                            inputAnggaran.setAttribute('required', 'required');
                        }

                        // Efek visual hilang perlahan
                        const $item = $(this).closest('.existing-anggaran-item');
                        $item.addClass('deleted-item').fadeOut(300, function() {
                            $(this).remove();
                            if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                        });
                        if (window.scheduleUpdateProgress) window.scheduleUpdateProgress();
                    }
                });
                // ---------------------------------
                // Rincian Pengajuan Dynamic Table Logic
                // ---------------------------------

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
    @endpush
@endsection
