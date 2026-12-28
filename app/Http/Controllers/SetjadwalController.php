<?php

namespace App\Http\Controllers;

use App\Helpers\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;

class SetjadwalController extends Controller
{
    private function getNamaBulan(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
    }

    private function getHariSingkat(string $tanggal): string
    {
        $map = [
            'Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel',
            'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'
        ];
        return $map[date('D', strtotime($tanggal))] ?? '';
    }

    public function index(Request $request)
    {
        $bulan = (int) ($request->bulan ?: date('m'));
        $tahun = (int) ($request->tahun ?: date('Y'));
        $kode_dept = $request->kode_dept;
        $kode_cabang = $request->kode_cabang;
        $cari = trim((string) $request->cari);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('m');
        }
        if ($tahun < 2020 || $tahun > 2099) {
            $tahun = (int) date('Y');
        }

        $daysInMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth);

        $jam_kerja = DB::table('jam_kerja')->orderBy('kode_jam_kerja')->get();
        $jam_kerja_map = $jam_kerja->keyBy('kode_jam_kerja');

        $karyawanQuery = DB::table('karyawan')
            ->leftJoin('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept')
            ->select('karyawan.nik', 'karyawan.nama_lengkap', 'karyawan.kode_dept', 'karyawan.kode_cabang', 'departemen.nama_dept')
            ->orderBy('karyawan.nama_lengkap');

        if (!empty($kode_dept)) {
            $karyawanQuery->where('karyawan.kode_dept', $kode_dept);
        }
        if (!empty($kode_cabang)) {
            $karyawanQuery->where('karyawan.kode_cabang', $kode_cabang);
        }
        if ($cari !== '') {
            $karyawanQuery->where(function ($q) use ($cari) {
                $q->where('karyawan.nik', 'like', "%{$cari}%")
                  ->orWhere('karyawan.nama_lengkap', 'like', "%{$cari}%");
            });
        }

        $karyawan = $karyawanQuery->get();

        $monthlyRows = DB::table('konfigurasi_jk_karyawan_by_date')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->get();

        $jadwalBulanan = [];
        foreach ($monthlyRows as $row) {
            $day = (int) date('j', strtotime($row->tanggal));
            $jadwalBulanan[$row->nik][$day] = $row->kode_jam_kerja;
        }

        $departemen = DB::table('departemen')->orderBy('nama_dept')->get();
        $cabang = DB::table('cabang')->orderBy('nama_cabang')->get();
        $namabulan = $this->getNamaBulan();

        // Data jadwal mingguan (legacy CSV)
        $jadwal_kerja = DB::table('jadwal_kerja')->orderBy('kode_jadwal')->get();
        $setjadwal = DB::table('konfigurasi_jadwalkerja')
            ->orderBy('dari', 'desc')
            ->paginate(10);

        return view('konfigurasi.setjadwal', compact(
            'bulan',
            'tahun',
            'kode_dept',
            'kode_cabang',
            'cari',
            'daysInMonth',
            'namabulan',
            'jam_kerja',
            'jam_kerja_map',
            'karyawan',
            'jadwalBulanan',
            'departemen',
            'cabang',
            'jadwal_kerja',
            'setjadwal'
        ));
    }

    public function downloadTemplateBulanan(Request $request)
    {
        $bulan = (int) ($request->bulan ?: date('m'));
        $tahun = (int) ($request->tahun ?: date('Y'));
        $kode_dept = $request->kode_dept;
        $kode_cabang = $request->kode_cabang;

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('m');
        }
        if ($tahun < 2020 || $tahun > 2099) {
            $tahun = (int) date('Y');
        }

        $daysInMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth);
        $namabulan = $this->getNamaBulan();
        $bulanLabel = $namabulan[$bulan] ?? (string) $bulan;

        $karyawanQuery = DB::table('karyawan')
            ->leftJoin('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept')
            ->select('karyawan.nik', 'karyawan.nama_lengkap', 'departemen.nama_dept')
            ->orderBy('karyawan.nama_lengkap');

        if (!empty($kode_dept)) {
            $karyawanQuery->where('karyawan.kode_dept', $kode_dept);
        }
        if (!empty($kode_cabang)) {
            $karyawanQuery->where('karyawan.kode_cabang', $kode_cabang);
        }

        $karyawan = $karyawanQuery->get();

        $existingRows = DB::table('konfigurasi_jk_karyawan_by_date')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->get();

        $existingMap = [];
        foreach ($existingRows as $r) {
            $d = (int) date('j', strtotime($r->tanggal));
            $existingMap[$r->nik][$d] = $r->kode_jam_kerja;
        }

        // Sheet 1: Jadwal Bulanan
        $sheet1Rows = [];
        $sheet1Rows[] = [
            ['value' => "JADWAL KERJA BULANAN - {$bulanLabel} {$tahun} (Isi Kode Jam Kerja atau OFF untuk libur; lihat Sheet 'Kode Shift')", 'style' => 1]
        ];

        $headerRow = [
            ['value' => 'NIK', 'style' => 2],
            ['value' => 'NAMA LENGKAP', 'style' => 2],
            ['value' => 'DEPARTEMEN', 'style' => 2],
        ];
        $dayNameRow = [
            ['value' => '', 'style' => 3],
            ['value' => 'Hari ->', 'style' => 3],
            ['value' => '', 'style' => 3],
        ];
        $colWidths = [16, 28, 18];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $tgl = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
            $headerRow[] = ['value' => (string) $d, 'style' => 2];
            $dayNameRow[] = ['value' => $this->getHariSingkat($tgl), 'style' => 3];
            $colWidths[] = 8;
        }

        $sheet1Rows[] = $headerRow;
        $sheet1Rows[] = $dayNameRow;

        foreach ($karyawan as $k) {
            $row = [
                ['value' => (string) $k->nik, 'style' => 4],
                ['value' => (string) $k->nama_lengkap, 'style' => 4],
                ['value' => (string) ($k->nama_dept ?? '-'), 'style' => 4],
            ];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $val = $existingMap[$k->nik][$d] ?? '';
                $style = (strtoupper($val) === 'OFF') ? 5 : 6;
                $row[] = ['value' => (string) $val, 'style' => $style];
            }
            $sheet1Rows[] = $row;
        }

        // Sheet 2: Kode Shift Reference
        $jamKerjaList = DB::table('jam_kerja')->orderBy('kode_jam_kerja')->get();
        $sheet2Rows = [
            [
                ['value' => 'DAFTAR KODE JAM KERJA / SHIFT (REFERENSI PENGISIAN)', 'style' => 1]
            ],
            [
                ['value' => 'KODE JAM KERJA', 'style' => 2],
                ['value' => 'NAMA SHIFT / JAM KERJA', 'style' => 2],
                ['value' => 'JAM MASUK', 'style' => 2],
                ['value' => 'JAM PULANG', 'style' => 2],
                ['value' => 'LINTAS HARI', 'style' => 2],
            ],
            [
                ['value' => 'OFF', 'style' => 5],
                ['value' => 'Libur / Hari Tidak Masuk Kerja', 'style' => 4],
                ['value' => '-', 'style' => 6],
                ['value' => '-', 'style' => 6],
                ['value' => '-', 'style' => 6],
            ],
        ];

        foreach ($jamKerjaList as $jk) {
            $sheet2Rows[] = [
                ['value' => (string) $jk->kode_jam_kerja, 'style' => 6],
                ['value' => (string) $jk->nama_jam_kerja, 'style' => 4],
                ['value' => date('H:i', strtotime($jk->jam_masuk)), 'style' => 6],
                ['value' => date('H:i', strtotime($jk->jam_pulang)), 'style' => 6],
                ['value' => $jk->lintashari == 1 ? 'Ya' : 'Tidak', 'style' => 6],
            ];
        }

        $tmpFile = SimpleXlsx::build([
            [
                'name' => 'Jadwal Bulanan',
                'rows' => $sheet1Rows,
                'colWidths' => $colWidths,
                'freeze' => ['col' => 2, 'row' => 3],
            ],
            [
                'name' => 'Kode Shift',
                'rows' => $sheet2Rows,
                'colWidths' => [18, 34, 14, 14, 14],
            ],
        ]);

        $filename = 'template_jadwal_' . strtolower($bulanLabel) . '_' . $tahun . '.xlsx';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function storeBulanan(Request $request)
    {
        $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'tahun' => 'required|integer|min:2020|max:2099',
            'file_excel' => 'required|file|max:5120',
        ]);

        $file = $request->file('file_excel');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return Redirect::back()->with(['warning' => 'Format file harus Excel (.xlsx) atau CSV (.csv).']);
        }

        $bulan = (int) $request->bulan;
        $tahun = (int) $request->tahun;
        $daysInMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));

        try {
            $rows = $ext === 'xlsx'
                ? SimpleXlsx::parse($file->getRealPath())
                : $this->parseCsvRows($file->getRealPath());
        } catch (\Throwable $e) {
            return Redirect::back()->with(['warning' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
        }

        if (empty($rows)) {
            return Redirect::back()->with(['warning' => 'File Excel kosong atau tidak terbaca.']);
        }

        // Cari baris header (yang kolom pertamanya bertuliskan NIK)
        $headerRowIdx = null;
        $dayColMap = []; // colIndex => dayNumber (1..daysInMonth)

        foreach ($rows as $idx => $row) {
            $firstCol = strtoupper(trim((string) ($row[0] ?? '')));
            if ($firstCol === 'NIK') {
                $headerRowIdx = $idx;
                foreach ($row as $colIdx => $cellVal) {
                    if ($colIdx === 0) {
                        continue;
                    }
                    $cellStr = trim((string) $cellVal);
                    if (preg_match('/^(\d{1,2})\b/', $cellStr, $m)) {
                        $dayNum = (int) $m[1];
                        if ($dayNum >= 1 && $dayNum <= $daysInMonth) {
                            $dayColMap[$colIdx] = $dayNum;
                        }
                    }
                }
                break;
            }
        }

        if ($headerRowIdx === null || empty($dayColMap)) {
            return Redirect::back()->with(['warning' => 'Format header tidak sesuai. Pastikan ada baris header dengan kolom NIK dan kolom tanggal 1 s/d ' . $daysInMonth . '.']);
        }

        $validNiks = DB::table('karyawan')->pluck('nik')->mapWithKeys(function ($nik) {
            return [strtoupper(trim($nik)) => $nik];
        })->toArray();

        $validShifts = DB::table('jam_kerja')->pluck('kode_jam_kerja')->mapWithKeys(function ($kode) {
            return [strtoupper(trim($kode)) => $kode];
        })->toArray();

        $now = now();
        $upsertRows = [];
        $processedEmployees = [];
        $unknownNiks = [];
        $invalidCodes = [];

        for ($i = $headerRowIdx + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rawNik = trim((string) ($row[0] ?? ''));
            if ($rawNik === '') {
                continue;
            }

            $nikKey = strtoupper($rawNik);
            if (!isset($validNiks[$nikKey])) {
                if (count($unknownNiks) < 10) {
                    $unknownNiks[] = $rawNik;
                }
                continue;
            }

            $nik = $validNiks[$nikKey];
            $rowHasData = false;

            foreach ($dayColMap as $colIdx => $dayNum) {
                $rawVal = strtoupper(trim((string) ($row[$colIdx] ?? '')));
                if ($rawVal === '') {
                    continue;
                }

                if ($rawVal === 'OFF' || $rawVal === 'LIBUR') {
                    $kodeShift = 'OFF';
                } elseif (isset($validShifts[$rawVal])) {
                    $kodeShift = $validShifts[$rawVal];
                } else {
                    if (count($invalidCodes) < 10) {
                        $invalidCodes[] = "NIK {$nik} tgl {$dayNum} ('{$rawVal}')";
                    }
                    continue;
                }

                $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $dayNum);
                $upsertRows[] = [
                    'nik' => $nik,
                    'tanggal' => $tanggal,
                    'kode_jam_kerja' => $kodeShift,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $rowHasData = true;
            }

            if ($rowHasData) {
                $processedEmployees[$nik] = true;
            }
        }

        if (empty($upsertRows)) {
            $msg = 'Tidak ada data jadwal yang valid untuk disimpan.';
            if (!empty($invalidCodes)) {
                $msg .= ' Kode tidak dikenal: ' . implode(', ', $invalidCodes);
            }
            if (!empty($unknownNiks)) {
                $msg .= ' NIK tidak ditemukan: ' . implode(', ', $unknownNiks);
            }
            return Redirect::back()->with(['warning' => $msg]);
        }

        try {
            DB::beginTransaction();
            foreach (array_chunk($upsertRows, 500) as $chunk) {
                DB::table('konfigurasi_jk_karyawan_by_date')->upsert(
                    $chunk,
                    ['nik', 'tanggal'],
                    ['kode_jam_kerja', 'updated_at']
                );
            }
            DB::commit();

            $empCount = count($processedEmployees);
            $cellCount = count($upsertRows);
            $namabulan = $this->getNamaBulan();
            $bulanLabel = $namabulan[$bulan] ?? $bulan;

            $msg = "Jadwal bulan {$bulanLabel} {$tahun} berhasil diimport: {$cellCount} jadwal harian untuk {$empCount} karyawan.";
            if (!empty($invalidCodes)) {
                $msg .= ' Catatan - kode dilewati karena tidak dikenal: ' . implode(', ', $invalidCodes) . '.';
            }
            if (!empty($unknownNiks)) {
                $msg .= ' NIK tidak ditemukan: ' . implode(', ', $unknownNiks) . '.';
            }

            return Redirect::to('/konfigurasi/setjadwal?bulan=' . $bulan . '&tahun=' . $tahun)
                ->with(['success' => $msg]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return Redirect::back()->with(['warning' => 'Gagal menyimpan jadwal bulanan: ' . $e->getMessage()]);
        }
    }

    public function deleteBulanan(Request $request)
    {
        $request->validate([
            'bulan' => 'required|integer|min:1|max:12',
            'tahun' => 'required|integer|min:2020|max:2099',
        ]);

        $bulan = (int) $request->bulan;
        $tahun = (int) $request->tahun;
        $daysInMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan)));
        $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
        $endDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth);

        $query = DB::table('konfigurasi_jk_karyawan_by_date')
            ->whereBetween('tanggal', [$startDate, $endDate]);

        if (!empty($request->kode_dept) || !empty($request->kode_cabang)) {
            $niksQuery = DB::table('karyawan');
            if (!empty($request->kode_dept)) {
                $niksQuery->where('kode_dept', $request->kode_dept);
            }
            if (!empty($request->kode_cabang)) {
                $niksQuery->where('kode_cabang', $request->kode_cabang);
            }
            $query->whereIn('nik', $niksQuery->pluck('nik'));
        }

        $deleted = $query->delete();
        $namabulan = $this->getNamaBulan();
        $bulanLabel = $namabulan[$bulan] ?? $bulan;

        return Redirect::to('/konfigurasi/setjadwal?bulan=' . $bulan . '&tahun=' . $tahun)
            ->with(['success' => "Berhasil menghapus {$deleted} data jadwal harian untuk bulan {$bulanLabel} {$tahun}."]);
    }

    private function parseCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);
        $delimiter = ';';
        if ($firstLine !== false && strpos($firstLine, ',') !== false && strpos($firstLine, ';') === false) {
            $delimiter = ',';
        }
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    public function downloadTemplate()
    {
        $karyawan = DB::table('karyawan')->orderBy('nama_lengkap')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_jadwal_shift.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function () use ($karyawan) {
            $file = fopen('php://output', 'w');

            // Excel-friendly CSV using semicolon delimiter
            fputcsv($file, ['nik', 'nama_lengkap', 'kode_jadwal (JD01/JD02/JD03/JD04)'], ';');

            foreach ($karyawan as $k) {
                fputcsv($file, [$k->nik, $k->nama_lengkap, ''], ';');
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'dari' => 'required|date',
            'sampai' => 'required|date',
            'file_csv' => 'required|file|mimes:csv,txt'
        ]);

        $dari = $request->dari;
        $sampai = $request->sampai;

        // Generate dynamic unique kode_setjadwal (max 10 chars)
        $kode_setjadwal = 'SJ' . date('md', strtotime($dari)) . rand(10, 99);

        // Check if there is an overlapping date range already
        $cek_overlap = DB::table('konfigurasi_jadwalkerja')
            ->where(function ($query) use ($dari, $sampai) {
                $query->whereBetween('dari', [$dari, $sampai])
                      ->orWhereBetween('sampai', [$dari, $sampai]);
            })->first();

        if ($cek_overlap) {
            return Redirect::back()->with(['warning' => 'Tanggal tersebut sudah dikonfigurasi sebelumnya pada kode: ' . $cek_overlap->kode_setjadwal]);
        }

        try {
            DB::beginTransaction();

            DB::table('konfigurasi_jadwalkerja')->insert([
                'kode_setjadwal' => $kode_setjadwal,
                'dari' => $dari,
                'sampai' => $sampai,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $file = $request->file('file_csv');
            $path = $file->getRealPath();
            $handle = fopen($path, 'r');

            // Autodetect delimiter (semicolon or comma)
            $firstLine = fgets($handle);
            $delimiter = ';';
            if (strpos($firstLine, ',') !== false && strpos($firstLine, ';') === false) {
                $delimiter = ',';
            }
            rewind($handle);

            // Skip header
            fgetcsv($handle, 0, $delimiter);

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (empty($row[0])) {
                    continue;
                }

                $nik = trim($row[0]);
                $kode_jadwal = isset($row[2]) ? trim($row[2]) : '';

                if (!empty($nik) && !empty($kode_jadwal)) {
                    // Verify if NIK exists
                    $cek_karyawan = DB::table('karyawan')->where('nik', $nik)->first();
                    // Verify if kode_jadwal exists
                    $cek_jadwal = DB::table('jadwal_kerja')->where('kode_jadwal', $kode_jadwal)->first();

                    if ($cek_karyawan && $cek_jadwal) {
                        DB::table('konfigurasi_jadwalkerja_detail')->insert([
                            'kode_setjadwal' => $kode_setjadwal,
                            'nik' => $nik,
                            'kode_jadwal' => $kode_jadwal,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }
                }
            }

            fclose($handle);
            DB::commit();

            return Redirect::back()->with(['success' => 'Jadwal Shift Berhasil Diupload']);
        } catch (\Exception $e) {
            DB::rollBack();
            return Redirect::back()->with(['warning' => 'Gagal mengupload jadwal shift: ' . $e->getMessage()]);
        }
    }

    public function delete($kode_setjadwal)
    {
        $hapus = DB::table('konfigurasi_jadwalkerja')->where('kode_setjadwal', $kode_setjadwal)->delete();
        if ($hapus) {
            return Redirect::back()->with(['success' => 'Konfigurasi Jadwal Berhasil Dihapus']);
        } else {
            return Redirect::back()->with(['warning' => 'Konfigurasi Jadwal Gagal Dihapus']);
        }
    }
}
