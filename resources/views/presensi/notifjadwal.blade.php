@extends('layouts.presensi')
@section('header')
<!-- App Header -->
<div class="appHeader bg-primary text-light">
    <div class="left">
        <a href="javascript:;" class="headerButton goBack">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">E-Presensi</div>
    <div class="right"></div>
</div>
@endsection
@section('content')
<div class="row" style="margin-top: 70px">
    <div class="col">
        <div class="alert alert-danger" role="alert">
            <h4 class="alert-title">Warning</h4>
            @if (!empty($is_off))
            <p>Maaf, Hari Ini Jadwal Anda <strong>OFF (Libur)</strong>. Jika Ada Kendala Silahkan Hubungi PIC</p>
            @else
            <p>Maaf, Tidak Ada Jadwal Kerja Untuk Anda Saat Ini, Silahkan Hubungi PIC</p>
            @endif
        </div>
    </div>
</div>
@endsection
