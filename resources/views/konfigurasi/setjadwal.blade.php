@extends('layouts.admin.tabler')
@section('content')
<style>
    .table-jadwal-bulanan th,
    .table-jadwal-bulanan td {
        white-space: nowrap;
        font-size: 12px;
        padding: 6px 8px;
        vertical-align: middle;
    }
    .sticky-col-nik {
        position: sticky;
        left: 0;
        background: #fff;
        z-index: 2;
    }
    .sticky-col-nama {
        position: sticky;
        left: 110px;
        background: #fff;
        z-index: 2;
        box-shadow: 2px 0 4px rgba(0, 0, 0, 0.05);
    }
    thead .sticky-col-nik,
    thead .sticky-col-nama {
        background: #f8fafc;
        z-index: 3;
    }
</style>
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">
                    Jadwal Shift Karyawan
                </h2>
            </div>
        </div>
    </div>
</div>
<div class="page-body">
    <div class="container-xl">
        <div class="row">
            <div class="col-12">
                @if (Session::get('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    <div>{{ Session::get('success') }}</div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div>
                @endif

                @if (Session::get('warning'))
                <div class="alert alert-warning alert-dismissible" role="alert">
                    <div>{{ Session::get('warning') }}</div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                    <li class="nav-item">
                        <a href="#tab-bulanan" class="nav-link active" data-bs-toggle="tab">
                            Jadwal Bulanan (Excel .xlsx)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tab-mingguan" class="nav-link" data-bs-toggle="tab">
                            Jadwal Mingguan (CSV)
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    {{-- TAB 1: JADWAL BULANAN EXCEL --}}
                    <div class="tab-pane active show" id="tab-bulanan">
                        <form action="/konfigurasi/setjadwal" method="GET" class="mb-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-2 col-6">
                                    <label class="form-label">Bulan</label>
                                    <select name="bulan" id="filter_bulan" class="form-select">
                                        @foreach ($namabulan as $num => $nama)
                                        <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-6">
                                    <label class="form-label">Tahun</label>
                                    <select name="tahun" id="filter_tahun" class="form-select">
                                        @for ($thn = date('Y') - 1; $thn <= date('Y') + 2; $thn++)
                                        <option value="{{ $thn }}" {{ $tahun == $thn ? 'selected' : '' }}>{{ $thn }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Departemen</label>
                                    <select name="kode_dept" id="filter_dept" class="form-select">
                                        <option value="">Semua Departemen</option>
                                        @foreach ($departemen as $d)
                                        <option value="{{ $d->kode_dept }}" {{ $kode_dept == $d->kode_dept ? 'selected' : '' }}>{{ $d->nama_dept }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Cabang</label>
                                    <select name="kode_cabang" id="filter_cabang" class="form-select">
                                        <option value="">Semua Cabang</option>
                                        @foreach ($cabang as $c)
                                        <option value="{{ $c->kode_cabang }}" {{ $kode_cabang == $c->kode_cabang ? 'selected' : '' }}>{{ $c->nama_cabang }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Cari NIK / Nama</label>
                                    <input type="text" name="cari" class="form-control" value="{{ $cari }}" placeholder="NIK atau Nama">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-secondary w-100">
                                        Tampilkan
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <a href="#" class="btn btn-primary" id="btnUploadBulanan">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-upload" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"></path>
                                    <polyline points="7 9 12 4 17 9"></polyline>
                                    <line x1="12" y1="4" x2="12" y2="16"></line>
                                </svg>
                                Import Jadwal 1 Bulan (Excel)
                            </a>
                            <a href="/konfigurasi/setjadwal/download-template-bulanan?bulan={{ $bulan }}&tahun={{ $tahun }}&kode_dept={{ $kode_dept }}&kode_cabang={{ $kode_cabang }}" class="btn btn-success" id="btnDownloadBulanan">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-download" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"></path>
                                    <polyline points="7 11 12 16 17 11"></polyline>
                                    <line x1="12" y1="4" x2="12" y2="16"></line>
                                </svg>
                                Download Template Excel (.xlsx)
                            </a>
                            <form action="/konfigurasi/setjadwal/delete-bulanan" method="POST" class="d-inline" id="frmDeleteBulanan">
                                @csrf
                                <input type="hidden" name="bulan" value="{{ $bulan }}">
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <input type="hidden" name="kode_dept" value="{{ $kode_dept }}">
                                <input type="hidden" name="kode_cabang" value="{{ $kode_cabang }}">
                                <button type="button" class="btn btn-outline-danger" id="btnHapusBulanan">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-trash" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                        <line x1="4" y1="6" x2="20" y2="6"></line>
                                        <path d="M4 6l1-1a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2l1 1"></path>
                                        <path d="M9 11v6"></path>
                                        <path d="M13 11v6"></path>
                                        <path d="M5 6v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2V6"></path>
                                    </svg>
                                    Reset Jadwal Bulan Ini
                                </button>
                            </form>
                        </div>

                        <div class="alert alert-info mb-3">
                            <strong>Panduan Pengisian Excel Jadwal 1 Bulan ({{ $namabulan[$bulan] }} {{ $tahun }}):</strong>
                            <ul class="mb-1 mt-1">
                                <li>Klik <strong>Download Template Excel (.xlsx)</strong> untuk mengunduh format matriks tanggal <strong>1 s/d {{ $daysInMonth }}</strong> (termasuk sheet referensi <em>Kode Shift</em>).</li>
                                <li>Isi sel tiap tanggal dengan <strong>Kode Jam Kerja</strong> di bawah ini, atau isi <span class="badge bg-danger text-white">OFF</span> untuk <strong>Hari Libur</strong>.</li>
                                <li>Sel yang dikosongkan tidak akan mengubah jadwal yang sudah ada.</li>
                            </ul>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <span class="badge bg-danger text-white">OFF = Libur / Tidak Masuk</span>
                                @foreach ($jam_kerja as $jk)
                                <span class="badge bg-blue-lt">
                                    <strong>{{ $jk->kode_jam_kerja }}</strong>: {{ $jk->nama_jam_kerja }} ({{ date('H:i', strtotime($jk->jam_masuk)) }} - {{ date('H:i', strtotime($jk->jam_pulang)) }}{{ $jk->lintashari == 1 ? ', Lintas Hari' : '' }})
                                </span>
                                @endforeach
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-jadwal-bulanan">
                                <thead>
                                    <tr>
                                        <th class="sticky-col-nik" style="min-width: 110px;">NIK</th>
                                        <th class="sticky-col-nama" style="min-width: 180px;">Nama Lengkap</th>
                                        <th>Dept</th>
                                        @for ($d = 1; $d <= $daysInMonth; $d++)
                                        @php
                                            $tglLoop = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                                            $dayCode = date('D', strtotime($tglLoop));
                                            $hariSingkat = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'][$dayCode] ?? '';
                                            $isWeekend = ($dayCode === 'Sun');
                                        @endphp
                                        <th class="text-center {{ $isWeekend ? 'bg-red-lt text-danger' : '' }}">
                                            <div>{{ $d }}</div>
                                            <small class="fw-normal">{{ $hariSingkat }}</small>
                                        </th>
                                        @endfor
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($karyawan as $k)
                                    <tr>
                                        <td class="sticky-col-nik fw-bold">{{ $k->nik }}</td>
                                        <td class="sticky-col-nama">{{ $k->nama_lengkap }}</td>
                                        <td>{{ $k->nama_dept ?? '-' }}</td>
                                        @for ($d = 1; $d <= $daysInMonth; $d++)
                                        @php
                                            $kode = $jadwalBulanan[$k->nik][$d] ?? null;
                                        @endphp
                                        <td class="text-center">
                                            @if ($kode === null)
                                                <span class="text-muted">-</span>
                                            @elseif (strtoupper($kode) === 'OFF')
                                                <span class="badge bg-danger text-white" title="Libur / Tidak Masuk">OFF</span>
                                            @else
                                                @php
                                                    $infoJk = $jam_kerja_map[$kode] ?? null;
                                                    $tooltip = $infoJk
                                                        ? $infoJk->nama_jam_kerja . ' (' . date('H:i', strtotime($infoJk->jam_masuk)) . ' - ' . date('H:i', strtotime($infoJk->jam_pulang)) . ')'
                                                        : $kode;
                                                @endphp
                                                <span class="badge bg-primary-lt" title="{{ $tooltip }}">{{ $kode }}</span>
                                            @endif
                                        </td>
                                        @endfor
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="{{ 3 + $daysInMonth }}" class="text-center text-muted">Tidak ada data karyawan.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 2: JADWAL MINGGUAN CSV (LEGACY) --}}
                    <div class="tab-pane" id="tab-mingguan">
                        <div class="row">
                            <div class="col-12">
                                <a href="#" class="btn btn-primary" id="btnTambahSetJadwal">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-upload" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                        <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"></path>
                                        <polyline points="7 9 12 4 17 9"></polyline>
                                        <line x1="12" y1="4" x2="12" y2="16"></line>
                                    </svg>
                                    Upload Jadwal Shift Mingguan (CSV)
                                </a>
                                <a href="/konfigurasi/setjadwal/download-template" class="btn btn-success ms-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-download" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                        <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"></path>
                                        <polyline points="7 11 12 16 17 11"></polyline>
                                        <line x1="12" y1="4" x2="12" y2="16"></line>
                                    </svg>
                                    Download Template CSV
                                </a>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <strong>Informasi Kode Jadwal Shift (Mingguan):</strong>
                                    <ul class="mb-0">
                                        @foreach($jadwal_kerja as $jk)
                                            <li><strong>{{ $jk->kode_jadwal }}</strong>: {{ $jk->nama_jadwal }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Kode Set Jadwal</th>
                                            <th>Tanggal Mulai (Senin)</th>
                                            <th>Tanggal Selesai (Minggu)</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($setjadwal as $d)
                                        <tr>
                                            <td>{{ $loop->iteration + $setjadwal->firstItem() - 1 }}</td>
                                            <td>{{ $d->kode_setjadwal }}</td>
                                            <td>{{ date('d-m-Y', strtotime($d->dari)) }}</td>
                                            <td>{{ date('d-m-Y', strtotime($d->sampai)) }}</td>
                                            <td>
                                                <form action="/konfigurasi/setjadwal/{{ $d->kode_setjadwal }}/delete" method="POST" class="delete-form" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-danger btn-sm delete-confirm">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="mt-2">
                                    {{ $setjadwal->links('vendor.pagination.bootstrap-5') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Upload Bulanan (.xlsx) --}}
<div class="modal modal-blur fade" id="modal-uploadbulanan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Jadwal Kerja 1 Bulan (Excel)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="/konfigurasi/setjadwal/store-bulanan" method="POST" id="frmUploadBulanan" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Bulan</label>
                                <select name="bulan" class="form-select" required>
                                    @foreach ($namabulan as $num => $nama)
                                    <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label class="form-label">Tahun</label>
                                <select name="tahun" class="form-select" required>
                                    @for ($thn = date('Y') - 1; $thn <= date('Y') + 2; $thn++)
                                    <option value="{{ $thn }}" {{ $tahun == $thn ? 'selected' : '' }}>{{ $thn }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group mb-3">
                                <label class="form-label">File Excel (.xlsx)</label>
                                <input type="file" name="file_excel" class="form-control" accept=".xlsx,.csv" required>
                                <small class="form-hint">Gunakan template Excel (.xlsx) yang sudah disediakan. Isi <strong>OFF</strong> untuk hari libur.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12">
                            <button class="btn btn-primary w-100" type="submit">
                                Upload & Simpan Jadwal Bulanan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal Upload Mingguan (CSV) --}}
<div class="modal modal-blur fade" id="modal-uploadjadwal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Jadwal Shift Mingguan (CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="/konfigurasi/setjadwal/store" method="POST" id="frmUploadJadwal" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group mb-3">
                                <label class="form-label">Tanggal Mulai (Hari Senin)</label>
                                <input type="date" id="dari" name="dari" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group mb-3">
                                <label class="form-label">Tanggal Selesai (Hari Minggu)</label>
                                <input type="date" id="sampai" name="sampai" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group mb-3">
                                <label class="form-label">File Excel (CSV)</label>
                                <input type="file" name="file_csv" class="form-control" accept=".csv,.txt" required>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12">
                            <button class="btn btn-primary w-100" type="submit">
                                Simpan & Upload
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $(function() {
        $("#btnUploadBulanan").click(function(e) {
            e.preventDefault();
            $("#modal-uploadbulanan").modal("show");
        });

        $("#btnTambahSetJadwal").click(function(e) {
            e.preventDefault();
            $("#modal-uploadjadwal").modal("show");
        });

        $("#btnHapusBulanan").click(function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Reset Jadwal Bulan Ini?',
                text: "Semua jadwal harian pada bulan {{ $namabulan[$bulan] }} {{ $tahun }} (sesuai filter) akan dihapus permanen!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $("#frmDeleteBulanan").submit();
                }
            });
        });

        $("#dari").change(function() {
            var dateVal = $(this).val();
            if (dateVal) {
                var date = new Date(dateVal);
                date.setDate(date.getDate() + 6);
                var year = date.getFullYear();
                var month = String(date.getMonth() + 1).padStart(2, '0');
                var day = String(date.getDate()).padStart(2, '0');
                $("#sampai").val(year + '-' + month + '-' + day);
            }
        });

        $(".delete-confirm").click(function(e) {
            var form = $(this).closest('form');
            e.preventDefault();
            Swal.fire({
                title: 'Apakah Anda Yakin Data Ini Mau Di Hapus ?',
                text: "Jika Ya Maka Konfigurasi Jadwal Minggu Ini Akan Dihapus Permanent",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus!'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
