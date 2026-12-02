<?php

use App\Models\Escalation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function layoutUser(string $role): User
{
    return User::factory()->create(['name' => 'Budi Santoso'])->assignRole($role);
}

/**
 * Open the landing page of a role (dashboard for admins, conversations for agents).
 */
function openHome(string $role): Illuminate\Testing\TestResponse
{
    $user = layoutUser($role);

    return test()->actingAs($user)->get(route($user->homeRoute()));
}

/**
 * Register a route that a later task will own, so the sidebar can discover it.
 */
function registerLaterTaskRoute(string $uri, string $name): void
{
    Route::middleware(['web', 'auth'])->get($uri, fn () => 'ok')->name($name);
    app('router')->getRoutes()->refreshNameLookups();
}

test('a logged in page uses the app layout with a responsive viewport', function (string $role) {
    openHome($role)
        ->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false)
        ->assertDontSee('user-scalable', false)
        ->assertDontSee('maximum-scale', false)
        ->assertSee('id="layout-menu"', false)
        ->assertSee('class="layout-navbar"', false)
        ->assertSee('<main id="main-content"', false)
        ->assertSee('data-layout-overlay', false)
        ->assertSee('Lewati ke konten')
        ->assertSee('js/app-shell.js', false)
        ->assertSee('css/app.css', false);
})->with(['developer', 'agent']);

test('the navbar has an accessible sidebar toggle', function () {
    openHome('agent')
        ->assertSee('id="layout-menu-toggle"', false)
        ->assertSee('aria-controls="layout-menu"', false)
        ->assertSee('aria-expanded=', false)
        ->assertSee('aria-label="Buka/tutup menu"', false);
});

test('the navbar shows the user name, the role label and a working logout form', function (string $role, string $label) {
    openHome($role)
        ->assertSee('Budi Santoso')
        ->assertSee($label)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee(route('profil.index'), false);
})->with([
    ['developer', 'Admin'],
    ['agent', 'Agent'],
]);

test('the navbar has a local clock that runs in the browser', function () {
    openHome('agent')
        ->assertSee('id="app-clock"', false)
        ->assertSee('id="app-clock-time"', false)
        ->assertSee('id="app-clock-date"', false)
        ->assertSee('js/app-clock.js', false);

    $script = file_get_contents(public_path('js/app-clock.js'));

    expect($script)->toContain('Intl.DateTimeFormat')
        ->and($script)->toContain('resolvedOptions().timeZone')
        ->and($script)->toContain('setInterval')
        ->and($script)->toContain('visibilitychange')
        ->and($script)->not->toContain('fetch(')
        ->and($script)->not->toContain('XMLHttpRequest');
});

test('the navbar has a light and dark mode toggle applied before the first paint', function () {
    $response = openHome('agent')
        ->assertSee('id="theme-toggle"', false)
        ->assertSee('aria-pressed="false"', false)
        ->assertSee('aria-label="Aktifkan mode gelap"', false)
        ->assertSee('js/app-theme.js', false)
        ->assertSeeInOrder(["setAttribute('data-bs-theme'", 'bootstrap.min.css'], false);

    expect($response->getContent())->toContain("localStorage.getItem('theme')");

    $script = file_get_contents(public_path('js/app-theme.js'));

    expect($script)->toContain("'theme'")
        ->and($script)->toContain('data-bs-theme')
        ->and($script)->toContain('prefers-color-scheme')
        ->and($script)->toContain('aria-pressed');
});

test('the stylesheet defines the dark theme variables', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toContain('[data-bs-theme="dark"]')
        ->and($css)->toContain('--app-surface')
        ->and($css)->toContain('--app-body-bg')
        ->and($css)->toContain('var(--app-surface)');
});

test('the dashboard menu is only for administrators', function () {
    openHome('developer')->assertSee('menu-text">Dashboard', false);
    openHome('agent')->assertDontSee('menu-text">Dashboard', false);
});

test('the sidebar shows only the groups a user may see', function () {
    $agent = openHome('agent');

    $agent->assertSee('menu-text">Conversations', false)->assertDontSee('Administration');

    expect($agent->getContent())->not->toContain(route('users.index'));
});

test('a developer sees the administration group with the users link', function () {
    $response = openHome('developer');

    $response->assertSee('Administration')->assertSee('Users');

    expect($response->getContent())->toContain(route('users.index'));
});

test('a menu group with no visible item is not rendered', function () {
    openHome('developer')
        ->assertDontSee('AI Knowledge')
        ->assertDontSee('Automation')
        ->assertDontSee('Advanced');
});

