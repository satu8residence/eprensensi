<form action="/hakcuti/{{ $hakcuti->id }}/update" method="POST" id="frmHakCutiEdit">
    @csrf
    <div class="row">
        <div class="col-12">
            <div class="form-group mb-3">
                <label class="form-label">Karyawan</label>
                <select name="nik" id="nik_edit" class="form-select">
                    <option value="">Pilih Karyawan</option>
                    @foreach ($karyawan as $k)
                        <option value="{{ $k->nik }}" {{ $hakcuti->nik == $k->nik ? 'selected' : '' }}>{{ $k->nik }} - {{ $k->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group mb-3">
                <label class="form-label">Jenis Cuti</label>
                <select name="kode_cuti" id="kode_cuti_edit" class="form-select">
                    <option value="">Pilih Jenis Cuti</option>
                    @foreach ($jeniscuti as $jc)
                        <option value="{{ $jc->kode_cuti }}" {{ $hakcuti->kode_cuti == $jc->kode_cuti ? 'selected' : '' }}>{{ $jc->nama_cuti }} (Bawaan: {{ $jc->jml_hari }} Hari)</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="form-group mb-3">
                <label class="form-label">Tahun</label>
                <select name="tahun" id="tahun_edit" class="form-select">
                    <option value="">Pilih Tahun</option>
                    @php
                    $tahunskrg = date("Y");
                    @endphp
                    @for ($t=$tahunskrg-1; $t<=$tahunskrg+2; $t++)
                        <option value="{{ $t }}" {{ $hakcuti->tahun == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endfor
                </select>
            </div>
        </div>
    </div>
    <input type="hidden" name="edit_target" id="edit_target" value="jatah">
    <div class="row">
        <div class="col-4">
            <div class="form-group mb-3">
                <label class="form-label">Jatah Cuti</label>
                <input type="number" min="0" id="jml_hari_edit" value="{{ $hakcuti->jml_hari }}" class="form-control" name="jml_hari" placeholder="Contoh: 12">
            </div>
        </div>
        <div class="col-4">
            <div class="form-group mb-3">
                <label class="form-label">Cuti Terpakai</label>
                <input type="number" min="0" id="cuti_terpakai_edit" value="{{ $cuti_terpakai }}" class="form-control" name="cuti_terpakai" placeholder="Contoh: 0">
            </div>
        </div>
        <div class="col-4">
            <div class="form-group mb-3">
                <label class="form-label">Sisa Cuti</label>
                <input type="number" min="0" id="sisa_cuti_edit" value="{{ $sisa_cuti }}" class="form-control" name="sisa_cuti" placeholder="Contoh: 10">
            </div>
        </div>
    </div>
    <small class="text-muted d-block mb-3">Anda bisa mengedit <strong>Jatah Cuti</strong>, <strong>Cuti Terpakai</strong>, maupun <strong>Sisa Cuti</strong> — nilainya akan menyesuaikan otomatis.</small>

    <div class="row mt-2">
        <div class="col-12">
            <div class="form-group">
                <button class="btn btn-primary w-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-send" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                        <path d="M10 14l11 -11"></path>
                        <path d="M21 3l-6.5 18a.55 .55 0 0 1 -1 0l-3.5 -7l-7 -3.5a.55 .55 0 0 1 0 -1l18 -6.5"></path>
                    </svg>
                    Simpan
                </button>
            </div>
        </div>
    </div>
</form>

<script>
    $(function() {
        $("#sisa_cuti_edit").on("input", function() {
            $("#edit_target").val("sisa");
            var terpakai = Math.max(0, Number($("#cuti_terpakai_edit").val()) || 0);
            var sisa = Math.max(0, Number($(this).val()) || 0);
            $("#jml_hari_edit").val(terpakai + sisa);
        });

        $("#jml_hari_edit").on("input", function() {
            $("#edit_target").val("jatah");
            var terpakai = Math.max(0, Number($("#cuti_terpakai_edit").val()) || 0);
            var jatah = Math.max(0, Number($(this).val()) || 0);
            $("#sisa_cuti_edit").val(Math.max(0, jatah - terpakai));
        });

        $("#cuti_terpakai_edit").on("input", function() {
            $("#edit_target").val("jatah");
            var terpakai = Math.max(0, Number($(this).val()) || 0);
            var jatah = Math.max(0, Number($("#jml_hari_edit").val()) || 0);
            $("#sisa_cuti_edit").val(Math.max(0, jatah - terpakai));
        });

        $("#frmHakCutiEdit").submit(function() {
            var nik = $("#nik_edit").val();
            var kode_cuti = $("#kode_cuti_edit").val();
            var tahun = $("#tahun_edit").val();
            var jml_hari = $("#jml_hari_edit").val();
            var cuti_terpakai = $("#cuti_terpakai_edit").val();
            var sisa_cuti = $("#sisa_cuti_edit").val();
            
            if (nik == "") {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Karyawan Harus Dipilih !',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
                return false;
            } else if (kode_cuti == "") {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Jenis Cuti Harus Dipilih !',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
                return false;
            } else if (tahun == "") {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Tahun Harus Dipilih !',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
                return false;
            } else if (jml_hari === "" || Number(jml_hari) < 0) {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Jatah Cuti Harus Diisi!',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                }).then((result) => {
                    $("#jml_hari_edit").focus();
                });
                return false;
            } else if (cuti_terpakai === "" || Number(cuti_terpakai) < 0) {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Cuti Terpakai Harus Diisi!',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                }).then((result) => {
                    $("#cuti_terpakai_edit").focus();
                });
                return false;
            } else if (sisa_cuti === "" || Number(sisa_cuti) < 0) {
                Swal.fire({
                    title: 'Warning!',
                    text: 'Sisa Cuti Harus Diisi!',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                }).then((result) => {
                    $("#sisa_cuti_edit").focus();
                });
                return false;
            }
        });
    });
</script>
