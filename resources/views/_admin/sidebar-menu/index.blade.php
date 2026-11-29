@extends('_admin._layout.app')

@section('title', 'Manajemen Menu Sidebar')

@section('content')
    <x-admin.page-header :title="'Data ' . $page['title']" subtitle="Kelola struktur, urutan, dan hak akses sidebar menu">
        <a navigate href="{{ route('admin.sidebar_menu.refresh_cache') }}"
            class="py-2 px-3.5 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 shadow-2xs dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700 transition-colors">
            <svg class="shrink-0 size-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/>
                <path d="M21 3v5h-5"/>
                <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/>
                <path d="M8 16H3v5"/>
            </svg>
            Refresh Cache
        </a>
        <a navigate href="{{ route('admin.sidebar_menu.role_access', 1) }}"
            class="py-2 px-3.5 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-400 dark:hover:bg-indigo-900/30 shadow-2xs transition-colors">
            <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            Akses per Role
        </a>
        <x-admin.button href="{{ route('admin.sidebar_menu.add') }}" class="font-bold shadow-xs">
            @include('_admin._layout.icons.add')
            Tambah Menu
        </x-admin.button>
    </x-admin.page-header>

    {{-- Filter bar & Drag info --}}
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <form action="{{ route('admin.sidebar_menu.index') }}" method="GET" navigate-form
            class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-64">
                <x-admin.input name="keywords" :value="$keywords ?? ''" placeholder="Cari nama menu..." size="sm" />
            </div>
            <div class="w-full sm:w-48">
                @php
                    $groupOptions = ['' => 'Semua Group'] + collect($groups)->pluck('label', 'key')->toArray();
                @endphp
                <x-admin.select :label="null" name="group" :options="$groupOptions" :value="$group ?? ''" size="sm" class="cursor-pointer" />
            </div>
            <div class="flex items-center gap-2">
                <x-admin.button type="submit" size="sm" color="primary">
                    @include('_admin._layout.icons.search')
                    Filter
                </x-admin.button>
                @if (!empty($keywords) || !empty($group))
                    <x-admin.button href="{{ route('admin.sidebar_menu.index') }}" size="sm" color="outline-secondary">
                        @include('_admin._layout.icons.reset')
                        Reset
                    </x-admin.button>
                @endif
            </div>
        </form>

        <div class="flex items-center gap-3 shrink-0">
            <span id="reorder-status" class="hidden"></span>
            <div class="inline-flex items-center gap-x-2 text-xs text-gray-500 dark:text-neutral-400 bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 px-3 py-1.5 rounded-lg shadow-2xs">
                <svg class="size-4 text-blue-500 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 16v-4"/>
                    <path d="M12 8h.01"/>
                </svg>
                <span>Tarik ikon grip untuk mengubah urutan (tersimpan otomatis)</span>
            </div>
        </div>
    </div>

    @php
        $colorClasses = [
            'blue'    => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'purple'  => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
            'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'orange'  => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
        ];

        $allMenus = collect($data);
        $parentMenus = $allMenus->whereNull('parent_id')->sortBy('sort_order')->values();
        $childrenByParent = $allMenus->whereNotNull('parent_id')->groupBy('parent_id');
        $parentIds = $parentMenus->pluck('id')->all();
        $orphanMenus = $allMenus->filter(fn($m) => !empty($m->parent_id) && !in_array($m->parent_id, $parentIds))->sortBy('sort_order')->values();
    @endphp

    @if ($allMenus->isEmpty())
        <div class="bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-2xl p-12 text-center">
            <x-admin.empty-state />
        </div>
    @else
        {{-- Draggable Parent Menu Cards --}}
        <div id="sortable-parent-list" class="space-y-4">
            @foreach ($parentMenus as $parent)
                @php
                    $groupObj = collect($groups)->firstWhere('key', $parent->group);
                    $colorClass = $colorClasses[$groupObj->color ?? ''] ?? 'bg-gray-100 text-gray-700 dark:bg-neutral-700 dark:text-neutral-300';
                    $hasChildren = $childrenByParent->has($parent->id);
                    $children = $hasChildren ? $childrenByParent->get($parent->id)->sortBy('sort_order')->values() : collect();
                @endphp

                <div class="parent-menu-card bg-white dark:bg-neutral-800 border border-gray-200/90 dark:border-neutral-700 rounded-2xl shadow-xs hover:border-gray-300 dark:hover:border-neutral-600 transition-all duration-200 overflow-hidden {{ !empty($parent->is_hidden) ? 'opacity-65' : '' }}"
                    data-id="{{ $parent->id }}">
                    {{-- Card Main Bar --}}
                    <div class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        {{-- Left details --}}
                        <div class="flex items-center gap-3.5 min-w-0">
                            {{-- Drag Handle --}}
                            <div class="drag-handle-parent cursor-grab active:cursor-grabbing p-1.5 text-gray-400 hover:text-gray-700 dark:text-neutral-500 dark:hover:text-neutral-200 rounded-lg hover:bg-gray-100 dark:hover:bg-neutral-700/60 transition-colors shrink-0"
                                title="Tarik untuk memindahkan menu">
                                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/>
                                    <circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/>
                                </svg>
                            </div>

                            {{-- Menu Icon --}}
                            <div class="size-11 rounded-xl bg-linear-to-br from-gray-50 to-gray-100 dark:from-neutral-700 dark:to-neutral-800 border border-gray-200/70 dark:border-neutral-600 flex items-center justify-center text-gray-700 dark:text-neutral-200 shadow-2xs shrink-0">
                                @if (!empty($parent->icon))
                                    @includeIf($parent->icon)
                                @else
                                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                                    </svg>
                                @endif
                            </div>

                            {{-- Title & Route Info --}}
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-gray-900 dark:text-neutral-100 truncate">
                                        {{ $parent->label }}
                                    </h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $colorClass }}">
                                        {{ $groupObj->label ?? ucfirst($parent->group) }}
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                    @if ($parent->route_name)
                                        <span class="inline-flex items-center gap-1 font-mono text-gray-500 dark:text-neutral-400 bg-gray-50 dark:bg-neutral-900/60 px-2 py-0.5 rounded border border-gray-100 dark:border-neutral-700/80">
                                            <span class="text-gray-400">route:</span> {{ $parent->route_name }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 font-medium text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800/40">
                                            📁 Parent Menu (Dropdown)
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Right details: Badges & Actions --}}
                        <div class="flex flex-wrap items-center justify-between md:justify-end gap-2.5 sm:gap-3 shrink-0">
                            {{-- Order badge --}}
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-100 dark:bg-neutral-700 text-gray-700 dark:text-neutral-300 border border-gray-200/50 dark:border-neutral-600"
                                title="Urutan tampil">
                                Urutan: <strong class="parent-order-num font-mono font-bold text-gray-900 dark:text-white">{{ $parent->sort_order }}</strong>
                            </span>

                            {{-- Submenu count badge (if any) --}}
                            @if ($hasChildren)
                                <span class="submenu-count-badge inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200/60 dark:border-blue-800/60">
                                    {{ count($children) }} Submenu
                                </span>
                            @endif

                            {{-- Access Role count --}}
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $parent->access_count > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/60' : 'bg-gray-100 text-gray-500 dark:bg-neutral-700 dark:text-neutral-400' }}">
                                {{ $parent->access_count }} role
                            </span>

                            {{-- Hidden badge (cache) --}}
                            <span class="hidden-status-badge items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 {{ !empty($parent->is_hidden) ? 'inline-flex' : 'hidden' }}">
                                <svg class="size-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                    <line x1="2" x2="22" y1="2" y2="22"/>
                                </svg>
                                Hidden
                            </span>

                            {{-- Status badge --}}
                            @if ($parent->is_active)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                    Nonaktif
                                </span>
                            @endif

                            {{-- Action Buttons --}}
                            <div class="flex items-center gap-1 pl-1 border-l border-gray-200 dark:border-neutral-700">
                                <button type="button"
                                    onclick="toggleHideMenu({{ $parent->id }}, this)"
                                    data-hidden="{{ !empty($parent->is_hidden) ? '1' : '0' }}"
                                    class="toggle-hide-btn inline-flex items-center justify-center size-8 text-sm font-semibold rounded-lg border cursor-pointer transition-colors {{ !empty($parent->is_hidden) ? 'border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400' : 'border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' }}"
                                    title="{{ !empty($parent->is_hidden) ? 'Tampilkan Menu' : 'Sembunyikan Menu' }}">
                                    @if (!empty($parent->is_hidden))
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    @else
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                            <line x1="2" x2="22" y1="2" y2="22"/>
                                        </svg>
                                    @endif
                                </button>
                                <a navigate
                                    class="inline-flex items-center justify-center size-8 text-sm font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 hover:border-indigo-300 dark:border-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-400 transition-colors"
                                    href="{{ route('admin.sidebar_menu.access', $parent->id) }}" title="Kelola Hak Akses">
                                    @include('_admin._layout.icons.sidebar.change-password')
                                </a>
                                <a navigate
                                    class="inline-flex items-center justify-center size-8 text-sm font-semibold rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 hover:border-blue-300 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-500 transition-colors"
                                    href="{{ route('admin.sidebar_menu.update', $parent->id) }}" title="Edit Menu">
                                    @include('_admin._layout.icons.pencil')
                                </a>
                                <button type="button"
                                    class="inline-flex items-center justify-center size-8 text-sm font-semibold rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 hover:border-red-300 dark:border-red-800 dark:bg-red-900/20 dark:text-red-500 cursor-pointer transition-colors"
                                    title="Hapus Menu" data-hs-overlay="#delete-modal"
                                    onclick="setDeleteData('{{ $parent->id }}', '{{ addslashes($parent->label) }}')">
                                    @include('_admin._layout.icons.trash')
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Submenu Container --}}
                    @if ($hasChildren)
                        <div class="border-t border-gray-100 dark:border-neutral-700/70 bg-gray-50/70 dark:bg-neutral-900/40 p-4 sm:p-5">
                            <div class="flex items-center justify-between mb-3 px-1">
                                <span class="text-xs font-semibold text-gray-500 dark:text-neutral-400 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="size-3.5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                    Submenu Items ({{ count($children) }})
                                </span>
                                <span class="text-2xs text-gray-400 dark:text-neutral-500">Tarik kartu di bawah untuk mengubah urutan submenu</span>
                            </div>

                            <div class="sortable-children-list space-y-2.5" data-parent-id="{{ $parent->id }}">
                                @foreach ($children as $child)
                                    <div class="child-menu-card bg-white dark:bg-neutral-800 border border-gray-200/90 dark:border-neutral-700 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs hover:border-blue-300 dark:hover:border-blue-700/80 transition-all duration-200 {{ !empty($child->is_hidden) ? 'opacity-65' : '' }}"
                                        data-id="{{ $child->id }}">
                                        {{-- Child Left Info --}}
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="drag-handle-child cursor-grab active:cursor-grabbing p-1 text-gray-400 hover:text-gray-700 dark:text-neutral-500 dark:hover:text-neutral-200 rounded hover:bg-gray-100 dark:hover:bg-neutral-700/60 transition-colors shrink-0"
                                                title="Tarik untuk memindahkan submenu">
                                                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/>
                                                    <circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/>
                                                </svg>
                                            </div>

                                            <span class="text-gray-400 dark:text-neutral-500 text-sm font-mono shrink-0 select-none">↳</span>

                                            <div class="min-w-0">
                                                <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200 truncate block">
                                                    {{ $child->label }}
                                                </span>
                                                <code class="text-xs text-gray-500 dark:text-neutral-400 font-mono block truncate">
                                                    {{ $child->route_name ?? '-' }}
                                                </code>
                                            </div>
                                        </div>

                                        {{-- Child Right Badges & Actions --}}
                                        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-neutral-700 text-gray-600 dark:text-neutral-300">
                                                Urutan: <strong class="child-order-num font-mono font-bold">{{ $child->sort_order }}</strong>
                                            </span>

                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $child->access_count > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-neutral-700 dark:text-neutral-400' }}">
                                                {{ $child->access_count }} role
                                            </span>

                                            <span class="hidden-status-badge items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 {{ !empty($child->is_hidden) ? 'inline-flex' : 'hidden' }}">
                                                Hidden
                                            </span>

                                            @if ($child->is_active)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                                    Nonaktif
                                                </span>
                                            @endif

                                            <div class="flex items-center gap-1 pl-1 border-l border-gray-200 dark:border-neutral-700">
                                                <button type="button"
                                                    onclick="toggleHideMenu({{ $child->id }}, this)"
                                                    data-hidden="{{ !empty($child->is_hidden) ? '1' : '0' }}"
                                                    class="toggle-hide-btn inline-flex items-center justify-center size-7 text-xs font-semibold rounded-lg border cursor-pointer transition-colors {{ !empty($child->is_hidden) ? 'border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400' : 'border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300' }}"
                                                    title="{{ !empty($child->is_hidden) ? 'Tampilkan Menu' : 'Sembunyikan Menu' }}">
                                                    @if (!empty($child->is_hidden))
                                                        <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                            <circle cx="12" cy="12" r="3"/>
                                                        </svg>
                                                    @else
                                                        <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                                            <line x1="2" x2="22" y1="2" y2="22"/>
                                                        </svg>
                                                    @endif
                                                </button>
                                                <a navigate
                                                    class="inline-flex items-center justify-center size-7 text-xs font-semibold rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-400 transition-colors"
                                                    href="{{ route('admin.sidebar_menu.access', $child->id) }}" title="Hak Akses">
                                                    @include('_admin._layout.icons.sidebar.change-password')
                                                </a>
                                                <a navigate
                                                    class="inline-flex items-center justify-center size-7 text-xs font-semibold rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-500 transition-colors"
                                                    href="{{ route('admin.sidebar_menu.update', $child->id) }}" title="Edit">
                                                    @include('_admin._layout.icons.pencil')
                                                </a>
                                                <button type="button"
                                                    class="inline-flex items-center justify-center size-7 text-xs font-semibold rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 dark:border-red-800 dark:bg-red-900/20 dark:text-red-500 cursor-pointer transition-colors"
                                                    title="Hapus" data-hs-overlay="#delete-modal"
                                                    onclick="setDeleteData('{{ $child->id }}', '{{ addslashes($child->label) }}')">
                                                    @include('_admin._layout.icons.trash')
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Orphan Menus (Matching search but parent was filtered out) --}}
        @if ($orphanMenus->isNotEmpty())
            <div class="mt-8">
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center justify-center size-5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 text-xs font-bold">!</span>
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-neutral-300">Menu Lainnya yang Cocok dengan Filter</h4>
                </div>
                <div class="space-y-2">
                    @foreach ($orphanMenus as $orphan)
                        <div class="bg-white dark:bg-neutral-800 border border-dashed border-gray-300 dark:border-neutral-700 rounded-xl p-3.5 flex items-center justify-between gap-3 shadow-2xs">
                            <div class="flex items-center gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-sm text-gray-800 dark:text-neutral-200">{{ $orphan->label }}</span>
                                        <span class="text-xs text-gray-400">Parent ID: {{ $orphan->parent_id }}</span>
                                    </div>
                                    <code class="text-xs text-gray-500 font-mono">{{ $orphan->route_name ?? '-' }}</code>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a navigate
                                    class="inline-flex items-center justify-center size-8 text-sm font-semibold rounded-lg border border-blue-200 bg-blue-50 text-blue-600 hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-500"
                                    href="{{ route('admin.sidebar_menu.update', $orphan->id) }}">
                                    @include('_admin._layout.icons.pencil')
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Delete Modal --}}
    <div id="delete-modal" class="hs-overlay hidden size-full fixed top-0 start-0 z-[80] overflow-x-hidden overflow-y-auto"
        role="dialog" tabindex="-1">
        <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-md sm:w-full m-3 sm:mx-auto">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-neutral-800 dark:border-neutral-700">
                <div class="p-6 text-center">
                    <div class="flex justify-center mb-4">
                        <div class="size-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                            @include('_admin._layout.icons.trash')
                        </div>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-neutral-200 mb-1">Hapus Menu Sidebar</h3>
                    <p class="text-sm text-gray-500 dark:text-neutral-400 mb-6">
                        Apakah Anda yakin ingin menghapus menu <strong id="delete-name"></strong>?
                    </p>
                    <form id="delete-form" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="flex justify-center gap-3">
                            <button type="button" data-hs-overlay="#delete-modal"
                                class="py-2 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 hover:bg-gray-50 dark:bg-neutral-800 dark:border-neutral-700 dark:text-white dark:hover:bg-neutral-700 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="py-2 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg bg-red-600 text-white hover:bg-red-700 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Drag-and-Drop Visual Styles --}}
    <style>
        .sortable-ghost-parent {
            opacity: 0.5 !important;
            background-color: rgba(239, 246, 255, 0.75) !important;
            border: 2px dashed #60a5fa !important;
        }
        .dark .sortable-ghost-parent {
            background-color: rgba(30, 58, 138, 0.35) !important;
            border: 2px dashed #3b82f6 !important;
        }
        .sortable-chosen-parent {
            cursor: grabbing !important;
            transform: scale(1.01);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.2), 0 4px 6px -4px rgba(59, 130, 246, 0.1) !important;
            outline: 2px solid rgba(59, 130, 246, 0.5);
        }
        .sortable-drag-parent {
            cursor: grabbing !important;
            opacity: 0.95 !important;
        }

        .sortable-ghost-child {
            opacity: 0.5 !important;
            background-color: rgba(238, 242, 255, 0.75) !important;
            border: 2px dashed #818cf8 !important;
        }
        .dark .sortable-ghost-child {
            background-color: rgba(49, 46, 129, 0.35) !important;
            border: 2px dashed #6366f1 !important;
        }
        .sortable-chosen-child {
            cursor: grabbing !important;
            transform: scale(1.01);
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.2), 0 2px 4px -2px rgba(99, 102, 241, 0.1) !important;
            outline: 2px solid rgba(99, 102, 241, 0.5);
        }
        .sortable-drag-child {
            cursor: grabbing !important;
            opacity: 0.95 !important;
        }
    </style>
