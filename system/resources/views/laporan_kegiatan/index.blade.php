@extends('layouts.adminlte')

@section('content_title', 'Daftar Laporan Kegiatan')

@section('content')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- === SEKSI: Rencana Kegiatan Disetujui (Hanya Anggota) === --}}
    @if (auth()->user()->role->role_name !== 'admin' && (isset($rencanaDisetujui) && ($rencanaDisetujui->count() > 0 || request()->hasAny(['bulan_rencana', 'tahun_rencana']))))
        <div class="card shadow-sm elevation-1 text-sm mb-4">
            <div class="card-header bg-white d-flex align-items-center justify-content-between py-2 px-3">
                <div class="d-flex align-items-center">
                    <h6 class="fw-bold text-dark mt-1 mb-0" style="font-size: 0.95rem;">
                        <i class="fas fa-clipboard-check text-navy mr-1"></i> Rencana Kegiatan Disetujui
                        <span class="badge bg-navy text-white ml-1" style="font-size: 0.78rem;">
                            {{ $rencanaDisetujui->count() }}
                        </span>
                    </h6>
                </div>
                <div class="ml-auto text-right">
                    <small class="text-muted d-none d-md-inline-block" style="font-size: 0.78rem;">
                        <i class="fas fa-info-circle mr-1"></i> Rencana kegiatan yang sudah disetujui dan belum ada
                        laporannya
                    </small>
                </div>
            </div>

            <div class="card-body border-bottom bg-light py-2 px-3">
                <form action="{{ route('laporan_kegiatan.index') }}" method="GET" class="mb-0 no-loader" id="filter-form-rencana">
                    @if (request('bulan'))
                        <input type="hidden" name="bulan" value="{{ request('bulan') }}">
                    @endif
                    @if (request('tahun'))
                        <input type="hidden" name="tahun" value="{{ request('tahun') }}">
                    @endif
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    <div class="export-form-container">
                        <!-- Desktop Layout -->
                        <div class="d-none d-lg-flex input-group input-group-sm align-items-center">
                            <span class="mr-2 text-muted fw-bold"><i class="fas fa-filter mr-1"></i> Filter:</span>
                            <select name="bulan_rencana" class="form-control mr-2 rounded" style="min-width: 120px;">
                                <option value="">Semua Bulan</option>
                                @for ($i = 1; $i <= 12; $i++)
                                    <option value="{{ $i }}" {{ request('bulan_rencana') == $i ? 'selected' : '' }}>
                                        {{ ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$i - 1] }}
                                    </option>
                                @endfor
                            </select>
                            <input type="number" name="tahun_rencana" class="form-control mr-2 rounded" placeholder="Tahun"
                                value="{{ request('tahun_rencana') }}" min="2020" max="2030" style="min-width: 80px;">
                            <button type="submit" class="btn bg-navy text-white btn-sm flex-shrink-0 shadow-sm mr-1"
                                title="Filter Tabel">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>
                            @if (request()->hasAny(['bulan_rencana', 'tahun_rencana']))
                                <a href="{{ route('laporan_kegiatan.index', request()->only(['bulan', 'tahun', 'status'])) }}"
                                    class="btn bg-navy text-white btn-sm flex-shrink-0 shadow-sm" title="Reset Filter">
                                    <i class="fas fa-undo mr-1"></i> Reset
                                </a>
                            @endif
                        </div>

                        <!-- Mobile Layout -->
                        <div class="d-lg-none">
                            <div class="row g-2">
                                <div class="col-6 mt-2">
                                    <select name="bulan_rencana" class="form-control form-control-sm rounded">
                                        <option value="">Semua Bulan</option>
                                        @for ($i = 1; $i <= 12; $i++)
                                            <option value="{{ $i }}"
                                                {{ request('bulan_rencana') == $i ? 'selected' : '' }}>
                                                {{ ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$i - 1] }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-6 mt-2">
                                    <input type="number" name="tahun_rencana" class="form-control form-control-sm rounded"
                                        placeholder="Tahun" value="{{ request('tahun_rencana') }}" min="2020" max="2030">
                                </div>
                                <div class="col-12 mt-2 d-flex" style="gap:8px;">
                                    <button type="submit" class="btn bg-navy text-white btn-sm flex-grow-1 shadow-sm">
                                        <i class="fas fa-filter mr-1"></i> Filter
                                    </button>
                                    @if (request()->hasAny(['bulan_rencana', 'tahun_rencana']))
                                        <a href="{{ route('laporan_kegiatan.index', request()->only(['bulan', 'tahun', 'status'])) }}"
                                            class="btn bg-navy text-white btn-sm flex-grow-1 shadow-sm text-center">
                                            <i class="fas fa-undo mr-1"></i> Reset
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const formRencana = document.getElementById('filter-form-rencana');
                        if (formRencana) {
                            const desktopFields = formRencana.querySelectorAll('.d-none.d-lg-flex select, .d-none.d-lg-flex input');
                            const mobileFields = formRencana.querySelectorAll('.d-lg-none select, .d-lg-none input');

                            desktopFields.forEach((desktopField, index) => {
                                if (mobileFields[index]) {
                                    desktopField.addEventListener('change', function() {
                                        mobileFields[index].value = this.value;
                                    });
                                }
                            });

                            mobileFields.forEach((mobileField, index) => {
                                if (desktopFields[index]) {
                                    mobileField.addEventListener('change', function() {
                                        desktopFields[index].value = this.value;
                                    });
                                }
                            });

                            mobileFields.forEach(field => {
                                field.removeAttribute('name');
                            });
                        }
                    });
                </script>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-borderless mb-0 text-sm align-middle w-100"
                        id="table-rencana-disetujui">
                        <thead class="bg-navy text-white text-nowrap">
                            <tr>
                                <th class="align-middle text-center" style="width: 50px;">No</th>
                                <th class="align-middle text-center" style="width: 180px;">Aksi</th>
                                <th class="align-middle" style="width: 30%;">Nama Kegiatan</th>
                                <th class="align-middle" style="width: 18%;">Lokasi</th>
                                <th class="align-middle text-nowrap" style="width: 18%;">Tanggal Kegiatan</th>
                                <th class="align-middle" style="width: 18%;">Penanggung Jawab</th>
                                <th class="align-middle text-center" style="width: 100px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rencanaDisetujui as $idx => $rencana)
                                <tr class="border-bottom">
                                    <td class="align-middle text-center text-muted">{{ $idx + 1 }}</td>
                                    <td class="align-middle text-center text-nowrap">
                                        <div class="d-inline-flex align-items-center" style="gap:6px;">
                                            <a class="btn btn-sm bg-navy text-white shadow-sm rounded flex-shrink-0"
                                                style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"
                                                href="{{ route('rencana_kegiatan.show', [$rencana->uuid ?? $rencana->id, 'from' => 'laporan']) }}"
                                                title="Lihat Detail Rencana Kegiatan">
                                                <i class="fas fa-info" style="font-size: 12px;"></i>
                                            </a>
                                            @php
                                                $hasDraftReport =
                                                    $rencana->laporanKegiatan &&
                                                    $rencana->laporanKegiatan->status === 'draft';
                                            @endphp
                                            @if (!$hasDraftReport)
                                                <a href="{{ route('laporan_kegiatan.create', ['rencana_kegiatan_id' => $rencana->uuid]) }}"
                                                    class="btn btn-sm bg-navy text-white shadow-sm text-nowrap"
                                                    style="white-space: nowrap;" title="Buat Laporan untuk Kegiatan Ini">
                                                    <i class="fas fa-file-alt mr-1"></i> Buat Laporan
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="align-middle py-3">
                                        <a href="{{ route('rencana_kegiatan.show', [$rencana->uuid ?? $rencana->id, 'from' => 'laporan']) }}"
                                            class="text-dark text-wrap d-block"
                                            style="max-width: 300px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-decoration: none;"
                                            title="{{ $rencana->nama_kegiatan }}">
                                            <strong>{{ $rencana->nama_kegiatan }}</strong>
                                        </a>
                                        <small class="text-muted text-truncate d-block" style="max-width: 250px;"
                                            title="{{ $rencana->getJenisKegiatanLabel() }}">
                                            <i class="fas fa-tags mr-1"></i> {{ $rencana->getJenisKegiatanLabel() }}
                                        </small>
                                    </td>
                                    <td class="align-middle">
                                        <span class="text-dark text-truncate d-block" style="max-width: 200px;"
                                            title="{{ $rencana->desa ?? '-' }}">
                                            {{ $rencana->desa ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-nowrap">
                                        @if ($rencana->tanggal_mulai)
                                            <span class="text-dark"><i class="far fa-calendar-alt mr-1 text-muted"></i>
                                                {{ \Carbon\Carbon::parse($rencana->tanggal_mulai)->translatedFormat('d M Y') }}</span>
                                            @if ($rencana->tanggal_selesai && $rencana->tanggal_selesai != $rencana->tanggal_mulai)
                                                <br><small class="text-muted">s/d
                                                    {{ \Carbon\Carbon::parse($rencana->tanggal_selesai)->translatedFormat('d M Y') }}</small>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            <span class="text-dark text-truncate" style="max-width: 170px;"
                                                title="{{ $rencana->penanggung_jawab ?? ($rencana->user->name ?? '-') }}">
                                                {{ $rencana->penanggung_jawab ?? ($rencana->user->name ?? '-') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="align-middle text-center">
                                        {!! $rencana->status_badge !!}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card shadow-sm elevation-1 text-sm">
        <div class="card-header bg-white">
            <h6 class="card-title fw-bold text-dark mt-1 mb-0" style="font-size: 0.95rem;">Data Laporan Kegiatan</h6>
            <div class="card-tools">
                @can('create', \App\Models\LaporanKegiatan::class)
                    <a href="{{ route('laporan_kegiatan.create', ['jenis' => 'langsung']) }}"
                        class="btn bg-navy text-white btn-sm shadow-sm btn-laporan-langsung">
                        <i class="fas fa-paper-plane mr-1"></i> Buat Laporan Langsung
                    </a>
                @endcan
            </div>
        </div>
        <div class="card-body border-bottom bg-light py-2 px-3">
            <form action="{{ route('laporan_kegiatan.index') }}" method="GET" class="mb-0 no-loader" id="filter-form">
                @if (request('bulan_rencana'))
                    <input type="hidden" name="bulan_rencana" value="{{ request('bulan_rencana') }}">
                @endif
                @if (request('tahun_rencana'))
                    <input type="hidden" name="tahun_rencana" value="{{ request('tahun_rencana') }}">
                @endif

                <div class="export-form-container">
                    <!-- Desktop Layout -->
                    <div class="d-none d-lg-flex input-group input-group-sm align-items-center">
                        <span class="mr-2 text-muted fw-bold"><i class="fas fa-filter mr-1"></i> Filter:</span>
                        <select name="bulan" class="form-control mr-2 rounded" style="min-width: 120px;">
                            <option value="">Semua Bulan</option>
                            @for ($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ request('bulan') == $i ? 'selected' : '' }}>
                                    {{ ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$i - 1] }}
                                </option>
                            @endfor
                        </select>
                        <input type="number" name="tahun" class="form-control mr-2 rounded" placeholder="Tahun"
                            value="{{ request('tahun') }}" min="2020" max="2030" style="min-width: 80px;">
                        <select name="status" class="form-control mr-2 rounded" style="min-width: 130px;">
                            <option value="">Semua Status</option>
                            @if (auth()->user()->role->role_name !== 'admin')
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft
                                </option>
                            @endif
                            <option value="diajukan" {{ request('status') == 'diajukan' ? 'selected' : '' }}>Diajukan
                            </option>
                            <option value="revisi" {{ request('status') == 'revisi' ? 'selected' : '' }}>Revisi</option>
                        </select>
                        <button type="submit" class="btn bg-navy text-white btn-sm flex-shrink-0 shadow-sm mr-1"
                            title="Filter Tabel">
                            <i class="fas fa-filter mr-1"></i> Filter
                        </button>
                        @if (request()->hasAny(['bulan', 'tahun', 'status']))
                            <a href="{{ route('laporan_kegiatan.index', request()->only(['bulan_rencana', 'tahun_rencana'])) }}"
                                class="btn bg-navy text-white btn-sm flex-shrink-0 shadow-sm" title="Reset Filter">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        @endif
                    </div>

                    <!-- Mobile Layout -->
                    <div class="d-lg-none">
                        <div class="row g-2">
                            <div class="col-6 mt-2">
                                <select name="bulan" class="form-control form-control-sm rounded">
                                    <option value="">Bulan</option>
                                    @for ($i = 1; $i <= 12; $i++)
                                        <option value="{{ $i }}"
                                            {{ request('bulan') == $i ? 'selected' : '' }}>
                                            {{ ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$i - 1] }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6 mt-2">
                                <input type="number" name="tahun" class="form-control form-control-sm rounded"
                                    placeholder="Tahun" value="{{ request('tahun') }}" min="2020" max="2030">
                            </div>
                            <div class="col-12 mt-2">
                                <select name="status" class="form-control form-control-sm rounded">
                                    <option value="">Status</option>
                                    @if (auth()->user()->role->role_name !== 'admin')
                                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>
                                            Draft</option>
                                    @endif
                                    <option value="diajukan" {{ request('status') == 'diajukan' ? 'selected' : '' }}>
                                        Diajukan</option>
                                    <option value="revisi" {{ request('status') == 'revisi' ? 'selected' : '' }}>Revisi
                                    </option>
                                </select>
                            </div>
                            <div class="col-12 mt-2 d-flex" style="gap:8px;">
                                <button type="submit" class="btn bg-navy text-white btn-sm flex-grow-1 shadow-sm">
                                    <i class="fas fa-filter mr-1"></i> Filter
                                </button>
                                @if (request()->hasAny(['bulan', 'tahun', 'status']))
                                    <a href="{{ route('laporan_kegiatan.index', request()->only(['bulan_rencana', 'tahun_rencana'])) }}"
                                        class="btn bg-navy text-white btn-sm flex-grow-1 shadow-sm text-center">
                                        <i class="fas fa-undo mr-1"></i> Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const form = document.getElementById('filter-form');
                    const desktopFields = form.querySelectorAll('.d-none.d-lg-flex select, .d-none.d-lg-flex input');
                    const mobileFields = form.querySelectorAll('.d-lg-none select, .d-lg-none input');

                    desktopFields.forEach((desktopField, index) => {
                        if (mobileFields[index]) {
                            desktopField.addEventListener('change', function() {
                                mobileFields[index].value = this.value;
                            });
                        }
                    });

                    mobileFields.forEach((mobileField, index) => {
                        if (desktopFields[index]) {
                            mobileField.addEventListener('change', function() {
                                desktopFields[index].value = this.value;
                            });
                        }
                    });

                    mobileFields.forEach(field => {
                        field.removeAttribute('name');
                    });
                });
            </script>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-borderless align-middle w-100" id="table2">
                    <thead class="bg-navy text-white text-nowrap">
                        <tr>
                            <th class="align-middle text-center" style="width: 50px;">No</th>
                            <th class="align-middle text-center" style="width: 80px;">Aksi</th>
                            <th class="align-middle" style="width: 25%;">Nama Kegiatan</th>
                            <th class="align-middle" style="width: 20%;">Lokasi</th>
                            <th class="align-middle text-nowrap" style="width: 18%;">Tanggal Realisasi Kegiatan</th>
                            <th class="align-middle" style="width: 15%;">Penanggung Jawab</th>
                            <th class="align-middle text-center" style="width: 100px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($laporans as $index => $laporan)
                            <tr class="border-bottom">
                                <td class="align-middle text-center text-muted">{{ $index + 1 }}</td>
                                <td class="align-middle text-center">
                                    <div class="d-inline-flex align-items-center" style="gap: 4px;">
                                        <a class="btn btn-sm bg-navy text-white shadow-sm rounded"
                                            style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"
                                            href="{{ route('laporan_kegiatan.show', $laporan) }}"
                                            title="Lihat Detail & Verifikasi">
                                            <i class="fas fa-info" style="font-size: 12px;"></i>
                                        </a>
                                        @can('delete', $laporan)
                                            <form action="{{ route('laporan_kegiatan.destroy', $laporan) }}"
                                                method="POST" class="d-inline m-0" data-confirm-delete="true">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger text-white shadow-sm rounded"
                                                    style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"
                                                    title="Hapus Laporan Kegiatan">
                                                    <i class="fas fa-trash" style="font-size: 12px;"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                                <td class="align-middle py-3">
                                    <div class="text-wrap"
                                        style="max-width: 250px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                        title="{{ $laporan->isDarurat() ? $laporan->judul_kegiatan : $laporan->rencanaKegiatan?->nama_kegiatan ?? '-' }}">
                                        {{ $laporan->isDarurat() ? $laporan->judul_kegiatan : $laporan->rencanaKegiatan?->nama_kegiatan ?? '-' }}
                                    </div>
                                    @if ($laporan->isDarurat())
                                        <span
                                            style="background:#e2e8f0; color:#334155; padding:2px 8px; border-radius:4px; font-size:0.78rem; font-weight:500;">Laporan
                                            Langsung</span>
                                    @else
                                        <small class="text-muted d-block text-truncate" style="max-width: 250px;"
                                            title="{{ $laporan->rencanaKegiatan?->getJenisKegiatanLabel() ?? '-' }}">{{ $laporan->rencanaKegiatan?->getJenisKegiatanLabel() ?? '-' }}</small>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <div class="text-wrap"
                                        style="max-width: 200px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                        title="{{ $laporan->isDarurat() ? $laporan->lokasi_kegiatan : ($laporan->rencanaKegiatan?->desa ?: '-') }}">
                                        {{ $laporan->isDarurat() ? $laporan->lokasi_kegiatan : ($laporan->rencanaKegiatan?->desa ?: '-') }}
                                    </div>
                                </td>
                                <td class="align-middle text-nowrap">
                                    @if ($laporan->realisasi_tanggal_mulai)
                                        <span class="text-dark"><i class="far fa-calendar-alt mr-1 text-muted"></i>
                                            {{ \Carbon\Carbon::parse($laporan->realisasi_tanggal_mulai)->translatedFormat('d M Y') }}</span>
                                        @if ($laporan->realisasi_tanggal_selesai && $laporan->realisasi_tanggal_selesai != $laporan->realisasi_tanggal_mulai)
                                            <br><small class="text-muted">s/d
                                                {{ \Carbon\Carbon::parse($laporan->realisasi_tanggal_selesai)->translatedFormat('d M Y') }}</small>
                                        @endif
                                    @elseif ($laporan->rencanaKegiatan && $laporan->rencanaKegiatan->tanggal_mulai)
                                        <span class="text-dark"><i class="far fa-calendar-alt mr-1 text-muted"></i>
                                            {{ \Carbon\Carbon::parse($laporan->rencanaKegiatan->tanggal_mulai)->translatedFormat('d M Y') }}</span>
                                        @if (
                                            $laporan->rencanaKegiatan->tanggal_selesai &&
                                                $laporan->rencanaKegiatan->tanggal_selesai != $laporan->rencanaKegiatan->tanggal_mulai)
                                            <br><small class="text-muted">s/d
                                                {{ \Carbon\Carbon::parse($laporan->rencanaKegiatan->tanggal_selesai)->translatedFormat('d M Y') }}</small>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center">
                                        @php
                                            $pjName = $laporan->rencanaKegiatan
                                                ? $laporan->rencanaKegiatan->penanggung_jawab
                                                : $laporan->user->name ?? '-';
                                        @endphp
                                        <div class="text-truncate" style="max-width: 150px;"
                                            title="{{ $pjName }}">
                                            {{ $pjName }}
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    @php
                                        $statusStyles = [
                                            'draft' => 'background:#f1f3f5; color:#495057;',
                                             'diajukan' => 'background:#e8f0fe; color:#1a56db;',
                                            'revisi' => 'background:#fff3cd; color:#856404;',
                                            'final' => 'background:#def7ec; color:#03543f;',
                                        ];
                                        $badgeStyle =
                                            $statusStyles[$laporan->status] ?? 'background:#f1f3f5; color:#495057;';
                                    @endphp
                                    <span
                                        style="{{ $badgeStyle }} padding:2px 8px; border-radius:4px; font-size:0.78rem; font-weight:500;">{{ ucfirst($laporan->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-2"></i><br>
                                    Tidak ada data laporan kegiatan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination jika diperlukan -->
            @if (method_exists($laporans, 'links'))
                <div class="d-flex justify-content-center mt-3">
                    {{ $laporans->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            if ($('#table-rencana-disetujui').length) {
                $('#table-rencana-disetujui').DataTable({
                    "order": [],
                    "paging": true,
                    "lengthChange": true,
                    "searching": true,
                    "ordering": true,
                    "info": true,
                    "autoWidth": true,
                    "responsive": true,
                    "language": {
                        "search": "Cari:",
                        "lengthMenu": "Tampilkan _MENU_ data",
                        "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                        "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
                        "infoFiltered": "(difilter dari _MAX_ total data)",
                        "zeroRecords": "Tidak ada data yang ditemukan",
                        "emptyTable": "Tidak ada data tersedia",
                        "paginate": {
                            "first": "Pertama",
                            "last": "Terakhir",
                            "next": "Selanjutnya",
                            "previous": "Sebelumnya"
                        },
                        "aria": {
                            "sortAscending": ": aktifkan untuk mengurutkan kolom secara ascending",
                            "sortDescending": ": aktifkan untuk mengurutkan kolom secara descending"
                        }
                    }
                });
            }

            // Alert konfirmasi saat anggota mengeklik tombol Buat Laporan Langsung
            $(document).on('click', '.btn-laporan-langsung, a[href*="jenis=langsung"]', function(e) {
                e.preventDefault();
                var targetUrl = $(this).attr('href');

                Swal.fire({
                    title: 'Buat Laporan Langsung?',
                    text: 'Laporan Langsung digunakan untuk kegiatan yang dilaksanakan secara langsung tanpa Rencana Kegiatan yang disetujui sebelumnya. Apakah Anda yakin ingin melanjutkan?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#001f3f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = targetUrl;
                    }
                });
            });
        });
    </script>
@endpush
