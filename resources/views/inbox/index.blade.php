@extends('layouts.app')

@section('title', 'Conversations')
@section('page-title', 'Conversations')

@php
    $activeId = $active['conversation']->ghl_conversation_id ?? null;
    $hasActive = is_array($active) && ! isset($active['error']);
    $sortQuery = $sort !== \App\Services\Inbox\GhlInboxListService::DEFAULT_SORT ? $sort : null;
    $nextLink = $nextCursor
        ? route('inbox.index', array_filter([
            'filter' => $filter !== 'all' ? $filter : null,
            'q' => $search,
            'sort' => $sortQuery,
            'startAfterDate' => $nextCursor['startAfterDate'],
            'startAfter' => $nextCursor['startAfter'],
        ], fn ($value) => $value !== null && $value !== ''))
        : null;
@endphp

@section('content')
    <div id="inboxApp" class="conversations" data-view="{{ $hasActive ? 'thread' : 'list' }}" data-rail="open"
         data-star-url-template="{{ route('inbox.star', '__ID__') }}"
         data-read-url-template="{{ route('inbox.read.toggle', '__ID__') }}"
         data-status-url-template="{{ route('inbox.status', '__ID__') }}"
         data-list-poll-url="{{ route('inbox.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'q' => $search, 'sort' => $sortQuery])) }}"
         data-messages-poll-url-template="{{ route('inbox.messages', '__ID__') }}"
         @if (config('inbox.stream') && PHP_SAPI !== 'cli-server') data-stream-url="{{ route('inbox.stream') }}" @endif
         data-active-conversation-id="{{ $activeId }}">

        <nav id="inboxRail" class="inbox-rail" aria-label="Alat percakapan">
            <div class="inbox-rail-icons">
                <button type="button" id="inboxSearchToggle" class="inbox-rail-btn {{ $search !== '' ? 'is-active' : '' }}"
                        data-inbox-toggle="rail" aria-controls="inboxSearchBox" aria-expanded="true"
                        aria-label="Cari percakapan" title="{{ $search !== '' ? 'Pencarian: '.$search : 'Cari' }}">
                    <i class="bx bx-search"></i>
                </button>
                <a href="{{ route('inbox.index') }}" id="inboxInboxIcon" class="inbox-rail-btn is-active"
                   aria-label="Inbox" aria-current="page" title="Inbox">
                    <i class="bx bx-envelope"></i>
                </a>
                @can('manage escalations')
                    <a href="{{ route('escalations.index') }}" id="inboxEscalationIcon" class="inbox-rail-btn"
                       aria-label="Daftar Eskalasi" title="Daftar Eskalasi">
                        <i class="bx bx-error-circle"></i>
                    </a>
                @endcan
            </div>

            <div id="inboxSearchBox" class="inbox-rail-panel" role="search">
                <form method="GET" action="{{ route('inbox.index') }}" id="inboxSearchForm" class="conversation-search">
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    @if ($sortQuery)
                        <input type="hidden" name="sort" value="{{ $sortQuery }}">
                    @endif
                    <div class="conversation-search-bar">
                        <i class="bx bx-search" aria-hidden="true"></i>
                        <input type="search" id="inboxSearchInput" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau nomor telepon"
                               aria-label="Cari customer" autocomplete="off" enterkeyhint="search">
                        @if ($search !== '')
                            <a href="{{ route('inbox.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'sort' => $sortQuery])) }}"
                               class="conversation-search-clear" aria-label="Hapus pencarian" title="Hapus pencarian">
                                <i class="bx bx-x"></i>
                            </a>
                        @endif
                    </div>
                </form>

                <nav class="inbox-rail-links" aria-label="Menu percakapan">
                    <a href="{{ route('inbox.index') }}" id="inboxMenuLink" class="inbox-rail-link is-active" aria-current="page">
                        <i class="bx bx-envelope" aria-hidden="true"></i>
                        <span>Inbox</span>
                    </a>

                @can('manage escalations')
                    <details class="inbox-rail-group" id="inboxEscalationGroup">
                        <summary class="inbox-rail-link">
                            <i class="bx bx-error-circle" aria-hidden="true"></i>
                            <span>Daftar Eskalasi</span>
                            <i class="bx bx-chevron-down inbox-rail-caret" aria-hidden="true"></i>
                        </summary>
                        <ul class="inbox-rail-sub">
                            @forelse ($escalationTypes as $escalationType)
                                <li>
                                    <a href="{{ route('escalations.index', ['type' => $escalationType->key]) }}" class="inbox-rail-link">
                                        {{ $escalationType->name }}
                                        @if ($escalationType->active_cases_count > 0)
                                            <span class="badge bg-label-danger ms-1">{{ $escalationType->active_cases_count }}</span>
                                        @endif
                                    </a>
                                </li>
                            @empty
                                <li class="inbox-rail-empty">Belum ada template eskalasi.</li>
                            @endforelse
                        </ul>
                    </details>
                @endcan
                </nav>
            </div>

            <button type="button" id="inboxRailHandle" class="inbox-rail-handle" data-inbox-toggle="rail"
                    aria-controls="inboxSearchBox" aria-expanded="true"
                    aria-label="Buka atau tutup panel pencarian" title="Buka/tutup panel">
                <i class="bx bx-chevron-right"></i>
            </button>
        </nav>

        <section id="conversationListPanel" class="conversations-panel" aria-label="Daftar customer">
            <div class="conversations-panel-header conversation-list-header">
                @php
                    $extraFilters = [
                        'all' => 'Semua',
                        'waiting_agent' => 'Menunggu agent',
                        'waiting_customer' => 'Menunggu customer',
                        'ai_draft' => 'Draf AI',
                        'closed' => 'Ditutup',
                    ];
                    $extraActive = array_key_exists($filter, $extraFilters) && $filter !== 'all';
                    $sortOptions = [
                        'latest_all' => 'Latest - All Messages',
                        'oldest_all' => 'Oldest - All Messages',
                        'latest_manual' => 'Latest - Manual Messages',
                        'oldest_manual' => 'Oldest - Manual Messages',
                    ];
                    $sortable = in_array($filter, \App\Services\Inbox\GhlInboxListService::SORTABLE_FILTERS, true);
                @endphp
                <div class="conversation-list-title">
                    <h2 id="conversationListTitle" class="h6 mb-0">Inbox</h2>
                    <div class="conversation-list-actions">
                    <div class="dropdown">
                        <button type="button" id="conversationFilterButton" class="btn btn-icon btn-sm conversation-filter-btn {{ $extraActive ? 'is-active' : '' }}"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Filter percakapan" title="Filter">
                            <i class="bx bx-filter-alt"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="conversationFilterButton">
                            @foreach ($extraFilters as $value => $label)
                                <li>
                                    <a class="dropdown-item {{ ($value === 'all' ? ! $extraActive : $filter === $value) ? 'active' : '' }}"
                                       href="{{ route('inbox.index', array_filter(['filter' => $value !== 'all' ? $value : null, 'q' => $search, 'sort' => $sortQuery])) }}">{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="dropdown">
                        <button type="button" id="conversationSortButton" class="btn btn-icon btn-sm conversation-sort-btn {{ $sortable && $sortQuery ? 'is-active' : '' }}"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Urutkan percakapan"
                                title="{{ $sortable ? 'Urutkan' : 'Urutan hanya untuk tab All dan Unread' }}" @disabled(! $sortable)>
                            <i class="bx bx-sort"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="conversationSortButton">
                            @foreach ($sortOptions as $value => $label)
                                <li>
                                    <a class="dropdown-item {{ $sort === $value ? 'active' : '' }}"
                                       href="{{ route('inbox.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'q' => $search, 'sort' => $value !== \App\Services\Inbox\GhlInboxListService::DEFAULT_SORT ? $value : null])) }}">{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    </div>
                </div>

                <ul class="conversation-tabs" role="tablist">

                    @foreach ($tabs as $value => $tab)
                        <li class="conversation-tab-item">
                            <a data-tab="{{ $value }}" class="conversation-tab {{ $filter === $value ? 'active' : '' }}"
                               href="{{ route('inbox.index', array_filter(['filter' => $value !== 'all' ? $value : null, 'q' => $search, 'sort' => $sortQuery])) }}"
                               title="{{ $tab['label'] }}" aria-label="{{ $tab['label'] }}"
                               @if ($filter === $value) aria-current="page" @endif>
                                <span class="conversation-tab-icon">
                                    <i class="bx {{ $tab['icon'] }}"></i>
                                    @if (($badges[$value] ?? 0) > 0)
                                        <span class="conversation-tab-badge" data-count="{{ $badges[$value] }}" title="{{ number_format($badges[$value]) }}">{{ \App\Support\CompactNumber::format($badges[$value]) }}</span>
                                    @endif
                                </span>
                                <span class="conversation-tab-label">{{ $tab['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="conversation-toolbar" id="conversationToolbar">
                    <div class="form-check mb-0">
                        <input type="checkbox" class="form-check-input" id="selectAllConversations">
                        <label class="form-check-label" for="selectAllConversations">
                            <span id="selectAllText">Select all</span>
                            <span id="selectedText" class="d-none"><span id="selectedCount">0</span> selected</span>
                        </label>
                    </div>
                    <div class="dropdown conversation-bulk d-none" id="conversationBulk"
                         data-bulk-url="{{ route('inbox.bulk') }}"
                         data-delete-title="Hapus percakapan?"
                         data-delete-text="Percakapan yang dipilih akan dihapus permanen dari GoHighLevel dan dari sistem ini, termasuk pesan, draf, dan kasus yang tersimpan di sini. Tindakan ini tidak dapat dibatalkan.">
                        <button type="button" id="conversationBulkButton" class="btn btn-primary btn-sm dropdown-toggle"
                                data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="conversationBulkButton">
                            <li><button type="button" class="dropdown-item conversation-bulk-item" data-bulk-action="read"><i class="bx bx-envelope-open"></i><span>Mark as read</span></button></li>
                            <li><button type="button" class="dropdown-item conversation-bulk-item" data-bulk-action="unread"><i class="bx bx-envelope"></i><span>Mark as unread</span></button></li>
                            <li><button type="button" class="dropdown-item conversation-bulk-item" data-bulk-action="star"><i class="bx bx-star"></i><span>Add star</span></button></li>
                            <li><button type="button" class="dropdown-item conversation-bulk-item" data-bulk-action="unstar"><i class="bx bxs-star"></i><span>Remove star</span></button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button type="button" class="dropdown-item conversation-bulk-item text-danger" data-bulk-action="delete"><i class="bx bx-trash"></i><span>Delete conversations</span></button></li>
                        </ul>
                    </div>
                </div>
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
                        <p class="mb-0">{{ $filter === 'recent' ? 'Belum ada percakapan dalam 24 jam terakhir.' : 'Belum ada percakapan.' }}</p>
                    </div>
                @else
                    @foreach ($items as $item)
                        @include('inbox.components.conversation-item', ['item' => $item->toArray(), 'active' => $item->ghlConversationId === $activeId])
                    @endforeach

                    @if ($nextLink)
                        <a href="{{ $nextLink }}" class="btn btn-outline-secondary btn-sm w-100 mt-2" data-load-more>Muat lebih banyak</a>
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
                    @include('inbox.components.info-panel-loading', $active)
                @else
                    <div class="conversations-empty">
                        <i class="bx bx-id-card"></i>
                        <p class="mb-0">Detail profil customer akan tampil di sini.</p>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    @can('manage escalations')
        <div class="modal fade" id="threadEscalationModal" tabindex="-1" aria-labelledby="threadEscalationModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="threadEscalationModalTitle">Eskalasi</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" data-escalation-summary data-summary-url-template="{{ route('inbox.escalation-summary', ['conversation' => '__ID__']) }}"
                         data-confirm-url-template="{{ route('inbox.escalation-confirm', ['conversation' => '__ID__']) }}">
                        <div class="d-flex flex-column gap-2" data-escalation-choices>
                            @forelse ($escalationTypes as $escalationType)
                                <button type="button" class="btn btn-outline-primary" data-escalation-key="{{ $escalationType->key }}"
                                        data-escalation-name="{{ $escalationType->name }}"
                                        data-escalation-url="{{ route('escalations.index', ['type' => $escalationType->key]) }}">{{ $escalationType->name }}</button>
                            @empty
                                <p class="text-muted text-center mb-0">Belum ada eskalasi yang dikonfigurasi.</p>
                            @endforelse
                        </div>
                        <div class="d-none" data-escalation-loading role="status">
                            <div class="d-flex align-items-center gap-2 text-muted">
                                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                                <span>Membaca seluruh percakapan dan membuat ringkasan…</span>
                            </div>
                        </div>
                        <div class="d-none" data-escalation-error>
                            <div class="alert alert-danger" role="alert" data-escalation-error-text></div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-primary" data-escalation-retry>Coba lagi</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-escalation-back>Kembali</button>
                            </div>
                        </div>
                        <div class="d-none" data-escalation-done>
                            <h3 class="h6 mb-3" data-escalation-title></h3>
                            <div class="alert alert-warning py-2 d-none" data-escalation-notice role="alert"></div>
                            @foreach ([['reason', 'Alasan eskalasi'], ['problem_details', 'Detail masalah']] as [$field, $label])
                                <div class="mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <span class="text-muted small">{{ $label }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-escalation-copy="{{ $field }}">Salin</button>
                                    </div>
                                    <p class="mb-1" style="white-space: pre-wrap" data-escalation-field="{{ $field }}"></p>
                                    <p class="text-muted small mb-0" style="white-space: pre-wrap" data-escalation-field="{{ $field }}_id"></p>
                                </div>
                            @endforeach
                            <div class="mb-3 d-none" data-escalation-texts>
                                <span class="text-muted small d-block mb-1">Teks siap salin</span>
                                <div class="d-flex flex-column gap-2" data-escalation-texts-list></div>
                            </div>
                            <div class="alert d-none py-2" data-escalation-create-result role="alert"></div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-success" data-escalation-create>Buat kasus eskalasi</button>
                                <a class="btn btn-sm btn-outline-primary" href="#" data-escalation-open>Buka daftar eskalasi</a>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-escalation-back>Pilih eskalasi lain</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <div class="modal fade" id="messageModal"tabindex="-1" aria-labelledby="messageModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 text-truncate" id="messageModalTitle"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body message-modal-body"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/inbox-navigation.js') }}?v={{ filemtime(public_path('js/inbox-navigation.js')) }}"></script>
    <script src="{{ asset('js/inbox-polling.js') }}?v={{ filemtime(public_path('js/inbox-polling.js')) }}"></script>
    <script src="{{ asset('js/inbox-selection.js') }}?v={{ filemtime(public_path('js/inbox-selection.js')) }}"></script>
    <script src="{{ asset('js/inbox-row-star.js') }}?v={{ filemtime(public_path('js/inbox-row-star.js')) }}"></script>
    <script src="{{ asset('js/inbox-tabs.js') }}?v={{ filemtime(public_path('js/inbox-tabs.js')) }}"></script>
    <script src="{{ asset('js/inbox-time.js') }}?v={{ filemtime(public_path('js/inbox-time.js')) }}"></script>
    <script src="{{ asset('js/inbox-copy.js') }}?v={{ filemtime(public_path('js/inbox-copy.js')) }}"></script>
    <script src="{{ asset('js/inbox-escalation.js') }}?v={{ filemtime(public_path('js/inbox-escalation.js')) }}"></script>
@endpush
