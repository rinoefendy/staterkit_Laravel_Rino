<?php

use App\Constants\ResponseConst;
use App\Models\User;
use App\Usecase\Admin\SidebarMenuUsecase;
use Illuminate\Support\Facades\Cache;

test('guest cannot access sidebar menu reorder endpoint', function () {
    $this->postJson(route('admin.sidebar_menu.reorder'), ['items' => []])
        ->assertUnauthorized();
});

test('non-superadmin cannot access sidebar menu reorder endpoint', function () {
    $user = User::factory()->make(['id' => 2, 'access_type' => 2]);

    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.reorder'), ['items' => []])
        ->assertForbidden();
});

test('sidebar menu reorder route is registered', function () {
    expect(route('admin.sidebar_menu.reorder'))->toContain('/admin/sidebar-menu/reorder');
});

test('superadmin gets bad request when reorder items are empty', function () {
    $user = User::factory()->make(['id' => 1, 'access_type' => 1]);

    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.reorder'), ['items' => []])
        ->assertStatus(ResponseConst::HTTP_BAD_REQUEST)
        ->assertJson([
            'success' => false,
            'code' => ResponseConst::HTTP_BAD_REQUEST,
        ]);
});

test('authenticated superadmin can reorder sidebar menu items', function () {
    $user = User::factory()->make(['id' => 1, 'access_type' => 1]);

    $items = [
        ['id' => 1, 'sort_order' => 10, 'parent_id' => null],
        ['id' => 2, 'sort_order' => 20, 'parent_id' => null],
    ];

    $this->mock(SidebarMenuUsecase::class, function ($mock) use ($items) {
        $mock->shouldReceive('reorder')
            ->once()
            ->with($items)
            ->andReturn([
                'success' => true,
                'code' => ResponseConst::HTTP_SUCCESS,
                'message' => 'Urutan menu berhasil diperbarui',
                'data' => [],
            ]);
    });

    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.reorder'), ['items' => $items])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Urutan menu berhasil diperbarui',
        ]);
});

test('sidebar menu index passes no_pagination and renders sortable cards', function () {
    $user = User::factory()->make(['id' => 1, 'access_type' => 1]);

    $menus = collect([
        (object) [
            'id' => 10,
            'parent_id' => null,
            'label' => 'Dashboard',
            'route_name' => 'admin.dashboard',
            'icon' => '_admin._layout.icons.sidebar.dashboard',
            'group' => 'utama',
            'sort_order' => 10,
            'is_active' => 1,
            'parent_label' => null,
            'access_count' => 1,
        ],
        (object) [
            'id' => 11,
            'parent_id' => 10,
            'label' => 'Submenu Test',
            'route_name' => 'admin.dashboard',
            'icon' => null,
            'group' => 'utama',
            'sort_order' => 10,
            'is_active' => 1,
            'parent_label' => 'Dashboard',
            'access_count' => 1,
        ],
    ]);

    $groups = collect([
        (object) ['key' => 'utama', 'label' => 'Utama', 'color' => 'blue'],
    ]);

    $this->mock(SidebarMenuUsecase::class, function ($mock) use ($menus, $groups) {
        $mock->shouldReceive('getAll')
            ->once()
            ->with(['keywords' => null, 'group' => null, 'no_pagination' => true])
            ->andReturn(['success' => true, 'data' => ['list' => $menus]]);
        $mock->shouldReceive('getGroups')
            ->once()
            ->andReturn(['success' => true, 'data' => $groups]);
        $mock->shouldReceive('getGroupKeys')
            ->andReturn(['utama']);
        $mock->shouldReceive('getMenusForSidebar')
            ->andReturn(['success' => true, 'data' => []]);
    });

    $this->actingAs($user)
        ->get(route('admin.sidebar_menu.index'))
        ->assertOk()
        ->assertSee('sortable-parent-list')
        ->assertSee('sortable-children-list')
        ->assertSee('Dashboard')
        ->assertSee('Submenu Test')
        ->assertSee(route('admin.sidebar_menu.reorder'), false);
});

test('sidebar menu add and update forms do not render sort_order input', function () {
    $user = User::factory()->make(['id' => 1, 'access_type' => 1]);

    $groups = collect([
        (object) ['key' => 'utama', 'label' => 'Utama', 'color' => 'blue'],
    ]);

    $menu = [
        'id' => 10,
        'parent_id' => null,
        'label' => 'Dashboard',
        'route_name' => 'admin.dashboard',
        'icon' => '_admin._layout.icons.sidebar.dashboard',
        'group' => 'utama',
        'sort_order' => 30,
        'is_active' => 1,
    ];

    $this->mock(SidebarMenuUsecase::class, function ($mock) use ($groups, $menu) {
        $mock->shouldReceive('getParentOptions')->andReturn(['success' => true, 'data' => []]);
        $mock->shouldReceive('getGroups')->andReturn(['success' => true, 'data' => $groups]);
        $mock->shouldReceive('getGroupKeys')->andReturn(['utama']);
        $mock->shouldReceive('getMenusForSidebar')->andReturn(['success' => true, 'data' => []]);
        $mock->shouldReceive('getByID')->with(10)->andReturn(['success' => true, 'data' => $menu]);
    });

    $this->actingAs($user)
        ->get(route('admin.sidebar_menu.add'))
        ->assertOk()
        ->assertDontSee('name="sort_order"', false);

    $this->actingAs($user)
        ->get(route('admin.sidebar_menu.update', 10))
        ->assertOk()
        ->assertDontSee('name="sort_order"', false);
});

test('guest and non-superadmin cannot toggle hide sidebar menu', function () {
    $this->postJson(route('admin.sidebar_menu.toggle_hide', 10))
        ->assertUnauthorized();

    $user = User::factory()->make(['id' => 2, 'access_type' => 2]);

    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.toggle_hide', 10))
        ->assertForbidden();
});

test('superadmin can toggle hide and unhide sidebar menu in cache', function () {
    Cache::forget(SidebarMenuUsecase::CACHE_HIDDEN_MENU_IDS);
    $user = User::factory()->make(['id' => 1, 'access_type' => 1]);

    $this->partialMock(SidebarMenuUsecase::class, function ($mock) {
        $mock->shouldReceive('flushSidebarCache')->twice();
    });

    // First toggle: hide menu 10
    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.toggle_hide', 10))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'data' => ['id' => 10, 'is_hidden' => true],
        ]);

    expect(Cache::get(SidebarMenuUsecase::CACHE_HIDDEN_MENU_IDS))->toBe([10]);

    // Second toggle: unhide menu 10
    $this->actingAs($user)
        ->postJson(route('admin.sidebar_menu.toggle_hide', 10))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'data' => ['id' => 10, 'is_hidden' => false],
        ]);

    expect(Cache::get(SidebarMenuUsecase::CACHE_HIDDEN_MENU_IDS))->toBe([]);
});
