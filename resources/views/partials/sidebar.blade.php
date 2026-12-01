@php
    /*
     * One menu definition for the whole sidebar. An item is rendered only when
     * the user holds its permission AND its route exists, so the shell works
     * before the pages of later tasks are built. A group with no visible item
     * is not rendered at all. The first group (empty title) holds the main menus
     * (Dashboard, Conversations, Escalations) and has no header text.
     */
    $menuGroups = [
        '' => [
            ['label' => 'Dashboard', 'icon' => 'bx-home-circle', 'route' => 'dashboard', 'active' => 'dashboard', 'can' => null],
            ['label' => 'Conversations', 'icon' => 'bx-chat', 'route' => 'inbox.index', 'active' => 'inbox.*', 'can' => 'inbox'],
            ['label' => 'Escalations', 'icon' => 'bx-error-circle', 'route' => 'escalations.index', 'active' => 'escalations.*', 'can' => 'manage escalations'],
        ],
        'AI Knowledge' => [
            ['label' => 'Knowledge Base', 'icon' => 'bx-book-content', 'route' => 'ai-center.knowledge-bases.index', 'active' => 'ai-center.knowledge-bases.*', 'can' => 'manage ai center'],
            ['label' => 'Reply Templates', 'icon' => 'bx-message-detail', 'route' => 'ai-center.reply-templates.index', 'active' => 'ai-center.reply-templates.*', 'can' => 'manage ai center'],
            ['label' => 'AI Instructions', 'icon' => 'bx-bulb', 'route' => 'ai-center.instructions.index', 'active' => 'ai-center.instructions.*', 'can' => 'manage ai center'],
        ],
        'Automation' => [
            ['label' => 'Workflows', 'icon' => 'bx-git-branch', 'route' => 'ai-center.workflows.index', 'active' => 'ai-center.workflows.*', 'can' => 'manage workflow'],
            ['label' => 'Escalation Types', 'icon' => 'bx-shield-quarter', 'route' => 'ai-center.escalation-types.index', 'active' => 'ai-center.escalation-types.*', 'can' => 'manage ai center'],
        ],
        'Advanced' => [
            ['label' => 'Template Variables', 'icon' => 'bx-code-curly', 'route' => 'ai-center.template-variables.index', 'active' => 'ai-center.template-variables.*', 'can' => 'manage ai center'],
            ['label' => 'AI Logs', 'icon' => 'bx-list-ul', 'route' => 'ai-center.logs.index', 'active' => 'ai-center.logs.*', 'can' => 'manage ai center'],
        ],
        'Reports' => [
            ['label' => 'Reports', 'icon' => 'bx-bar-chart-alt-2', 'route' => 'reports.index', 'active' => 'reports.*', 'can' => 'view reports'],
        ],
        'Administration' => [
            ['label' => 'Users', 'icon' => 'bx-group', 'route' => 'users.index', 'active' => 'users.*', 'can' => 'manage users'],
        ],
    ];

    $sidebarUser = auth()->user();
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu-theme" aria-label="Menu utama">
    <div class="app-brand">
        <a href="{{ route('dashboard') }}" class="app-brand-link">
            <img src="{{ asset('img/logo-profil.jpg') }}" alt="" class="app-brand-logo">
            <span class="app-brand-text">{{ config('app.name') }}</span>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner">
        @foreach ($menuGroups as $groupLabel => $items)
            @php
                $visibleItems = array_values(array_filter($items, fn (array $item): bool => Route::has($item['route'])
                    && ($item['can'] === null || $sidebarUser->can($item['can']))));
            @endphp

            @if ($visibleItems !== [])
                @if ($groupLabel !== '')
                    <li class="menu-header">
                        <span class="menu-header-text">{{ $groupLabel }}</span>
                    </li>
                @endif

                @foreach ($visibleItems as $item)
                    <li class="menu-item {{ request()->routeIs($item['active']) ? 'active' : '' }}">
                        <a href="{{ route($item['route']) }}" class="menu-link"
                           data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="{{ $item['label'] }}"
                           @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <i class="menu-icon bx {{ $item['icon'] }}"></i>
                            <span class="menu-text">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            @endif
        @endforeach
    </ul>
</aside>
