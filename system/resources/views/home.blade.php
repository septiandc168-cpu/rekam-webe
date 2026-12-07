@extends('layouts.adminlte')
@section('content_title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
<style>
    /* FullCalendar custom event styling */
    .fc-event {
        border-radius: 4px !important;
        margin: 2px !important;
        border: none !important;
        overflow: hidden !important;
    }
    .fc-event-main {
        padding: 2px 2px !important;
        text-align: center !important;
        font-size: 0.65rem !important;
        font-weight: 700 !important;
        letter-spacing: -0.3px !important;
    }
    /* Fix Bootstrap Tooltip sizing and layout */
    .tooltip {
        font-size: 0.75rem !important;
        z-index: 1060 !important;
    }
    .tooltip-inner {
        max-width: 280px !important;
        font-size: 0.75rem !important;
        padding: 6px 10px !important;
        background-color: rgba(0, 0, 0, 0.9) !important;
        text-align: left !important;
        line-height: 1.4 !important;
    }
    /* Mengubah warna teks hari dan tanggal menjadi hitam (Month & List View) */
    .fc-col-header-cell-cushion, 
    .fc-daygrid-day-number, 
    .fc-day-header, 
    .fc-day-number,
    .fc-list-day-text,
    .fc-list-day-side-text,
    .fc-list-heading-main,
    .fc-list-heading-alt,
    .fc-list-day-cushion a,
    .fc-list-heading a {
        color: #000 !important;
        text-decoration: none !important;
    }
</style>
@endpush

@section('content')
    <div class="container-fluid text-sm">
        <!-- Alert Status -->
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle mr-2"></i>
                {{ session('status') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <!-- Welcome Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-navy">
                    <div class="card-body py-3">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="text-white mb-1">
                                    Selamat Datang, {{ ucwords(auth()->user()->name) }}!
                                </h4>
                                <p class="text-white mb-0" style="opacity: 0.8;">
                                    <i class="fas fa-user-tag mr-1"></i>
                                    Peran: <strong>{{ ucfirst(auth()->user()->role->role_name) }}</strong>
                                </p>
                            </div>
                            <div class="col-md-4 text-right d-none d-md-block">
                                <i class="fas fa-tachometer-alt" style="font-size: 3rem; opacity: 0.15; color: white;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Widgets Row -->
        <div class="row mb-4">
            <div class="col-lg col-6 mb-3 mb-lg-0">
                <div class="small-box bg-white shadow-sm h-100 mb-0" style="border-top: 4px solid #007bff; padding-bottom: 30px;">
                    <div class="inner">
                        <h3 class="text-dark">{{ $totalRencana }}</h3>
                        <p class="text-muted">Total Rencana Kegiatan</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-file-alt" style="color: #007bff; opacity: 0.15;"></i>
                    </div>
                    <a href="{{ route('rencana_kegiatan.index') }}" class="small-box-footer bg-light text-dark" style="position: absolute; bottom: 0; width: 100%;">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg col-6 mb-3 mb-lg-0">
                <div class="small-box bg-white shadow-sm h-100 mb-0" style="border-top: 4px solid #ffc107; padding-bottom: 30px;">
                    <div class="inner">
                        <h3 class="text-dark">{{ $totalDiajukan }}</h3>
                        <p class="text-muted">Menunggu Persetujuan</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-clock" style="color: #ffc107; opacity: 0.15;"></i>
                    </div>
                    <a href="{{ route('rencana_kegiatan.index') }}?filter_status=diajukan" class="small-box-footer bg-light text-dark" style="position: absolute; bottom: 0; width: 100%;">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg col-6 mb-3 mb-lg-0">
                <div class="small-box bg-white shadow-sm h-100 mb-0" style="border-top: 4px solid #28a745; padding-bottom: 30px;">
                    <div class="inner">
                        <h3 class="text-dark">{{ $totalDisetujui }}</h3>
                        <p class="text-muted">Kegiatan Disetujui</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle" style="color: #28a745; opacity: 0.15;"></i>
                    </div>
                    <a href="{{ $isAdmin ? route('rencana_kegiatan.index').'?filter_status=disetujui' : route('laporan_kegiatan.index') }}" class="small-box-footer bg-light text-dark" style="position: absolute; bottom: 0; width: 100%;">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg col-6 mb-3 mb-lg-0">
                <div class="small-box bg-white shadow-sm h-100 mb-0" style="border-top: 4px solid #17a2b8; padding-bottom: 30px;">
                    <div class="inner">
                        <h3 class="text-dark">{{ $totalLaporan }}</h3>
                        <p class="text-muted">{{ $isAdmin ? 'Total Laporan Masuk' : 'Laporan Saya' }}</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-folder-open" style="color: #17a2b8; opacity: 0.15;"></i>
                    </div>
                    <a href="{{ route('laporan_kegiatan.index') }}" class="small-box-footer bg-light text-dark" style="position: absolute; bottom: 0; width: 100%;">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <!-- Admin Only: Total Users Widget -->
            @if ($isAdmin)
                <div class="col-lg col-6 mb-3 mb-lg-0">
                    <div class="small-box bg-white shadow-sm h-100 mb-0" style="border-top: 4px solid #6c757d; padding-bottom: 30px;">
                        <div class="inner">
                            <h3 class="text-dark">{{ $totalUsers }}</h3>
                            <p class="text-muted">Total Anggota Terdaftar</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users" style="color: #6c757d; opacity: 0.15;"></i>
                        </div>
                        <a href="{{ route('users.index') }}" class="small-box-footer bg-light text-dark" style="position: absolute; bottom: 0; width: 100%;">
                            Kelola Pengguna <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <!-- Chart & Calendar Row -->
        <div class="row d-flex align-items-stretch">
            <!-- Chart: Statistik Kegiatan per Bulan -->
            <div class="col-md-7 mb-4 d-flex">
                <div class="card w-100 h-100 d-flex flex-column">
                    <div class="card-header bg-navy">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-chart-bar mr-2"></i>
                            Realisasi Kegiatan per Bulan
                            <small class="d-block text-white-50 mt-1" style="font-size: 0.73rem; font-weight: normal;">
                                <i class="fas fa-info-circle mr-1"></i> Grafik jumlah kegiatan yang telah terlaksana pada setiap bulan di tahun {{ $selectedYear }}
                            </small>
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="maximize">
                                <i class="fas fa-expand"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body d-flex flex-column flex-grow-1 p-3">
                        <!-- Toolbar Sejajar dengan Tombol pada Kalender -->
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom flex-shrink-0" style="min-height: 38px;">
                            <div>
                                <span class="badge badge-light border text-navy font-weight-bold px-2.5 py-1.5 shadow-sm" style="font-size: 0.82rem; border-color: #dee2e6 !important;" title="Total kegiatan terlaksana tahun {{ $selectedYear }}">
                                    <i class="fas fa-check-circle text-success mr-1"></i> Total: {{ $totalRealisasiTahun }} Selesai
                                </span>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary bg-white text-navy font-weight-bold dropdown-toggle shadow-sm px-2.5" type="button" id="dropdownFilterTahun" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="border-radius: 4px; height: 31px; border: 1px solid #ced4da; color: #001f3f !important;">
                                    <i class="fas fa-calendar-alt text-muted mr-1"></i> Tahun {{ $selectedYear }}
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow-sm p-1" aria-labelledby="dropdownFilterTahun" style="min-width: 120px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                    @foreach($availableYears as $yr)
                                        <a class="dropdown-item rounded font-weight-bold py-1 px-3 {{ (int)$yr === (int)$selectedYear ? 'active' : 'text-dark' }}" 
                                           href="{{ route('home', ['tahun' => $yr]) }}"
                                           style="{{ (int)$yr === (int)$selectedYear ? 'background-color: #001f3f !important; color: #ffffff !important;' : '' }}">
                                            Tahun {{ $yr }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <!-- Canvas Chart Container dengan wrapper absolute agar stabil dan rapi -->
                        <div class="flex-grow-1 w-100 position-relative" style="min-height: 250px; overflow: hidden;">
                            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0;">
                                <canvas id="chartKegiatan"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calendar -->
            <div class="col-md-5 mb-4 d-flex">
                <div class="card w-100 h-100 d-flex flex-column">
                    <div class="card-header bg-navy">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            Kalender Kegiatan
                            <small class="d-block text-white-50 mt-1" style="font-size: 0.73rem; font-weight: normal;">
                                <i class="fas fa-info-circle mr-1"></i> Menampilkan jadwal kegiatan yang akan dilaksanakan
                            </small>
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="maximize">
                                <i class="fas fa-expand"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="calendar" style="min-height: 350px;"></div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Peta Geotagging Row -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card">
                    <div class="card-header bg-navy">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-map-marked-alt mr-2"></i>
                            Peta Sebaran Kegiatan
                            <small class="d-block text-white-50 mt-1" style="font-size: 0.73rem; font-weight: normal;">
                                <i class="fas fa-info-circle mr-1"></i> Menampilkan titik lokasi kegiatan yang akan dilaksanakan
                            </small>
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool btn-sm" data-card-widget="maximize">
                                <i class="fas fa-expand"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="leafletMap" style="min-height: 400px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Modal Detail Kalender Kegiatan -->
        <div class="modal fade" id="modal-detail-kalender" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-navy text-white py-2 px-3">
                        <h6 class="modal-title font-weight-bold mb-0" id="kalender-modal-title" style="font-size: 0.95rem;">
                            <i class="fas fa-calendar-day mr-2"></i> Informasi Kegiatan
                        </h6>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body p-3" id="kalender-modal-body" style="max-height: 70vh; overflow-y: auto; background-color: #f8fafc;">
                        <!-- Item list loaded dynamically via JS -->
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('styles')
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <!-- Leaflet MarkerCluster CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/main.min.css" rel="stylesheet">
    <style>
        .small-box .inner h3 {
            font-size: 2.2rem;
            font-weight: 700;
        }
        .small-box .icon i {
            font-size: 70px;
            top: 10px;
        }
        #calendar {
            padding: 8px;
        }
        .fc .fc-toolbar-title {
            font-size: 1rem !important;
        }
        .fc .fc-button {
            padding: 0.2em 0.5em !important;
            font-size: 0.8rem !important;
        }
        .dropdown-menu .dropdown-item.active,
        .dropdown-menu .dropdown-item:active {
            background-color: #001f3f !important;
            color: #ffffff !important;
        }
        .dropdown-menu .dropdown-item:hover,
        .dropdown-menu .dropdown-item:focus {
            background-color: #e9ecef !important;
            color: #001f3f !important;
        }
        /* Styling rapi untuk bubble popup peta dashboard */
        #leafletMap .leaflet-popup-content-wrapper {
            border-radius: 10px;
            padding: 16px 18px !important;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.14);
        }
        #leafletMap .leaflet-popup-content {
            margin: 0 !important;
            width: 245px !important;
            font-size: 0.8rem;
            line-height: 1.4;
        }
        #leafletMap .leaflet-popup-close-button {
            top: 10px;
            right: 10px;
            width: 22px;
            height: 22px;
            line-height: 22px;
            font-size: 16px;
            color: #64748b;
        }
        #leafletMap .leaflet-popup-close-button:hover {
            color: #0f172a;
        }
        .map-popup-card .map-popup-header {
            padding-right: 18px;
            padding-bottom: 10px;
            margin-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .map-popup-card .map-popup-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.35;
            margin-top: 0;
            margin-bottom: 5px;
            word-break: break-word;
        }
        .map-popup-card .map-popup-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 12px;
            font-size: 0.78rem;
            color: #475569;
        }
        .map-popup-card .map-popup-meta-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .map-popup-card .map-popup-meta-item i {
            width: 14px;
            text-align: center;
            margin-top: 3px;
            flex-shrink: 0;
        }
        .map-popup-card .map-popup-meta-item span {
            flex: 1;
            line-height: 1.4;
            word-break: break-word;
        }
        /* Styling rapi untuk card pada modal detail kalender */
        .calendar-modal-card {
            border: 1px solid #e2e8f0 !important;
            border-radius: 10px !important;
            overflow: hidden;
        }
        .calendar-modal-meta-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .calendar-modal-meta-icon {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            background-color: #f1f5f9;
            color: #001f3f;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .calendar-modal-meta-body {
            flex: 1;
            min-width: 0;
        }
        .calendar-modal-meta-label {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            line-height: 1.25;
            margin-bottom: 2px;
        }
        .calendar-modal-meta-value {
            display: block;
            font-size: 0.84rem;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.4;
            word-break: break-word;
        }
    </style>