test('the main menus have no group header', function () {
    $response = openHome('developer');

    $response->assertSeeInOrder(['menu-text">Dashboard', 'menu-text">Conversations', 'menu-text">Eskalasi', 'menu-text">Users'], false);

    expect($response->getContent())->not->toContain('menu-header-text">Dashboard')
        ->and($response->getContent())->not->toContain('menu-header-text">Conversations');
});

test('conversations is a menu link and not a group header', function (string $role) {
    expect(openHome($role)->getContent())
        ->toMatch('/<a href="'.preg_quote(route('inbox.index'), '/').'" class="menu-link"/')
        ->not->toContain('menu-header-text">Conversations');
})->with(['developer', 'agent']);

test('eskalasi is a single menu link to the template configuration, without a dropdown', function () {
    $content = openHome('developer')->getContent();

    expect($content)
        ->toMatch('/<a href="'.preg_quote(route('escalations.types.index'), '/').'" class="menu-link"/')
        ->toContain('menu-text">Eskalasi')
        ->not->toContain('menu-link menu-toggle')
        ->not->toContain('class="menu-sub"')
        ->not->toContain('menu-text">Template Eskalasi')
        ->not->toContain('menu-text">Kasus Eskalasi');
});

test('the eskalasi menu is for those who configure templates, not for agents', function () {
    expect(openHome('agent')->getContent())->not->toContain('menu-text">Eskalasi');
});

test('the case list is reached from the Daftar Eskalasi of the conversations sidebar, one entry per enabled template', function () {
    Escalation::create(['name' => 'Billing', 'key' => 'billing', 'enabled' => true, 'sort_order' => 1, 'configuration' => ['team' => 'billing']]);
    Escalation::create(['name' => 'Nonaktif', 'key' => 'nonaktif', 'enabled' => false, 'sort_order' => 2]);

    $content = $this->actingAs(layoutUser('agent'))->get(route('inbox.index'))->getContent();

    expect($content)
        ->toContain('Daftar Eskalasi')
        ->toContain(route('escalations.index', ['type' => 'billing']))
        ->not->toContain('Nonaktif');
});

test('the case list shows the name of the template it is filtered on and the way back', function () {
    $type = Escalation::create(['name' => 'Billing', 'key' => 'billing', 'enabled' => true, 'configuration' => ['team' => 'billing']]);

    $this->actingAs(layoutUser('agent'))->get(route('escalations.index', ['type' => $type->key]))
        ->assertOk()
        ->assertSee('Kasus Eskalasi: Billing')
        ->assertSee(route('inbox.index'), false)
        ->assertDontSee('Template Eskalasi');

    $this->actingAs(layoutUser('developer'))->get(route('escalations.index'))->assertOk()->assertSee(route('escalations.types.index'), false);
});

test('the eskalasi menu stays active on the template configuration page', function () {
    $content = $this->actingAs(layoutUser('developer'))->get(route('escalations.types.index'))->getContent();

    expect($content)->toMatch('/menu-item active[^>]*>\s*<a href="'.preg_quote(route('escalations.types.index'), '/').'"/');
});

test('the escalation pages are permission protected', function () {
    $agent = layoutUser('agent');
    $developer = layoutUser('developer');

    $this->actingAs($agent)->get(route('escalations.index'))->assertOk()->assertSee('Kasus Eskalasi');
    $this->actingAs($agent)->get(route('escalations.types.index'))->assertForbidden();
    $this->actingAs($developer)->get(route('escalations.types.index'))->assertOk()->assertSee('Template Eskalasi');
    $this->actingAs(User::factory()->create())->get(route('escalations.index'))->assertForbidden();
});

test('a menu item appears once its route exists and the user has the permission', function () {
    $agent = layoutUser('agent');

    $this->actingAs($agent)->get(route('inbox.index'))->assertDontSee('menu-text">Reports', false);

    registerLaterTaskRoute('/reports', 'reports.index');

    $this->actingAs($agent)->get(route('inbox.index'))->assertSee('menu-text">Reports', false);
});

test('a menu item is hidden from a user without its permission even when the route exists', function () {
    registerLaterTaskRoute('/ai-center/logs', 'ai-center.logs.index');

    openHome('agent')->assertDontSee('AI Logs');
    openHome('developer')->assertSee('AI Logs');
});

test('the active menu item is highlighted', function () {
    $response = $this->actingAs(layoutUser('developer'))->get(route('users.index'));

    expect($response->getContent())->toMatch('/menu-item active[^>]*>\s*<a href="'.preg_quote(route('users.index'), '/').'"/');
});

test('hiding a menu item does not replace authorization', function () {
    $this->actingAs(layoutUser('agent'))->get(route('users.index'))->assertForbidden();
});

