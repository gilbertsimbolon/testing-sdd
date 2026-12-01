@php
    /*
     * One menu definition for the whole sidebar. An item is rendered only when
     * the user may see it (role and/or permissions) AND its route exists, so the
     * shell works before the pages of later tasks are built. A menu with
     * `children` is a collapsible parent; it is rendered when at least one child
     * is visible. A group with no visible item is not rendered at all. The first
     * group (empty title) holds the main menus and has no header text.
     *
     * Keys: label, icon, route, active (routeIs pattern), can (permission or
     * list of permissions, all required), role (role name), children.
     */
    $menuGroups = [
        '' => [
            ['label' => 'Dashboard', 'icon' => 'bx-home-circle', 'route' => 'dashboard', 'active' => 'dashboard', 'role' => 'developer'],
            ['label' => 'Conversations', 'icon' => 'bx-chat', 'route' => 'inbox.index', 'active' => 'inbox.*', 'can' => 'inbox'],
            [
                'label' => 'Eskalasi',
                'icon' => 'bx-error-circle',
                'children' => [
                    ['label' => 'Kasus Eskalasi', 'route' => 'escalations.index', 'active' => 'escalations.index', 'can' => 'manage escalations'],
                    ['label' => 'Template Eskalasi', 'route' => 'escalations.types.index', 'active' => 'escalations.types.*', 'can' => ['manage escalations', 'manage ai center']],
                ],
            ],
        ],
        'AI Knowledge' => [
            ['label' => 'Knowledge Base', 'icon' => 'bx-book-content', 'route' => 'ai-center.knowledge-bases.index', 'active' => 'ai-center.knowledge-bases.*', 'can' => 'manage ai center'],
            ['label' => 'Reply Templates', 'icon' => 'bx-message-detail', 'route' => 'ai-center.reply-templates.index', 'active' => 'ai-center.reply-templates.*', 'can' => 'manage ai center'],
            ['label' => 'AI Instructions', 'icon' => 'bx-bulb', 'route' => 'ai-center.instructions.index', 'active' => 'ai-center.instructions.*', 'can' => 'manage ai center'],
        ],
        'Automation' => [
            ['label' => 'Workflows', 'icon' => 'bx-git-branch', 'route' => 'ai-center.workflows.index', 'active' => 'ai-center.workflows.*', 'can' => 'manage workflow'],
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

    $isVisible = function (array $item) use ($sidebarUser, &$isVisible): bool {
        if (isset($item['children'])) {
            return collect($item['children'])->contains(fn (array $child): bool => $isVisible($child));
        }

        if (! Route::has($item['route'])) {
            return false;
        }

        if (isset($item['role']) && ! $sidebarUser->hasRole($item['role'])) {
            return false;
        }

        return collect((array) ($item['can'] ?? []))->every(fn (string $permission): bool => $sidebarUser->can($permission));
    };
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu-theme" aria-label="Menu utama">
    <div class="app-brand">
        <a href="{{ route($sidebarUser->homeRoute()) }}" class="app-brand-link">
            <img src="{{ asset('img/logo-profil.jpg') }}" alt="" class="app-brand-logo">
            <span class="app-brand-text">{{ config('app.name') }}</span>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner">
        @foreach ($menuGroups as $groupLabel => $items)
            @php
                $visibleItems = array_values(array_filter($items, $isVisible));
            @endphp

            @if ($visibleItems !== [])
                @if ($groupLabel !== '')
                    <li class="menu-header">
                        <span class="menu-header-text">{{ $groupLabel }}</span>
                    </li>
                @endif

                @foreach ($visibleItems as $item)
                    @if (isset($item['children']))
                        @php
                            $children = array_values(array_filter($item['children'], $isVisible));
                            $childActive = collect($children)->contains(fn (array $child): bool => request()->routeIs($child['active']));
                        @endphp
                        <li class="menu-item {{ $childActive ? 'open' : '' }}">
                            <a href="#" class="menu-link menu-toggle" aria-expanded="{{ $childActive ? 'true' : 'false' }}"
                               data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="{{ $item['label'] }}">
                                <i class="menu-icon bx {{ $item['icon'] }}"></i>
                                <span class="menu-text">{{ $item['label'] }}</span>
                            </a>
                            <ul class="menu-sub">
                                @foreach ($children as $child)
                                    <li class="menu-item {{ request()->routeIs($child['active']) ? 'active' : '' }}">
                                        <a href="{{ route($child['route']) }}" class="menu-link"
                                           @if (request()->routeIs($child['active'])) aria-current="page" @endif>
                                            <span class="menu-text">{{ $child['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li class="menu-item {{ request()->routeIs($item['active']) ? 'active' : '' }}">
                            <a href="{{ route($item['route']) }}" class="menu-link"
                               data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="{{ $item['label'] }}"
                               @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                <i class="menu-icon bx {{ $item['icon'] }}"></i>
                                <span class="menu-text">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            @endif
        @endforeach
    </ul>
</aside>