@endpush

@push('scripts')
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.5/locales/id.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <!-- Leaflet MarkerCluster JS -->
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <!-- Leaflet Geocoder JS -->
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Resolve tooltip conflict between jQuery UI and Bootstrap
            if (window.jQuery && $.fn.tooltip && $.fn.tooltip.noConflict) {
                var bootstrapTooltip = $.fn.tooltip.noConflict();
                $.fn.bootstrapTooltip = bootstrapTooltip;
            }

            var escapeHtml = function(str) {
                return String(str ?? '-')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            };

            // === Chart.js: Realisasi Kegiatan per Bulan (Rekomendasi 1) ===
            var ctx = document.getElementById('chartKegiatan').getContext('2d');
            var dataRealisasi = @json($chartRealisasi);
            var dataRencana = @json($chartRencanaSelesai);
            var dataLangsung = @json($chartLaporanLangsung);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        {
                            label: 'Kegiatan Terlaksana',
                            data: dataRealisasi,
                            backgroundColor: 'rgba(0, 31, 63, 0.88)',
                            hoverBackgroundColor: '#001f3f',
                            borderColor: '#001f3f',
                            borderWidth: 1,
                            borderRadius: 4,
                            maxBarThickness: 34,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    devicePixelRatio: window.devicePixelRatio || 2,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#001f3f',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            padding: 10,
                            cornerRadius: 6,
                            displayColors: false, // Hilangkan kotak berwarna di samping teks label
                            titleFont: {
                                size: 12,
                                weight: '600'
                            },
                            bodyFont: {
                                size: 12
                            },
                            callbacks: {
                                title: function(tooltipItems) {
                                    if (tooltipItems.length > 0) {
                                        return tooltipItems[0].label + ' {{ $selectedYear }}';
                                    }
                                    return '';
                                },
                                label: function(context) {
                                    var val = context.parsed.y || 0;
                                    return 'Total: ' + val + ' Kegiatan Terlaksana';
                                },
                                afterLabel: function(context) {
                                    var idx = context.dataIndex;
                                    var rnc = dataRencana[idx] || 0;
                                    var lng = dataLangsung[idx] || 0;
                                    var lines = [];
                                    if (context.parsed.y > 0) {
                                        lines.push(' • Rencana Selesai: ' + rnc);
                                        lines.push(' • Kegiatan Langsung: ' + lng);
                                    }
                                    return lines;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                font: {
                                    size: 11,
                                    weight: '600',
                                    family: "'Source Sans Pro', sans-serif"
                                }
                            },
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: 5,
                            ticks: {
                                stepSize: 1,
                                precision: 0,
                                font: {
                                    size: 11,
                                    weight: '500',
                                    family: "'Source Sans Pro', sans-serif"
                                }
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        }
                    }
                }
            });

            // === FullCalendar ===
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'id',
                aspectRatio: 1.35,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,listWeek'
                },
                events: '{{ route("dashboard.events") }}',
                eventClick: function(info) {
                    info.jsEvent.preventDefault();
                    var props = info.event.extendedProps;
                    if (!props || !props.items || props.items.length === 0) return false;

                    $('#kalender-modal-title').html('<i class="fas fa-calendar-day mr-2"></i> Kegiatan Tanggal ' + props.date_formatted);
                    
                    var html = props.items.map(function(item, idx) {
                        var cardMargin = idx === props.items.length - 1 ? 'mb-0' : 'mb-3';
                        var tanggalText = item.tanggal_mulai + (item.tanggal_mulai !== item.tanggal_selesai ? ' - ' + item.tanggal_selesai : '');
                        var metaItems = [
                            { icon: 'fas fa-user', label: 'Penanggung Jawab', value: item.penanggung_jawab },
                            { icon: 'fas fa-map-marker-alt', label: 'Lokasi', value: item.desa },
                            { icon: 'fas fa-tag', label: 'Jenis Kegiatan', value: item.jenis },
                            { icon: 'fas fa-calendar-alt', label: 'Tanggal Pelaksanaan', value: tanggalText }
                        ];
                        var metaHtml = metaItems.map(function(m) {
                            return `
                                <div class="col-md-6 mb-3">
                                    <div class="calendar-modal-meta-item">
                                        <div class="calendar-modal-meta-icon">
                                            <i class="${m.icon}"></i>
                                        </div>
                                        <div class="calendar-modal-meta-body">
                                            <span class="calendar-modal-meta-label">${m.label}</span>
                                            <span class="calendar-modal-meta-value">${escapeHtml(m.value)}</span>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('');

                        return `
                            <div class="card ${cardMargin} shadow-sm calendar-modal-card">
                                <div class="card-body p-3 bg-white">
                                    <div class="d-flex justify-content-between align-items-start pb-2 mb-3 border-bottom">
                                        <h6 class="font-weight-bold text-dark mb-0 pr-2" style="font-size: 0.98rem; line-height: 1.4; word-break: break-word;">
                                            ${escapeHtml(item.nama_kegiatan)}
                                        </h6>
                                        <span class="flex-shrink-0" style="background:#def7ec; color:#03543f; padding: 3px 10px; border-radius: 4px; font-size: 0.7rem; font-weight: 600; display: inline-block;">
                                            Disetujui
                                        </span>
                                    </div>
                                    <div class="row mb-n2">
                                        ${metaHtml}
                                    </div>
                                    <div class="text-right mt-3 pt-2 border-top">
                                        <a href="${item.url}" class="btn btn-sm bg-navy text-white shadow-sm px-3" style="border-radius: 6px; font-weight: 600; font-size: 0.78rem;">
                                            <i class="fas fa-external-link-alt mr-1"></i> Lihat Detail Rencana
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('');

                    $('#kalender-modal-body').html(html);
                    $('#modal-detail-kalender').modal('show');
                    return false;
                },
                eventDidMount: function(info) {
                    info.el.style.cursor = 'pointer';
                    var props = info.event.extendedProps;
                    if (props && props.items) {
                        var titles = props.items.map(function(it) { return '• ' + it.nama_kegiatan; }).join('\n');
                        info.el.setAttribute('title', props.count + ' Rencana Kegiatan Disetujui:\n' + titles);
                    }
                },
                displayEventTime: false,
                eventDisplay: 'block',
                dayMaxEvents: 2,
                moreLinkClick: 'popover',
                buttonText: {
                    today: 'Hari Ini',
                    month: 'Bulan',
                    list: 'Daftar'
                },
                noEventsText: 'Tidak ada kegiatan',
                loading: function(bool) {
                    calendarEl.style.opacity = bool ? '0.5' : '1';
                }
            });

            calendar.render();
            // === Leaflet.js: Peta Geotagging ===
            var mapData = @json($mapData);
            
            if (mapData.length > 0) {
                // Initialize map centered at first coordinate (minZoom: 2 agar pas menampilkan satu dunia tanpa terulang/terpotong)
                var map = L.map('leafletMap', {
                    minZoom: 2,
                    maxZoom: 20,
                    worldCopyJump: true
                }).setView([mapData[0].lat, mapData[0].lng], 9);

                // Base Layers: Standar (OSM) dan Satelit (Google Hybrid)
                var osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    minZoom: 2,
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                });

                var googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                    minZoom: 2,
                    maxZoom: 20,
                    attribution: '&copy; Google Maps'
                });

                osmLayer.addTo(map);

                var baseMaps = {
                    "Peta Standar": osmLayer,
                    "Satelit": googleHybrid
                };
                L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);

                // Setup custom marker icons
                function getMarkerIcon(color) {
                    return new L.Icon({
                        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-' + color + '.png',
                        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
                        iconSize: [25, 41],
                        iconAnchor: [12, 41],
                        popupAnchor: [1, -34],
                        shadowSize: [41, 41]
                    });
                }

                var icons = {
                    'disetujui': getMarkerIcon('green'),
                    'diajukan': getMarkerIcon('blue'),
                    'revisi': getMarkerIcon('gold'),
                    'ditolak': getMarkerIcon('red'),
                    'selesai': getMarkerIcon('grey'),
                    'draft': getMarkerIcon('black')
                };

                // Add markers
                var bounds = [];
                // Inisialisasi Marker Cluster Group
                var clusterGroup = L.markerClusterGroup({
                    spiderfyOnMaxZoom: true,
                    showCoverageOnHover: false,
                    zoomToBoundsOnClick: true
                });

                mapData.forEach(function(item) {
                    // Determine icon and color based on status
                    var markerIcon = icons[item.status] || getMarkerIcon('blue');
                    
                    var marker = L.marker([item.lat, item.lng], {icon: markerIcon}); // Hapus .addTo(map)
                    
                    var statusStyles = {
                        'draft': 'background:#f1f3f5; color:#495057;',
                        'diajukan': 'background:#e8f0fe; color:#1a56db;',
                        'revisi': 'background:#fff3cd; color:#856404;',
                        'ditolak': 'background:#fde8e8; color:#c81e1e;',
                        'disetujui': 'background:#def7ec; color:#03543f;',
                        'selesai': 'background:#e2e8f0; color:#334155;'
                    };
                    var activeStyle = statusStyles[item.status] || 'background:#f1f3f5; color:#495057;';
                    var popupContent = `
                        <div class="map-popup-card">
                            <div class="map-popup-header">
                                <h6 class="map-popup-title">${escapeHtml(item.nama)}</h6>
                                <span style="${activeStyle} padding: 2px 8px; border-radius: 4px; font-size: 0.68rem; font-weight: 600; display: inline-block; text-transform: capitalize;">
                                    ${escapeHtml((item.status || '').replace('_', ' '))}
                                </span>
                            </div>
                            <div class="map-popup-meta">
                                <div class="map-popup-meta-item">
                                    <i class="fas fa-map-marker-alt text-navy"></i>
                                    <span>${escapeHtml(item.desa)}</span>
                                </div>
                                <div class="map-popup-meta-item">
                                    <i class="far fa-calendar-alt text-navy"></i>
                                    <span>${escapeHtml(item.tanggal)}</span>
                                </div>
                                <div class="map-popup-meta-item">
                                    <i class="fas fa-user-circle text-navy"></i>
                                    <span>${escapeHtml(item.person)}</span>
                                </div>
                            </div>
                            <a href="${item.url}" class="btn btn-sm bg-navy text-white btn-block shadow-sm d-flex align-items-center justify-content-center" style="border-radius: 20px; font-size: 0.76rem; font-weight: 600; padding: 6px 12px; gap: 6px;">
                                <i class="fas fa-search"></i> Lihat Detail
                            </a>
                        </div>
                    `;
                    marker.bindPopup(popupContent, {
                        maxWidth: 290,
                        minWidth: 250
                    });
                    bounds.push([item.lat, item.lng]);
                    
                    // Simpan objek marker di dalam item untuk keperluan filter
                    item.markerObj = marker;
                    
                    // Masukkan ke cluster group
                    clusterGroup.addLayer(marker);
                });
                
                // Tambahkan cluster group ke peta utama
                map.addLayer(clusterGroup);

                // Setup Kontrol Pencarian dengan Rekomendasi (Geocoder)
                var geocoderControl = L.Control.geocoder({
                    geocoder: L.Control.Geocoder.arcgis(),
                    defaultMarkGeocode: false,
                    placeholder: "Cari kegiatan, lokasi, desa, pantai...",
                    geocoder: L.Control.Geocoder.nominatim({
                        geocodingQueryParams: { countrycodes: 'id' }
                    })
                })
                .on('markgeocode', function(e) {
                    map.fitBounds(e.geocode.bbox);
                })
                .addTo(map);



                // Ambil elemen input dari geocoder untuk filter marker lokal (Real-time)
                var geocoderInput = geocoderControl.getContainer().querySelector('input');
                geocoderInput.addEventListener('keyup', function(e) {
                    var text = e.target.value.toLowerCase();
                    clusterGroup.clearLayers();
                    
                    var newBounds = [];
                    var matchedMarkers = [];
                    
                    mapData.forEach(function(item) {
                        var nama = (item.nama || '').toLowerCase();
                        var desa = (item.desa || '').toLowerCase();
                        var person = (item.person || '').toLowerCase();
                        
                        if(nama.includes(text) || desa.includes(text) || person.includes(text)) {
                            matchedMarkers.push(item.markerObj);
                            newBounds.push([item.lat, item.lng]);
                        }
                    });

                    // Tambahkan marker yang cocok kembali ke map
                    if (matchedMarkers.length > 0) {
                        clusterGroup.addLayers(matchedMarkers);
                    }

                    // Zoom ke marker lokal jika ada
                    if (text !== '' && newBounds.length > 0) {
                        map.fitBounds(newBounds, {maxZoom: 15});
                    } else if (text === '' && bounds.length > 1) {
                        map.fitBounds(bounds);
                    }
                });

                // Fit map to markers if more than 1
                if (bounds.length > 1) {
                    map.fitBounds(bounds);
                }
            } else {
                document.getElementById('leafletMap').innerHTML = '<div class="d-flex justify-content-center align-items-center h-100 text-muted">Tidak ada data koordinat kegiatan.</div>';
            }
        });
    </script>
@endpush