@endsection

@push('scripts')
    {{-- SortableJS CDN --}}
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

    <script>
        window.setDeleteData = function (id, name) {
            const nameEl = document.getElementById('delete-name');
            const formEl = document.getElementById('delete-form');
            if (nameEl) nameEl.textContent = name;
            if (formEl) formEl.action = `/admin/sidebar-menu/delete/${id}`;
        };

        window.toggleHideMenu = function (id, btn) {
            if (!btn) return;
            btn.disabled = true;

            fetch(`/admin/sidebar-menu/${id}/toggle-hide`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (res) {
                if (!res.success) {
                    throw new Error(res.message || 'Gagal mengubah status tampil menu');
                }

                const isHidden = Boolean(res.data && res.data.is_hidden);
                const card = btn.closest('.child-menu-card') || btn.closest('.parent-menu-card');
                const isChild = btn.closest('.child-menu-card') !== null;

                if (card) {
                    card.classList.toggle('opacity-65', isHidden);
                    const badge = card.querySelector(':scope > div .hidden-status-badge') || card.querySelector('.hidden-status-badge');
                    if (badge) {
                        badge.classList.toggle('hidden', !isHidden);
                        badge.classList.toggle('inline-flex', isHidden);
                    }
                }

                btn.dataset.hidden = isHidden ? '1' : '0';
                btn.title = isHidden ? 'Tampilkan Menu' : 'Sembunyikan Menu';

                const sizeClass = isChild ? 'size-3.5' : 'size-4';
                btn.innerHTML = isHidden
                    ? `<svg class="${sizeClass}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>`
                    : `<svg class="${sizeClass}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>`;

                if (isHidden) {
                    btn.className = `toggle-hide-btn inline-flex items-center justify-center ${isChild ? 'size-7 text-xs' : 'size-8 text-sm'} font-semibold rounded-lg border cursor-pointer transition-colors border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400`;
                } else {
                    btn.className = `toggle-hide-btn inline-flex items-center justify-center ${isChild ? 'size-7 text-xs' : 'size-8 text-sm'} font-semibold rounded-lg border cursor-pointer transition-colors border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300`;
                }

                if (window.Toastify) {
                    window.Toastify({
                        text: res.message || (isHidden ? 'Menu disembunyikan' : 'Menu ditampilkan kembali'),
                        duration: 2500,
                        close: true,
                        gravity: 'top',
                        position: 'right',
                        style: { background: '#10b981', borderRadius: '0.5rem' }
                    }).showToast();
                }
            })
            .catch(function (error) {
                if (window.Toastify) {
                    window.Toastify({
                        text: error.message || 'Gagal mengubah status tampil menu',
                        duration: 4000,
                        close: true,
                        gravity: 'top',
                        position: 'right',
                        style: { background: '#ef4444', borderRadius: '0.5rem' }
                    }).showToast();
                }
            })
            .finally(function () {
                btn.disabled = false;
            });
        };

        // Initialize drag-and-drop sortable lists
        function initSidebarSortables() {
            if (typeof Sortable === 'undefined') {
                setTimeout(initSidebarSortables, 50);
                return;
            }

            const parentList = document.getElementById('sortable-parent-list');
            if (parentList) {
                if (parentList._sortableInstance) {
                    try { parentList._sortableInstance.destroy(); } catch (e) {}
                }
                parentList._sortableInstance = new Sortable(parentList, {
                    draggable: '.parent-menu-card',
                    handle: '.drag-handle-parent',
                    animation: 200,
                    ghostClass: 'sortable-ghost-parent',
                    chosenClass: 'sortable-chosen-parent',
                    dragClass: 'sortable-drag-parent',
                    onEnd: function () {
                        persistSidebarOrder();
                    }
                });
            }

            const childLists = document.querySelectorAll('.sortable-children-list');
            childLists.forEach(function (childList) {
                if (childList._sortableInstance) {
                    try { childList._sortableInstance.destroy(); } catch (e) {}
                }
                childList._sortableInstance = new Sortable(childList, {
                    group: 'submenus',
                    draggable: '.child-menu-card',
                    handle: '.drag-handle-child',
                    animation: 200,
                    ghostClass: 'sortable-ghost-child',
                    chosenClass: 'sortable-chosen-child',
                    dragClass: 'sortable-drag-child',
                    onEnd: function () {
                        persistSidebarOrder();
                    }
                });
            });
        }

        // Persist order to backend
        function persistSidebarOrder() {
            const items = [];

            // 1. Collect parent menus order
            const parentCards = document.querySelectorAll('#sortable-parent-list > .parent-menu-card');
            parentCards.forEach(function (card, index) {
                const id = parseInt(card.dataset.id);
                const order = (index + 1) * 10;
                const orderBadge = card.querySelector('.parent-order-num');
                if (orderBadge) orderBadge.textContent = order;

                items.push({
                    id: id,
                    sort_order: order,
                    parent_id: null
                });
            });

            // 2. Collect children menus order
            document.querySelectorAll('.sortable-children-list').forEach(function (childList) {
                const parentId = parseInt(childList.dataset.parentId);
                const childCards = childList.querySelectorAll('.child-menu-card');

                childCards.forEach(function (card, index) {
                    const id = parseInt(card.dataset.id);
                    const order = (index + 1) * 10;
                    const orderBadge = card.querySelector('.child-order-num');
                    if (orderBadge) orderBadge.textContent = order;

                    items.push({
                        id: id,
                        sort_order: order,
                        parent_id: parentId
                    });
                });

                // Update counter in parent header
                const parentCard = childList.closest('.parent-menu-card');
                if (parentCard) {
                    const countBadge = parentCard.querySelector('.submenu-count-badge');
                    if (countBadge) {
                        countBadge.textContent = childCards.length + ' Submenu';
                        countBadge.style.display = childCards.length > 0 ? '' : 'none';
                    }
                }
            });

            // Visual feedback indicator
            const statusEl = document.getElementById('reorder-status');
            if (statusEl) {
                statusEl.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800';
                statusEl.innerHTML = '<svg class="animate-spin size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Menyimpan...';
            }

            fetch('{{ route('admin.sidebar_menu.reorder') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ items: items })
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (res) {
                if (res.success) {
                    if (statusEl) {
                        statusEl.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800';
                        statusEl.innerHTML = '<svg class="size-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Urutan tersimpan';
                        setTimeout(function () {
                            statusEl.className = 'hidden';
                        }, 2500);
                    }

                    if (window.Toastify) {
                        window.Toastify({
                            text: res.message || "Urutan menu berhasil diperbarui",
                            duration: 2500,
                            close: true,
                            gravity: "top",
                            position: "right",
                            style: { background: "#10b981", borderRadius: "0.5rem" }
                        }).showToast();
                    }
                } else {
                    throw new Error(res.message || 'Gagal menyimpan urutan');
                }
            })
            .catch(function (error) {
                if (statusEl) {
                    statusEl.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-800';
                    statusEl.innerHTML = 'Gagal menyimpan urutan';
                }
                if (window.Toastify) {
                    window.Toastify({
                        text: error.message || "Gagal menyimpan urutan menu",
                        duration: 4000,
                        close: true,
                        gravity: "top",
                        position: "right",
                        style: { background: "#ef4444", borderRadius: "0.5rem" }
                    }).showToast();
                }
            });
        }

        // Initialize on load and SPA navigation
        document.addEventListener('DOMContentLoaded', initSidebarSortables);
        initSidebarSortables();
    </script>
@endpush
