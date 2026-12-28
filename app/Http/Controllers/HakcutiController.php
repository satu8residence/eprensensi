<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;

class HakcutiController extends Controller
{
    private function getTerpakaiIzin($nik, $kode_cuti, $tahun): int|float
    {
        return 0 + DB::table('pengajuan_izin')
            ->where('nik', $nik)
            ->where('status', 'c')
            ->where('status_approved', 1)
            ->where('jenis_cuti', $kode_cuti)
            ->whereYear('tgl_izin', $tahun)
            ->sum(DB::raw('COALESCE(jmlhari, 0)'));
    }

    public function index(Request $request)
    {
        $nama_lengkap = $request->nama_lengkap;
        $tahun = $request->tahun;

        $query = DB::table('hrd_hak_cuti')
            ->join('karyawan', 'hrd_hak_cuti.nik', '=', 'karyawan.nik')
            ->join('hrd_jeniscuti', 'hrd_hak_cuti.kode_cuti', '=', 'hrd_jeniscuti.kode_cuti')
            ->select('hrd_hak_cuti.*', 'karyawan.nama_lengkap', 'hrd_jeniscuti.nama_cuti');

        if (!empty($nama_lengkap)) {
            $query->where('karyawan.nama_lengkap', 'like', '%' . $nama_lengkap . '%');
        }

        if (!empty($tahun)) {
            $query->where('hrd_hak_cuti.tahun', $tahun);
        }

        $hakcuti = $query->orderBy('hrd_hak_cuti.tahun', 'desc')
            ->orderBy('karyawan.nama_lengkap')
            ->get();

        $cutiTerpakaiRows = DB::table('pengajuan_izin')
            ->selectRaw('nik, jenis_cuti, YEAR(tgl_izin) as tahun, SUM(COALESCE(jmlhari, 0)) as total_terpakai')
            ->where('status', 'c')
            ->where('status_approved', 1)
            ->whereNotNull('jenis_cuti')
            ->groupBy('nik', 'jenis_cuti', DB::raw('YEAR(tgl_izin)'))
            ->get();

        $cutiTerpakaiMap = [];
        foreach ($cutiTerpakaiRows as $row) {
            $cutiTerpakaiMap[$row->nik][$row->jenis_cuti][(int) $row->tahun] = 0 + $row->total_terpakai;
        }

        foreach ($hakcuti as $d) {
            $terpakaiIzin = $cutiTerpakaiMap[$d->nik][$d->kode_cuti][(int) $d->tahun] ?? 0;
            $terpakaiTambahan = isset($d->cuti_terpakai_tambahan) ? (0 + $d->cuti_terpakai_tambahan) : 0;
            $terpakai = max(0, $terpakaiIzin + $terpakaiTambahan);
            $d->cuti_terpakai = $terpakai;
            $d->sisa_cuti = max(0, (0 + $d->jml_hari) - $terpakai);
        }

        $karyawan = DB::table('karyawan')->orderBy('nama_lengkap')->get();
        $jeniscuti = DB::table('hrd_jeniscuti')->orderBy('nama_cuti')->get();

        return view('hakcuti.index', compact('hakcuti', 'karyawan', 'jeniscuti'));
    }

    public function store(Request $request)
    {
        $nik = $request->nik;
        $kode_cuti = $request->kode_cuti;
        $tahun = $request->tahun;

        $terpakai_izin = $this->getTerpakaiIzin($nik, $kode_cuti, $tahun);
        $input_terpakai = $request->filled('cuti_terpakai') ? max(0, 0 + $request->cuti_terpakai) : $terpakai_izin;

        if ($request->input('input_target') === 'sisa' && $request->filled('sisa_cuti')) {
            $jml_hari = $input_terpakai + max(0, 0 + $request->sisa_cuti);
        } else {
            $jml_hari = max(0, 0 + $request->jml_hari);
        }

        $data = [
            'nik' => $nik,
            'kode_cuti' => $kode_cuti,
            'tahun' => $tahun,
            'jml_hari' => $jml_hari,
            'created_at' => now(),
            'updated_at' => now()
        ];

        if (Schema::hasColumn('hrd_hak_cuti', 'cuti_terpakai_tambahan')) {
            $data['cuti_terpakai_tambahan'] = $input_terpakai - $terpakai_izin;
        }

        // Cek duplicate
        $cek = DB::table('hrd_hak_cuti')
            ->where('nik', $nik)
            ->where('kode_cuti', $kode_cuti)
            ->where('tahun', $tahun)
            ->count();

        if ($cek > 0) {
            return Redirect::back()->with(['warning' => 'Data Hak Cuti Karyawan Tersebut Sudah Diatur untuk Tahun ' . $tahun]);
        }

        $simpan = DB::table('hrd_hak_cuti')->insert($data);
        if ($simpan) {
            return Redirect::back()->with(['success' => 'Data Hak Cuti Berhasil Disimpan']);
        } else {
            return Redirect::back()->with(['warning' => 'Data Hak Cuti Gagal Disimpan']);
        }
    }