test('flash messages and validation errors are rendered by the layout', function () {
    $this->actingAs(layoutUser('developer'))
        ->withSession(['success' => 'Berhasil disimpan.', 'error' => 'Terjadi masalah.'])
        ->get(route('dashboard'))
        ->assertSee('alert-success', false)
        ->assertSee('Berhasil disimpan.')
        ->assertSee('alert-danger', false)
        ->assertSee('Terjadi masalah.');
});

test('the stylesheet defines every shell class and the responsive rules', function () {
    $css = file_get_contents(public_path('css/app.css'));

    $classes = [
        'bg-label-primary', 'bg-label-secondary', 'bg-label-success', 'bg-label-danger', 'bg-label-warning', 'bg-label-info', 'bg-label-dark',
        'avatar', 'avatar-initial', 'avatar-sm', 'avatar-online', 'btn-icon',
        'layout-wrapper', 'layout-container', 'layout-page', 'layout-menu', 'layout-navbar', 'layout-menu-fixed', 'layout-navbar-fixed',
        'layout-compact', 'layout-menu-collapsed', 'layout-menu-hover', 'layout-menu-toggle', 'layout-overlay', 'layout-menu-open',
        'menu-vertical', 'menu-inner', 'menu-item', 'menu-link', 'menu-icon', 'menu-header', 'menu-header-text', 'menu-toggle', 'menu-sub',
        'menu-divider', 'menu-inner-shadow', 'menu-inner-bottom', 'menu-theme', 'menu-start', 'menu-end',
        'app-brand', 'app-brand-link', 'app-brand-text', 'lockViewport', 'layout-navbar-clock',
    ];

    foreach ($classes as $class) {
        expect($css)->toContain('.'.$class);
    }

    expect($css)->toContain('@media (min-width: 1200px)')
        ->and($css)->toContain('@media (max-width: 1199.98px)')
        ->and($css)->toContain('@media (max-width: 767.98px)')
        ->and($css)->toContain('prefers-reduced-motion: reduce')
        ->and($css)->toContain('100dvh')
        ->and($css)->toContain('min(280px, 85vw)');
});

test('the shell script handles toggle, escape, overlay and the 1200px breakpoint', function () {
    $script = file_get_contents(public_path('js/app-shell.js'));

    expect($script)->toContain("'Escape'")
        ->and($script)->toContain('layout-menu-open')
        ->and($script)->toContain('layout-menu-collapsed')
        ->and($script)->toContain('sidebarCollapsed')
        ->and($script)->toContain('1200');
});

test('there is no trace of the sneat template in the views or public assets', function () {
    $hits = [];

    foreach ([resource_path(), public_path()] as $root) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (in_array($file->getExtension(), ['php', 'css', 'js', 'html'], true)
                && stripos(file_get_contents($file->getPathname()), 'sneat') !== false) {
                $hits[] = $file->getPathname();
            }
        }
    }

    expect($hits)->toBe([])->and(is_dir(public_path('sneat')))->toBeFalse();
});

test('the sidebar panel uses the round profile logo and links to the landing page of the role', function () {
    expect(openHome('agent')->getContent())
        ->toMatch('/<aside id="layout-menu".*?href="'.preg_quote(route('inbox.index'), '/').'" class="app-brand-link".*?img src="[^"]*img\/logo-profil\.jpg"/s')
        ->and(file_exists(public_path('img/logo-profil.jpg')))->toBeTrue();
});

test('the conversations page has the three columns', function (string $role) {
    $this->actingAs(layoutUser($role))
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertSee('id="conversationListPanel"', false)
        ->assertSee('id="threadPanel"', false)
        ->assertSee('id="infoPanel"', false)
        ->assertSee('aria-label="Daftar customer"', false)
        ->assertSee('aria-label="Percakapan"', false)
        ->assertSee('aria-label="Detail profil customer"', false);
})->with(['developer', 'agent']);

test('the conversations menu is active on the conversations page', function () {
    $response = $this->actingAs(layoutUser('agent'))->get(route('inbox.index'));

    expect($response->getContent())->toMatch('/menu-item active[^>]*>\s*<a href="'.preg_quote(route('inbox.index'), '/').'"/');
});

test('a user without the inbox permission cannot open conversations', function () {
    $this->actingAs(User::factory()->create())->get(route('inbox.index'))->assertForbidden();
});

test('the conversations frame stacks on small screens and uses three columns on large ones', function () {
    $css = file_get_contents(public_path('css/app.css'));

    expect($css)->toContain('.conversations')
        ->and($css)->toContain('grid-template-columns: var(--inbox-rail-width) 320px minmax(0, 1fr) 340px')
        ->and($css)->toContain('grid-template-columns: minmax(0, 1fr)');
});
