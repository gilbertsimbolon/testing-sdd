@extends('layouts.app')

@section('title', 'Conversations')
@section('page-title', 'Conversations')

@php
    $activeId = $active['conversation']->ghl_conversation_id ?? null;
    $hasActive = is_array($active) && ! isset($active['error']);
    $nextLink = $nextCursor
        ? route('inbox.index', array_filter([
            'filter' => $filter !== 'all' ? $filter : null,
            'q' => $search,
            'startAfterDate' => $nextCursor['startAfterDate'],
            'startAfter' => $nextCursor['startAfter'],
        ], fn ($value) => $value !== null && $value !== ''))
        : null;
@endphp

@section('content')
    <div id="inboxApp" class="conversations" data-view="{{ $hasActive ? 'thread' : 'list' }}"
         data-star-url-template="{{ route('inbox.star', '__ID__') }}"
         data-read-url-template="{{ route('inbox.read.toggle', '__ID__') }}"
         data-status-url-template="{{ route('inbox.status', '__ID__') }}"
         data-list-poll-url="{{ route('inbox.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'q' => $search])) }}"
         data-messages-poll-url-template="{{ route('inbox.messages', '__ID__') }}"
         data-active-conversation-id="{{ $activeId }}">

        <section id="conversationListPanel" class="conversations-panel" aria-label="Daftar customer">
            <div class="conversations-panel-header">
                <div class="d-flex align-items-center justify-content-between">
                    <h2 class="h6 mb-0">Conversations</h2>
                    @if ($unreadCount)
                        <span class="badge bg-primary rounded-pill" title="Percakapan belum dibaca">{{ $unreadCount }}</span>
                    @endif
                </div>
                <form method="GET" action="{{ route('inbox.index') }}" class="d-flex flex-column gap-2" id="inboxSearchForm">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, email, atau telepon" aria-label="Cari customer">
                    </div>
                    <select name="filter" class="form-select form-select-sm" data-auto-submit aria-label="Filter percakapan">
                        @foreach ($filters as $value => $label)
                            <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="conversations-panel-body conversation-list" id="conversationList">
                @if (! $ghlConfigured)
                    <div class="alert alert-warning mb-0">
                        GoHighLevel belum dikonfigurasi. Isi <code>GHL_API_KEY</code> dan <code>GHL_LOCATION_ID</code> di file <code>.env</code> server, lalu jalankan <code>php artisan config:clear</code>.
                    </div>
                @elseif ($ghlError)
                    <div class="alert alert-danger mb-0">Daftar percakapan tidak dapat dimuat dari GoHighLevel. Coba lagi sebentar lagi.</div>
                @elseif ($items->isEmpty())
                    <div class="conversations-empty">
                        <i class="bx bx-user-voice"></i>
                        <p class="mb-0">Belum ada percakapan.</p>
                    </div>
                @else
                    @foreach ($items as $item)
                        @include('inbox.components.conversation-item', ['item' => $item->toArray(), 'active' => $item->ghlConversationId === $activeId])
                    @endforeach

                    @if ($nextLink)
                        <a href="{{ $nextLink }}" class="btn btn-outline-secondary btn-sm w-100 mt-2">Muat lebih banyak</a>
                    @endif

                    @if ($localPaginator)
                        <div class="mt-2">{{ $localPaginator->links() }}</div>
                    @endif
                @endif
            </div>
        </section>

        <section id="threadPanel" class="conversations-panel" aria-label="Percakapan">
            @if ($hasActive)
                @include('inbox.components.thread', $active)
            @elseif (is_array($active))
                <div class="conversations-panel-body">
                    <div class="alert alert-danger mb-0">Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.</div>
                </div>
            @else
                <div class="conversations-panel-header"><h2 class="h6 mb-0">Percakapan</h2></div>
                <div class="conversations-panel-body">
                    <div class="conversations-empty">
                        <i class="bx bx-chat"></i>
                        <p class="mb-0">Pilih customer untuk melihat percakapan.</p>
                    </div>
                </div>
            @endif
        </section>

        <aside id="infoPanel" class="conversations-panel" aria-label="Detail profil customer">
            <div class="conversations-panel-header">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-icon d-xl-none" data-inbox-back="thread" aria-label="Kembali ke percakapan">
                        <i class="bx bx-chevron-left"></i>
                    </button>
                    <h2 class="h6 mb-0">Detail Profil</h2>
                </div>
            </div>
            <div class="conversations-panel-body" id="aiPanelBody">
                @if ($hasActive)
                    @include('inbox.components.info-panel', $active)
                @else
                    <div class="conversations-empty">
                        <i class="bx bx-id-card"></i>
                        <p class="mb-0">Detail profil customer akan tampil di sini.</p>
                    </div>
                @endif
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/inbox-navigation.js') }}"></script>
    <script src="{{ asset('js/inbox-polling.js') }}"></script>
@endpush