    public function edit(Request $request)
    {
        $id = $request->id;
        $hakcuti = DB::table('hrd_hak_cuti')->where('id', $id)->first();
        $karyawan = DB::table('karyawan')->orderBy('nama_lengkap')->get();
        $jeniscuti = DB::table('hrd_jeniscuti')->orderBy('nama_cuti')->get();

        $cuti_terpakai = 0;
        $sisa_cuti = 0;
        if ($hakcuti) {
            $terpakai_izin = $this->getTerpakaiIzin($hakcuti->nik, $hakcuti->kode_cuti, $hakcuti->tahun);
            $terpakai_tambahan = isset($hakcuti->cuti_terpakai_tambahan) ? (0 + $hakcuti->cuti_terpakai_tambahan) : 0;
            $cuti_terpakai = max(0, $terpakai_izin + $terpakai_tambahan);
            $sisa_cuti = max(0, (0 + $hakcuti->jml_hari) - $cuti_terpakai);
        }

        return view('hakcuti.edit', compact('hakcuti', 'karyawan', 'jeniscuti', 'cuti_terpakai', 'sisa_cuti'));
    }

    public function update($id, Request $request)
    {
        $nik = $request->nik;
        $kode_cuti = $request->kode_cuti;
        $tahun = $request->tahun;

        $terpakai_izin = $this->getTerpakaiIzin($nik, $kode_cuti, $tahun);
        $input_terpakai = $request->filled('cuti_terpakai') ? max(0, 0 + $request->cuti_terpakai) : $terpakai_izin;

        if ($request->input('edit_target') === 'sisa' && $request->filled('sisa_cuti')) {
            $jml_hari = $input_terpakai + max(0, 0 + $request->sisa_cuti);
        } else {
            $jml_hari = max(0, 0 + $request->jml_hari);
        }

        $data = [
            'nik' => $nik,
            'kode_cuti' => $kode_cuti,
            'tahun' => $tahun,
            'jml_hari' => $jml_hari,
            'updated_at' => now()
        ];

        if (Schema::hasColumn('hrd_hak_cuti', 'cuti_terpakai_tambahan')) {
            $data['cuti_terpakai_tambahan'] = $input_terpakai - $terpakai_izin;
        }

        // Cek duplicate
        $cek = DB::table('hrd_hak_cuti')
            ->where('nik', $nik)
            ->where('kode_cuti', $kode_cuti)
            ->where('tahun', $tahun)
            ->where('id', '!=', $id)
            ->count();

        if ($cek > 0) {
            return Redirect::back()->with(['warning' => 'Data Hak Cuti Karyawan Tersebut Sudah Diatur untuk Tahun ' . $tahun]);
        }

        $update = DB::table('hrd_hak_cuti')->where('id', $id)->update($data);
        if ($update !== false) {
            return Redirect::back()->with(['success' => 'Data Hak Cuti Berhasil Di Update']);
        } else {
            return Redirect::back()->with(['warning' => 'Data Hak Cuti Gagal Di Update']);
        }
    }

    public function delete($id)
    {
        $hapus = DB::table('hrd_hak_cuti')->where('id', $id)->delete();
        if ($hapus) {
            return Redirect::back()->with(['success' => 'Data Hak Cuti Berhasil Di Hapus']);
        } else {
            return Redirect::back()->with(['warning' => 'Data Hak Cuti Gagal Di Hapus']);
        }
    }
}
