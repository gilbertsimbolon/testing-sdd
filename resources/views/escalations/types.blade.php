@extends('layouts.app')

@section('title', 'Template Eskalasi')
@section('page-title', 'Template Eskalasi')

@section('content')
    <a href="{{ route('escalations.index') }}" class="btn btn-link px-0 mb-2"><i class="bx bx-chevron-left"></i>Kembali ke Eskalasi</a>

    <div class="card shadow-sm">
        <div class="card-header">Konfigurasi Template Eskalasi</div>
        <div class="card-body">
            <p class="text-muted">
                Atur tipe eskalasi beserta template teks (WhatsApp dan spreadsheet) dan template email
                (diproses, disetujui, ditolak, pengingat, selesai).
            </p>
            <div class="conversations-empty py-4">
                <i class="bx bx-file"></i>
                <p class="mb-0">Belum ada template eskalasi.</p>
            </div>
        </div>
    </div>
@endsection
