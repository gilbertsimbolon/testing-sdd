@extends('layouts.app')

@section('title', 'Conversations')
@section('page-title', 'Conversations')

@section('content')
    <div id="inboxApp" class="conversations">
        {{-- a) customers: one row per conversation --}}
        <section id="conversationListPanel" class="conversations-panel" aria-label="Daftar customer">
            <div class="conversations-panel-header">
                <h2 class="h6 mb-0">Conversations</h2>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="search" class="form-control" placeholder="Cari nama, email, atau telepon" aria-label="Cari customer" disabled>
                </div>
            </div>
            <div class="conversations-panel-body">
                <div class="conversations-empty">
                    <i class="bx bx-user-voice"></i>
                    <p class="mb-0">Belum ada percakapan.</p>
                </div>
            </div>
        </section>

        {{-- b) the conversation with the selected customer --}}
        <section id="threadPanel" class="conversations-panel" aria-label="Percakapan">
            <div class="conversations-panel-header">
                <h2 class="h6 mb-0">Percakapan</h2>
            </div>
            <div class="conversations-panel-body">
                <div class="conversations-empty">
                    <i class="bx bx-chat"></i>
                    <p class="mb-0">Pilih customer untuk melihat percakapan.</p>
                </div>
            </div>
            <div class="conversations-panel-footer">
                <textarea class="form-control" rows="2" placeholder="Tulis balasan" aria-label="Tulis balasan" disabled></textarea>
            </div>
        </section>

        {{-- c) profile details of the selected customer --}}
        <aside id="infoPanel" class="conversations-panel" aria-label="Detail profil customer">
            <div class="conversations-panel-header">
                <h2 class="h6 mb-0">Detail Profil</h2>
            </div>
            <div class="conversations-panel-body">
                <div class="conversations-empty">
                    <i class="bx bx-id-card"></i>
                    <p class="mb-0">Detail profil customer akan tampil di sini.</p>
                </div>
            </div>
        </aside>
    </div>
@endsection
