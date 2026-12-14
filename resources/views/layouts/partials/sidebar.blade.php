@php
    $navItem = 'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition duration-200';
    $navIdle = 'text-[var(--color-sidebar-muted)] hover:bg-[var(--color-sidebar-hover)] hover:text-[var(--color-sidebar-text)]';
    $navActive = 'bg-[var(--color-sidebar-active-bg)] text-[var(--color-sidebar-active-text)] shadow-sm ring-1 ring-[var(--color-sidebar-border)]';
    $subItem = 'block rounded-lg px-9 py-1.5 text-xs font-medium transition duration-200';
    $mobileSubItem = 'block rounded-lg px-3 py-1.5 text-xs font-medium transition duration-200';
    $nestedSubItem = 'block rounded-lg px-4 py-1.5 text-xs font-medium transition duration-200';
    $mobileNestedSubItem = 'block rounded-lg px-3 py-1.5 text-xs font-medium transition duration-200';
    $subIdle = 'text-[var(--color-sidebar-muted)] hover:bg-[var(--color-sidebar-hover)] hover:text-[var(--color-sidebar-text)]';
    $subActive = 'bg-[var(--color-sidebar-active-bg)] text-[var(--color-sidebar-active-text)]';
    $subDisabled = 'cursor-not-allowed text-[var(--color-sidebar-disabled)]';
    $gantiGoModule = $sidebarModules->firstWhere('slug', 'ganti-go');
    $photoRepositoryModule = $sidebarModules->firstWhere('slug', 'photo-repository');
    $programGoModule = $sidebarModules->firstWhere('slug', 'program-go');
    $linkGoModule = $sidebarModules->firstWhere('slug', 'link-go');
    $subjekGoModule = $sidebarModules->firstWhere('slug', 'subjek-go');
    $rubricGoModule = $sidebarModules->firstWhere('slug', 'rubric-grading');
    $regularModules = $sidebarModules->reject(fn ($module) => in_array($module->slug, ['ganti-go', 'photo-repository', 'program-go', 'link-go', 'survey-go', 'subjek-go', 'rubric-grading'], true));
    $isSuperAdmin = (bool) $user?->is_super_admin;
    $canManageGantiGo = $gantiGoModule && $managedModuleIds->contains($gantiGoModule->id);
    $canViewGantiGoAnalytics = $isSuperAdmin || $canManageGantiGo;
    $canManagePhotoRepository = $photoRepositoryModule && ! $isSuperAdmin && $managedModuleIds->contains($photoRepositoryModule->id);
    $canViewPhotoRepositoryAnalytics = $photoRepositoryModule && ($isSuperAdmin || $canManagePhotoRepository);
    $canManageProgramGo = $programGoModule && $managedModuleIds->contains($programGoModule->id);
    $canViewProgramGoAnalytics = $programGoModule && ($isSuperAdmin || $canManageProgramGo);
    $canManageLinkGo = $linkGoModule && $managedModuleIds->contains($linkGoModule->id);
    $canViewLinkGoAnalytics = $linkGoModule && ($isSuperAdmin || $canManageLinkGo);
    $canManageSurvey = $isSuperAdmin;
    $canManageSubjekGo = $subjekGoModule && ! $isSuperAdmin && $managedModuleIds->contains($subjekGoModule->id);
    $canViewSubjekGoAnalytics = $subjekGoModule && ($isSuperAdmin || $canManageSubjekGo);
    $canManageRubricGo = $rubricGoModule && ! $isSuperAdmin && $managedModuleIds->contains($rubricGoModule->id);
    $canManageAcademicCore = $user?->can('manage-academic-core') ?? false;
    $canManageAnyModule = $isSuperAdmin || $managedModuleIds->isNotEmpty();
    $showAdminMenu = $canManageAnyModule || $canManageAcademicCore;
    $academicCoreActive = request()->routeIs('academic-core.*');
    $adminRoutesActive = request()->routeIs('super-admin.users.*')
        || $academicCoreActive
        || request()->routeIs('admin.notifications.*')
        || request()->routeIs('survey-go.*')
        || request()->routeIs('notifications.*')
        || request()->routeIs('admin.module-access-requests.*')
        || request()->routeIs('super-admin.access-control.*')
        || request()->routeIs('super-admin.settings.*');
    $gantiGoAdminActive = request()->routeIs('ganti-go.admin.*')
        || request()->routeIs('ganti-go.analytics')
        || request()->routeIs('ganti-go.courses.*')
        || request()->routeIs('ganti-go.classes.*')
        || request()->routeIs('ganti-go.settings.*');
    $photoRepositoryAdminActive = request()->routeIs('photo-repository.admin.*');
    $subjekGoAdminActive = request()->routeIs('subjek-go.admin.preferences.*')
        || request()->routeIs('subjek-go.sessions.*')
        || request()->routeIs('subjek-go.subject-masters.*')
        || request()->routeIs('subjek-go.class-groups.*')
        || request()->routeIs('subjek-go.offered-subjects.*')
        || request()->routeIs('subjek-go.subject-coordinators.*')
        || request()->routeIs('subjek-go.analytics');
    $programGoAdminActive = request()->routeIs('program-go.admin.*');
    $linkGoAdminActive = request()->routeIs('link-go.admin.*');
    $surveyGoActive = request()->routeIs('survey-go.*');
    $surveyGoDueCount = (! $isSuperAdmin && ($user?->account_status === 'approved'))
        ? app(\App\Modules\SurveyGo\Services\SurveyGoService::class)->dueSurveyCount($user)
        : 0;
    $workspaceLogo = $branding->asset($brandingSettings['sidebar_logo'] ?? null);
    $workspaceBrandText = $brandingSettings['sidebar_brand_text'] ?? $brandingSettings['workspace_brand_text'] ?? 'JTMK';
    $logoSize = in_array($brandingSettings['sidebar_logo_size'] ?? 'medium', ['large', 'medium', 'small'], true) ? $brandingSettings['sidebar_logo_size'] : 'medium';
    $sidebarLogoClasses = [
        'large' => 'h-11 max-h-14 max-w-44',
        'medium' => 'h-6 max-h-7 max-w-[5.5rem]',
        'small' => 'h-3 max-h-4 max-w-[2.75rem]',
    ][$logoSize];
    $sidebarCollapsedLogoClasses = [
        'large' => 'max-h-10 max-w-12',
        'medium' => 'max-h-5 max-w-6',
        'small' => 'max-h-3 max-w-4',
    ][$logoSize];
    $mobileSidebarLogoClasses = [
        'large' => 'h-12 max-h-14 max-w-48',
        'medium' => 'h-6 max-h-7 max-w-24',
        'small' => 'h-3 max-h-4 max-w-12',
    ][$logoSize];
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 hidden border-r border-[var(--color-sidebar-border)] bg-[var(--color-sidebar)] text-[var(--color-sidebar-text)] shadow-xl lg:flex lg:flex-col"
    :class="resizingSidebar ? 'transition-none' : 'transition-all duration-300'"
    :style="{ width: 'var(--sidebar-width)' }"
>
    <div class="relative flex h-20 items-center justify-center border-b border-[var(--color-sidebar-border)] px-3">
        <div class="flex min-w-0 items-center justify-center" :class="sidebarCollapsed ? 'w-full' : 'w-full pe-9'">
            @if ($workspaceLogo)
                <img src="{{ $workspaceLogo }}" alt="{{ $workspaceBrandText }}" class="w-auto max-w-full object-contain transition-[max-height,max-width,height] duration-200" :class="sidebarCollapsed ? @js($sidebarCollapsedLogoClasses) : @js($sidebarLogoClasses)">
            @else
                <span class="jtmk-sidebar-brand truncate text-base font-bold" :class="sidebarCollapsed ? 'text-sm' : 'text-base'">{{ $workspaceBrandText }}</span>
            @endif
        </div>

        <button type="button" @click="toggleSidebar()" class="absolute right-3 hidden rounded-lg p-2 text-[var(--color-sidebar-muted)] transition hover:bg-[var(--color-sidebar-hover)] hover:text-[var(--color-sidebar-text)] lg:inline-flex" x-show="!sidebarCollapsed" x-cloak aria-label="Collapse sidebar">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="m15 18-6-6 6-6" />
            </svg>
        </button>
        <button type="button" @click="toggleSidebar()" class="absolute right-2 hidden rounded-lg p-2 text-[var(--color-sidebar-muted)] transition hover:bg-[var(--color-sidebar-hover)] hover:text-[var(--color-sidebar-text)] lg:inline-flex" x-show="sidebarCollapsed" x-cloak aria-label="Expand sidebar">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="m9 18 6-6-6-6" />
            </svg>
        </button>
    </div>

    <nav
        data-sidebar-scroll-container
        class="flex-1 overflow-y-auto px-3 py-4"
        @click.capture="handleSidebarNavigation($event)"
    >
        <x-sidebar.section :title="__('app.sidebar.workspace')">
            <a href="{{ route('dashboard') }}" title="{{ __('app.sidebar.dashboard') }}" class="{{ $navItem }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}" :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h4A1.5 1.5 0 0 1 11 5.5v4A1.5 1.5 0 0 1 9.5 11h-4A1.5 1.5 0 0 1 4 9.5v-4Z" />
                    <path d="M13 5.5A1.5 1.5 0 0 1 14.5 4h4A1.5 1.5 0 0 1 20 5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4A1.5 1.5 0 0 1 13 9.5v-4Z" />
                    <path d="M4 14.5A1.5 1.5 0 0 1 5.5 13h4a1.5 1.5 0 0 1 1.5 1.5v4A1.5 1.5 0 0 1 9.5 20h-4A1.5 1.5 0 0 1 4 18.5v-4Z" />
                    <path d="M13 14.5a1.5 1.5 0 0 1 1.5-1.5h4a1.5 1.5 0 0 1 1.5 1.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a1.5 1.5 0 0 1-1.5-1.5v-4Z" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('app.sidebar.dashboard') }}</span>
            </a>

            <a href="{{ route('staff-directory.index') }}" title="{{ __('app.sidebar.staff_directory') }}" class="{{ $navItem }} {{ request()->routeIs('staff-directory.*') ? $navActive : $navIdle }}" :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M16 11a4 4 0 1 0-8 0" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                    <path d="M18 4h3" />
                    <path d="M18 8h3" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('app.sidebar.staff_directory') }}</span>
            </a>

            <a href="{{ route('organization-chart.index') }}" title="{{ __('organization-chart.navigation') }}" class="{{ $navItem }} {{ request()->routeIs('organization-chart.*') ? $navActive : $navIdle }}" :class="sidebarCollapsed ? 'justify-center px-2' : 'ms-4'" @if (request()->routeIs('organization-chart.*')) aria-current="page" @endif>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4m-6 4v-4h12v4" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('organization-chart.navigation') }}</span>
            </a>

            <a href="{{ route('module-access-requests.index') }}" title="{{ __('app.sidebar.request_module_access') }}" class="{{ $navItem }} {{ request()->routeIs('module-access-requests.*') ? $navActive : $navIdle }}" :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 5v14" />
                    <path d="M5 12h14" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>{{ __('app.sidebar.request_module_access') }}</span>
            </a>

            @unless ($isSuperAdmin)
                <a href="{{ route('survey-go.dashboard') }}" title="Survey" class="{{ $navItem }} {{ $surveyGoActive ? $navActive : $navIdle }}" :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M6 4h12a2 2 0 0 1 2 2v14H4V6a2 2 0 0 1 2-2Z" />
                        <path d="M8 9h8" />
                        <path d="M8 13h5" />
                    </svg>
                    <span class="min-w-0 flex-1 truncate" x-show="!sidebarCollapsed" x-cloak>Survey</span>
                    @if ($surveyGoDueCount > 0)
                        <span x-show="!sidebarCollapsed" x-cloak class="rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-bold text-amber-700">{{ $surveyGoDueCount }}</span>
                    @endif
                </a>
            @endunless
        </x-sidebar.section>

        <x-sidebar.section :title="__('app.sidebar.modules')">
            @if ($gantiGoModule)
                <x-sidebar.collapsible-submenu id="ganti-go" title="Ganti Go" :active="request()->routeIs('ganti-go.*')" :badge="$canManageGantiGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 5h16" />
                            <path d="M7 5v14" />
                            <path d="M17 5v14" />
                            <path d="M4 19h16" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('ganti-go.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('ganti-go.dashboard') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.dashboard') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('ganti-go.replacements.index') }}" class="{{ $subItem }} {{ request()->routeIs('ganti-go.replacements.*') && ! request()->routeIs('ganti-go.replacements.create') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.replacements') }}</a>
                        <a href="{{ route('ganti-go.replacements.create') }}" class="{{ $subItem }} {{ request()->routeIs('ganti-go.replacements.create') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.create_replacement') }}</a>
                    @endunless
                    @if ($canManageGantiGo || ($isSuperAdmin && $canViewGantiGoAnalytics))
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="ganti-go-admin" title="ADMIN" :active="$gantiGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                @if ($canManageGantiGo || $isSuperAdmin)
                                    <a href="{{ route('ganti-go.admin.monitoring') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('ganti-go.admin.monitoring') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.monitoring') }}</a>
                                @endif
                                @if ($canManageGantiGo)
                                    <a href="{{ route('ganti-go.admin.review-queue') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('ganti-go.admin.review-queue') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.review_queue') }}</a>
                                @endif
                                @if ($canManageGantiGo && $canManageAcademicCore)
                                    <a href="{{ route('ganti-go.courses.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('ganti-go.courses.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.courses') }}</a>
                                    <a href="{{ route('ganti-go.classes.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('ganti-go.classes.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.classes') }}</a>
                                @endif
                                @if ($canManageGantiGo)
                                    <a href="{{ route('ganti-go.settings.edit') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('ganti-go.settings.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.settings') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($photoRepositoryModule)
                <x-sidebar.collapsible-submenu id="photo-repository" title="Photo Repository" :active="request()->routeIs('photo-repository.*')" :badge="$canManagePhotoRepository ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 7a2 2 0 0 1 2-2h2l1.5-2h5L16 5h2a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Z" />
                            <path d="M8 15s1.5-2 4-2 4 2 4 2" />
                            <path d="M12 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('photo-repository.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('photo-repository.dashboard') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.dashboard') }}</a>
                    <a href="{{ route('photo-repository.gallery') }}" class="{{ $subItem }} {{ request()->routeIs('photo-repository.gallery') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.gallery') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('photo-repository.my-photos') }}" class="{{ $subItem }} {{ request()->routeIs('photo-repository.my-photos') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.my_photos') }}</a>
                        <a href="{{ route('photo-repository.upload.create') }}" class="{{ $subItem }} {{ request()->routeIs('photo-repository.upload.*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.upload_photo') }}</a>
                    @endunless
                    @if ($canViewPhotoRepositoryAnalytics || $canManagePhotoRepository)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="photo-repository-admin" title="ADMIN" :active="$photoRepositoryAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                @if ($canViewPhotoRepositoryAnalytics)
                                    <a href="{{ route('photo-repository.admin.analytics') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('photo-repository.admin.analytics') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.analytics') }}</a>
                                @endif
                                @if ($canManagePhotoRepository)
                                    <a href="{{ route('photo-repository.admin.review-queue') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('photo-repository.admin.review-queue') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.review_queue') }}</a>
                                    <a href="{{ route('photo-repository.admin.profiles') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('photo-repository.admin.profiles*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.profiles') }}</a>
                                    <a href="{{ route('photo-repository.admin.categories') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('photo-repository.admin.categories*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.categories') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($programGoModule)
                <x-sidebar.collapsible-submenu id="program-go" title="ProgramGo" :active="request()->routeIs('program-go.*')" :badge="$canManageProgramGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M8 6h13" />
                            <path d="M8 12h13" />
                            <path d="M8 18h13" />
                            <path d="M3 6h.01" />
                            <path d="M3 12h.01" />
                            <path d="M3 18h.01" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('program-go.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('program-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('program-go.activities.create') }}" class="{{ $subItem }} {{ request()->routeIs('program-go.activities.create') ? $subActive : $subIdle }}">Submit Activity</a>
                        <a href="{{ route('program-go.activities.index') }}" class="{{ $subItem }} {{ request()->routeIs('program-go.activities.*') && ! request()->routeIs('program-go.activities.create') ? $subActive : $subIdle }}">Activities</a>
                    @endunless
                    @if ($canManageProgramGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="program-go-admin" title="Admin" :active="$programGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('program-go.admin.review-submissions') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('program-go.admin.review-submissions') ? $subActive : $subIdle }}">Review Submissions</a>
                                <a href="{{ route('program-go.admin.budget-monitoring') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('program-go.admin.budget-monitoring') ? $subActive : $subIdle }}">Budget Monitoring</a>
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @elseif ($isSuperAdmin && $canViewProgramGoAnalytics)
                        <span class="block px-9 pt-3 text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--color-sidebar-muted)]">{{ __('app.common.insights') }}</span>
                        <a href="{{ route('program-go.admin.budget-monitoring') }}" class="{{ $subItem }} {{ request()->routeIs('program-go.admin.budget-monitoring') ? $subActive : $subIdle }}">Budget Monitoring</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($linkGoModule)
                <x-sidebar.collapsible-submenu id="link-go" title="LinkGo" :active="request()->routeIs('link-go.*')" :badge="$canManageLinkGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M10 13a5 5 0 0 0 7.1 0l1.4-1.4a5 5 0 0 0-7.1-7.1L10.7 5" />
                            <path d="M14 11a5 5 0 0 0-7.1 0L5.5 12.4a5 5 0 0 0 7.1 7.1l.7-.7" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('link-go.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('link-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    <a href="{{ route('link-go.library') }}" class="{{ $subItem }} {{ request()->routeIs('link-go.library') || request()->routeIs('link-go.links.show') ? $subActive : $subIdle }}">Link Library</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('link-go.links.create') }}" class="{{ $subItem }} {{ request()->routeIs('link-go.links.create') ? $subActive : $subIdle }}">Submit Link</a>
                        <a href="{{ route('link-go.my-links') }}" class="{{ $subItem }} {{ request()->routeIs('link-go.my-links') || request()->routeIs('link-go.links.edit') ? $subActive : $subIdle }}">My Links</a>
                    @endunless
                    @if ($canManageLinkGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="link-go-admin" title="Admin" :active="$linkGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('link-go.admin.links.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('link-go.admin.links.*') ? $subActive : $subIdle }}">Manage Links</a>
                                <a href="{{ route('link-go.admin.portfolios.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('link-go.admin.portfolios.*') ? $subActive : $subIdle }}">Portfolios</a>
                                <a href="{{ route('link-go.admin.analytics') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('link-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @elseif ($isSuperAdmin && $canViewLinkGoAnalytics)
                        <span class="block px-9 pt-3 text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--color-sidebar-muted)]">{{ __('app.common.insights') }}</span>
                        <a href="{{ route('link-go.admin.analytics') }}" class="{{ $subItem }} {{ request()->routeIs('link-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($subjekGoModule)
                <x-sidebar.collapsible-submenu id="subjek-go" title="SubjekGo" :active="request()->routeIs('subjek-go.*')" :badge="$canManageSubjekGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5Z" />
                            <path d="M8 7h8" />
                            <path d="M8 11h6" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('subjek-go.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('subjek-go.dashboard') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.dashboard') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('subjek-go.preferences.index') }}" class="{{ $subItem }} {{ request()->routeIs('subjek-go.preferences.index') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.subject_preferences') }}</a>
                        <a href="{{ route('subjek-go.my-selections.index') }}" class="{{ $subItem }} {{ request()->routeIs('subjek-go.my-selections.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.my_selections') }}</a>
                        <a href="{{ route('subjek-go.teaching-experience.index') }}" class="{{ $subItem }} {{ request()->routeIs('subjek-go.teaching-experience.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.teaching_experience') }}</a>
                    @endunless
                    @if ($canManageSubjekGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="subjek-go-admin" title="ADMIN" :active="$subjekGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="M9 12h6" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('subjek-go.admin.preferences.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.admin.preferences.*') ? $subActive : $subIdle }}">Preference Review</a>
                                <a href="{{ route('subjek-go.sessions.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.sessions.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.sessions') }}</a>
                                <a href="{{ route('subjek-go.subject-masters.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.subject-masters.*') ? $subActive : $subIdle }}">Academic Subjects</a>
                                <a href="{{ route('subjek-go.class-groups.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.class-groups.*') ? $subActive : $subIdle }}">Class Groups</a>
                                <a href="{{ route('subjek-go.offered-subjects.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.offered-subjects.*') ? $subActive : $subIdle }}">Subject Offerings</a>
                                @if ($canViewSubjekGoAnalytics)
                                    <a href="{{ route('subjek-go.analytics') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('subjek-go.analytics') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.analytics') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                    @if ($isSuperAdmin && $canViewSubjekGoAnalytics)
                        <a href="{{ route('subjek-go.analytics') }}" class="{{ $subItem }} {{ request()->routeIs('subjek-go.analytics') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.analytics') }}</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($rubricGoModule)
                <x-sidebar.collapsible-submenu id="rubric-go" title="RubricGo" :active="request()->routeIs('rubric-grading.*')" :badge="$canManageRubricGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 6h16" />
                            <path d="M4 12h16" />
                            <path d="M4 18h10" />
                            <path d="m15 18 2 2 4-5" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('rubric-grading.dashboard') }}" class="{{ $subItem }} {{ request()->routeIs('rubric-grading.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    <a href="{{ route('rubric-grading.rubrics.index') }}" class="{{ $subItem }} {{ request()->routeIs('rubric-grading.rubrics.*') ? $subActive : $subIdle }}">Rubric</a>
                    <a href="{{ route('rubric-grading.sessions.index') }}" class="{{ $subItem }} {{ request()->routeIs('rubric-grading.sessions.*') ? $subActive : $subIdle }}">Session</a>
                </x-sidebar.collapsible-submenu>
            @endif

            @foreach ($regularModules as $module)
                @php
                    $modulePath = $module->route_prefix ? trim($module->route_prefix, '/') : null;
                    $moduleActive = $modulePath && request()->is($modulePath, "{$modulePath}/*");
                @endphp
                <a href="{{ $module->route_prefix ? url($module->route_prefix) : 'javascript:void(0)' }}" title="{{ $module->name }}" class="{{ $navItem }} {{ $module->route_prefix ? ($moduleActive ? $navActive : $navIdle) : $subDisabled }}" :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 6h16" />
                        <path d="M4 12h16" />
                        <path d="M4 18h10" />
                    </svg>
                    <span class="truncate" x-show="!sidebarCollapsed" x-cloak>{{ $module->name }}</span>
                </a>
            @endforeach

            @if ($sidebarModules->isEmpty())
                <p class="px-3 py-2 text-sm text-[var(--color-sidebar-muted)]" x-show="!sidebarCollapsed" x-cloak>{{ __('app.sidebar.no_modules_assigned') }}</p>
            @endif
        </x-sidebar.section>

        @if ($showAdminMenu)
            <div class="mt-6">
                <x-sidebar.collapsible-submenu id="admin" :title="__('app.sidebar.admin')" :active="$adminRoutesActive">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                            <path d="M9 12h6" />
                        </svg>
                    </x-slot>

                    @if ($user?->is_super_admin)
                        <a href="{{ route('super-admin.users.index') }}" class="{{ $subItem }} {{ request()->routeIs('super-admin.users.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.user_management') }}</a>
                    @endif

                    @if ($canManageAcademicCore)
                        <x-sidebar.collapsible-submenu id="admin-academic-core" :title="__('app.sidebar.academic_core')" :active="$academicCoreActive" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5Z" />
                                    <path d="M8 7h8" />
                                    <path d="M8 11h6" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('academic-core.semesters.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('academic-core.semesters.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_semesters') }}</a>
                            <a href="{{ route('academic-core.subjects.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('academic-core.subjects.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_subjects') }}</a>
                            <a href="{{ route('academic-core.class-groups.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('academic-core.class-groups.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_class_groups') }}</a>
                            <a href="{{ route('academic-core.offerings.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('academic-core.offerings.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.subject_offerings') }}</a>
                        </x-sidebar.collapsible-submenu>
                    @endif

                    @if ($canManageSurvey)
                        <x-sidebar.collapsible-submenu id="admin-survey-go" title="Survey" :active="$surveyGoActive" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M6 3h12a2 2 0 0 1 2 2v14H4V5a2 2 0 0 1 2-2Z" />
                                    <path d="M7 9h10" />
                                    <path d="M7 13h6" />
                                    <path d="M8 19h8" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('survey-go.dashboard') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('survey-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                            <a href="{{ route('survey-go.admin.surveys.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('survey-go.admin.surveys.*') ? $subActive : $subIdle }}">Surveys</a>
                            <a href="{{ route('survey-go.admin.questions.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('survey-go.admin.questions.*') ? $subActive : $subIdle }}">Questions</a>
                            <a href="{{ route('survey-go.admin.responses.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('survey-go.admin.responses.*') ? $subActive : $subIdle }}">Responses</a>
                            <a href="{{ route('survey-go.admin.analytics') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('survey-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                        </x-sidebar.collapsible-submenu>
                    @endif

                    <a href="{{ route('admin.notifications.create') }}" class="{{ $subItem }} {{ request()->routeIs('admin.notifications.*') || request()->routeIs('notifications.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.notifications') }}</a>
                    <a href="{{ route('admin.module-access-requests.index') }}" class="{{ $subItem }} {{ request()->routeIs('admin.module-access-requests.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.access_requests') }}</a>

                    @if ($user?->is_super_admin)
                        <a href="{{ route('super-admin.access-control.index') }}" class="{{ $subItem }} {{ request()->routeIs('super-admin.access-control.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.access_control') }}</a>
                        <a href="{{ route('super-admin.settings.branding.edit') }}" class="{{ $subItem }} {{ request()->routeIs('super-admin.settings.branding.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.branding_settings') }}</a>
                        <x-sidebar.collapsible-submenu id="admin-email" :title="__('app.sidebar.email')" :active="request()->routeIs('super-admin.settings.mail.*') || request()->routeIs('super-admin.email-logs.*')" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <path d="m3 7 9 6 9-6" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('super-admin.settings.mail.edit') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('super-admin.settings.mail.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.mail_setting') }}</a>
                            <a href="{{ route('super-admin.email-logs.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('super-admin.email-logs.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.email_log') }}</a>
                        </x-sidebar.collapsible-submenu>
                        <a href="{{ route('super-admin.announcements.create') }}" class="{{ $subItem }} {{ request()->routeIs('super-admin.announcements.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.announcements') }}</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            </div>
        @endif
    </nav>

    <button
        type="button"
        x-show="!sidebarCollapsed"
        x-cloak
        @pointerdown="startSidebarResize($event)"
        class="absolute -right-1 top-0 hidden h-full w-2 cursor-col-resize touch-none items-center justify-center outline-none transition hover:bg-[var(--color-accent-soft)] focus:bg-[var(--color-accent-soft)] lg:flex"
        aria-label="Resize sidebar"
        title="Resize sidebar"
    >
        <span class="h-12 w-0.5 rounded-full bg-[var(--color-sidebar-border)] opacity-80"></span>
    </button>
</aside>

<div x-show="sidebarOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-slate-950/50 lg:hidden" @click="sidebarOpen = false"></div>

<aside
    x-show="sidebarOpen"
    x-cloak
    x-transition
    class="fixed inset-y-0 left-0 z-50 w-80 overflow-y-auto border-r border-[var(--color-sidebar-border)] bg-[var(--color-sidebar)] p-4 text-[var(--color-sidebar-text)] shadow-2xl lg:hidden"
    data-sidebar-scroll-container
    x-data="{ sidebarCollapsed: false }"
    @click.capture="handleSidebarNavigation($event)"
>
    <div class="flex items-center justify-between">
        <div class="flex min-w-0 flex-1 items-center justify-center pe-10">
            @if ($workspaceLogo)
                <img src="{{ $workspaceLogo }}" alt="{{ $workspaceBrandText }}" class="{{ $mobileSidebarLogoClasses }} w-auto object-contain transition-[max-height,max-width,height] duration-200">
            @else
                <span class="jtmk-sidebar-brand text-base font-bold">{{ $workspaceBrandText }}</span>
            @endif
        </div>
        <button @click="sidebarOpen = false" class="rounded-lg p-2 text-[var(--color-sidebar-muted)] transition hover:bg-[var(--color-sidebar-hover)] hover:text-[var(--color-sidebar-text)]">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M18 6 6 18" />
                <path d="m6 6 12 12" />
            </svg>
        </button>
    </div>

    <nav class="mt-6">
        <x-sidebar.section :title="__('app.sidebar.workspace')">
            <a href="{{ route('dashboard') }}" class="{{ $navItem }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h4A1.5 1.5 0 0 1 11 5.5v4A1.5 1.5 0 0 1 9.5 11h-4A1.5 1.5 0 0 1 4 9.5v-4Z" />
                    <path d="M13 5.5A1.5 1.5 0 0 1 14.5 4h4A1.5 1.5 0 0 1 20 5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4A1.5 1.5 0 0 1 13 9.5v-4Z" />
                    <path d="M4 14.5A1.5 1.5 0 0 1 5.5 13h4a1.5 1.5 0 0 1 1.5 1.5v4A1.5 1.5 0 0 1 9.5 20h-4A1.5 1.5 0 0 1 4 18.5v-4Z" />
                    <path d="M13 14.5a1.5 1.5 0 0 1 1.5-1.5h4a1.5 1.5 0 0 1 1.5 1.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a1.5 1.5 0 0 1-1.5-1.5v-4Z" />
                </svg>
                <span>{{ __('app.sidebar.dashboard') }}</span>
            </a>
            <a href="{{ route('staff-directory.index') }}" class="{{ $navItem }} {{ request()->routeIs('staff-directory.*') ? $navActive : $navIdle }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M16 11a4 4 0 1 0-8 0" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                    <path d="M18 4h3" />
                    <path d="M18 8h3" />
                </svg>
                <span>{{ __('app.sidebar.staff_directory') }}</span>
            </a>
            <a href="{{ route('organization-chart.index') }}" class="{{ $navItem }} ms-4 {{ request()->routeIs('organization-chart.*') ? $navActive : $navIdle }}" @if (request()->routeIs('organization-chart.*')) aria-current="page" @endif>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4m-6 4v-4h12v4" />
                </svg>
                <span>{{ __('organization-chart.navigation') }}</span>
            </a>
            <a href="{{ route('module-access-requests.index') }}" class="{{ $navItem }} {{ request()->routeIs('module-access-requests.*') ? $navActive : $navIdle }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 5v14" />
                    <path d="M5 12h14" />
                </svg>
                <span>{{ __('app.sidebar.request_module_access') }}</span>
            </a>
            @unless ($isSuperAdmin)
                <a href="{{ route('survey-go.dashboard') }}" class="{{ $navItem }} {{ $surveyGoActive ? $navActive : $navIdle }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M6 4h12a2 2 0 0 1 2 2v14H4V6a2 2 0 0 1 2-2Z" />
                        <path d="M8 9h8" />
                        <path d="M8 13h5" />
                    </svg>
                    <span class="min-w-0 flex-1 truncate">Survey</span>
                    @if ($surveyGoDueCount > 0)
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-bold text-amber-700">{{ $surveyGoDueCount }}</span>
                    @endif
                </a>
            @endunless
        </x-sidebar.section>

        <x-sidebar.section :title="__('app.sidebar.modules')">
            @if ($gantiGoModule)
                <x-sidebar.collapsible-submenu id="mobile-ganti-go" title="Ganti Go" :active="request()->routeIs('ganti-go.*')" :badge="$canManageGantiGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 5h16" />
                            <path d="M7 5v14" />
                            <path d="M17 5v14" />
                            <path d="M4 19h16" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('ganti-go.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('ganti-go.dashboard') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.dashboard') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('ganti-go.replacements.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('ganti-go.replacements.*') && ! request()->routeIs('ganti-go.replacements.create') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.replacements') }}</a>
                        <a href="{{ route('ganti-go.replacements.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('ganti-go.replacements.create') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.create_replacement') }}</a>
                    @endunless
                    @if ($canManageGantiGo || ($isSuperAdmin && $canViewGantiGoAnalytics))
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="mobile-ganti-go-admin" title="ADMIN" :active="$gantiGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                @if ($canManageGantiGo || $isSuperAdmin)
                                    <a href="{{ route('ganti-go.admin.monitoring') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('ganti-go.admin.monitoring') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.monitoring') }}</a>
                                @endif
                                @if ($canManageGantiGo)
                                    <a href="{{ route('ganti-go.admin.review-queue') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('ganti-go.admin.review-queue') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.review_queue') }}</a>
                                @endif
                                @if ($canManageGantiGo && $canManageAcademicCore)
                                    <a href="{{ route('ganti-go.courses.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('ganti-go.courses.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.courses') }}</a>
                                    <a href="{{ route('ganti-go.classes.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('ganti-go.classes.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.classes') }}</a>
                                @endif
                                @if ($canManageGantiGo)
                                    <a href="{{ route('ganti-go.settings.edit') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('ganti-go.settings.*') ? $subActive : $subIdle }}">{{ __('ganti_go.menu.settings') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($photoRepositoryModule)
                <x-sidebar.collapsible-submenu id="mobile-photo-repository" title="Photo Repository" :active="request()->routeIs('photo-repository.*')" :badge="$canManagePhotoRepository ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 7a2 2 0 0 1 2-2h2l1.5-2h5L16 5h2a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Z" />
                            <path d="M8 15s1.5-2 4-2 4 2 4 2" />
                            <path d="M12 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('photo-repository.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('photo-repository.dashboard') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.dashboard') }}</a>
                    <a href="{{ route('photo-repository.gallery') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('photo-repository.gallery') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.gallery') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('photo-repository.my-photos') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('photo-repository.my-photos') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.my_photos') }}</a>
                        <a href="{{ route('photo-repository.upload.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('photo-repository.upload.*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.upload_photo') }}</a>
                    @endunless
                    @if ($canViewPhotoRepositoryAnalytics || $canManagePhotoRepository)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="mobile-photo-repository-admin" title="ADMIN" :active="$photoRepositoryAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                @if ($canViewPhotoRepositoryAnalytics)
                                    <a href="{{ route('photo-repository.admin.analytics') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('photo-repository.admin.analytics') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.analytics') }}</a>
                                @endif
                                @if ($canManagePhotoRepository)
                                    <a href="{{ route('photo-repository.admin.review-queue') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('photo-repository.admin.review-queue') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.review_queue') }}</a>
                                    <a href="{{ route('photo-repository.admin.profiles') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('photo-repository.admin.profiles*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.profiles') }}</a>
                                    <a href="{{ route('photo-repository.admin.categories') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('photo-repository.admin.categories*') ? $subActive : $subIdle }}">{{ __('photo_repository.menu.categories') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($programGoModule)
                <x-sidebar.collapsible-submenu id="mobile-program-go" title="ProgramGo" :active="request()->routeIs('program-go.*')" :badge="$canManageProgramGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M8 6h13" />
                            <path d="M8 12h13" />
                            <path d="M8 18h13" />
                            <path d="M3 6h.01" />
                            <path d="M3 12h.01" />
                            <path d="M3 18h.01" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('program-go.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('program-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('program-go.activities.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('program-go.activities.create') ? $subActive : $subIdle }}">Submit Activity</a>
                        <a href="{{ route('program-go.activities.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('program-go.activities.*') && ! request()->routeIs('program-go.activities.create') ? $subActive : $subIdle }}">Activities</a>
                    @endunless
                    @if ($canManageProgramGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="mobile-program-go-admin" title="Admin" :active="$programGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('program-go.admin.review-submissions') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('program-go.admin.review-submissions') ? $subActive : $subIdle }}">Review Submissions</a>
                                <a href="{{ route('program-go.admin.budget-monitoring') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('program-go.admin.budget-monitoring') ? $subActive : $subIdle }}">Budget Monitoring</a>
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @elseif ($isSuperAdmin && $canViewProgramGoAnalytics)
                        <span class="block px-3 pt-3 text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--color-sidebar-muted)]">{{ __('app.common.insights') }}</span>
                        <a href="{{ route('program-go.admin.budget-monitoring') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('program-go.admin.budget-monitoring') ? $subActive : $subIdle }}">Budget Monitoring</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($linkGoModule)
                <x-sidebar.collapsible-submenu id="mobile-link-go" title="LinkGo" :active="request()->routeIs('link-go.*')" :badge="$canManageLinkGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M10 13a5 5 0 0 0 7.1 0l1.4-1.4a5 5 0 0 0-7.1-7.1L10.7 5" />
                            <path d="M14 11a5 5 0 0 0-7.1 0L5.5 12.4a5 5 0 0 0 7.1 7.1l.7-.7" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('link-go.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('link-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    <a href="{{ route('link-go.library') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('link-go.library') || request()->routeIs('link-go.links.show') ? $subActive : $subIdle }}">Link Library</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('link-go.links.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('link-go.links.create') ? $subActive : $subIdle }}">Submit Link</a>
                        <a href="{{ route('link-go.my-links') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('link-go.my-links') || request()->routeIs('link-go.links.edit') ? $subActive : $subIdle }}">My Links</a>
                    @endunless
                    @if ($canManageLinkGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="mobile-link-go-admin" title="Admin" :active="$linkGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('link-go.admin.links.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('link-go.admin.links.*') ? $subActive : $subIdle }}">Manage Links</a>
                                <a href="{{ route('link-go.admin.portfolios.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('link-go.admin.portfolios.*') ? $subActive : $subIdle }}">Portfolios</a>
                                <a href="{{ route('link-go.admin.analytics') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('link-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @elseif ($isSuperAdmin && $canViewLinkGoAnalytics)
                        <span class="block px-3 pt-3 text-[0.65rem] font-semibold uppercase tracking-wide text-[var(--color-sidebar-muted)]">{{ __('app.common.insights') }}</span>
                        <a href="{{ route('link-go.admin.analytics') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('link-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($subjekGoModule)
                <x-sidebar.collapsible-submenu id="mobile-subjek-go" title="SubjekGo" :active="request()->routeIs('subjek-go.*')" :badge="$canManageSubjekGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5Z" />
                            <path d="M8 7h8" />
                            <path d="M8 11h6" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('subjek-go.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('subjek-go.dashboard') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.dashboard') }}</a>
                    @unless ($isSuperAdmin)
                        <a href="{{ route('subjek-go.preferences.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('subjek-go.preferences.index') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.subject_preferences') }}</a>
                        <a href="{{ route('subjek-go.my-selections.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('subjek-go.my-selections.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.my_selections') }}</a>
                        <a href="{{ route('subjek-go.teaching-experience.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('subjek-go.teaching-experience.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.teaching_experience') }}</a>
                    @endunless
                    @if ($canManageSubjekGo)
                        <div class="px-2 pt-3">
                            <x-sidebar.collapsible-submenu id="mobile-subjek-go-admin" title="ADMIN" :active="$subjekGoAdminActive">
                                <x-slot name="icon">
                                    <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                                        <path d="M9 12h6" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('subjek-go.admin.preferences.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.admin.preferences.*') ? $subActive : $subIdle }}">Preference Review</a>
                                <a href="{{ route('subjek-go.sessions.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.sessions.*') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.sessions') }}</a>
                                <a href="{{ route('subjek-go.subject-masters.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.subject-masters.*') ? $subActive : $subIdle }}">Academic Subjects</a>
                                <a href="{{ route('subjek-go.class-groups.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.class-groups.*') ? $subActive : $subIdle }}">Class Groups</a>
                                <a href="{{ route('subjek-go.offered-subjects.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.offered-subjects.*') ? $subActive : $subIdle }}">Subject Offerings</a>
                                @if ($canViewSubjekGoAnalytics)
                                    <a href="{{ route('subjek-go.analytics') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('subjek-go.analytics') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.analytics') }}</a>
                                @endif
                            </x-sidebar.collapsible-submenu>
                        </div>
                    @endif
                    @if ($isSuperAdmin && $canViewSubjekGoAnalytics)
                        <a href="{{ route('subjek-go.analytics') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('subjek-go.analytics') ? $subActive : $subIdle }}">{{ __('subjek_go.menu.analytics') }}</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            @endif

            @if ($rubricGoModule)
                <x-sidebar.collapsible-submenu id="mobile-rubric-go" title="RubricGo" :active="request()->routeIs('rubric-grading.*')" :badge="$canManageRubricGo ? __('app.common.admin') : null">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 6h16" />
                            <path d="M4 12h16" />
                            <path d="M4 18h10" />
                            <path d="m15 18 2 2 4-5" />
                        </svg>
                    </x-slot>

                    <a href="{{ route('rubric-grading.dashboard') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('rubric-grading.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                    <a href="{{ route('rubric-grading.rubrics.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('rubric-grading.rubrics.*') ? $subActive : $subIdle }}">Rubric</a>
                    <a href="{{ route('rubric-grading.sessions.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('rubric-grading.sessions.*') ? $subActive : $subIdle }}">Session</a>
                </x-sidebar.collapsible-submenu>
            @endif
        </x-sidebar.section>

        @if ($showAdminMenu)
            <div class="mt-6">
                <x-sidebar.collapsible-submenu id="mobile-admin" :title="__('app.sidebar.admin')" :active="$adminRoutesActive">
                    <x-slot name="icon">
                        <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 3 4 7v6c0 5 3.4 7.5 8 8 4.6-.5 8-3 8-8V7l-8-4Z" />
                            <path d="M9 12h6" />
                        </svg>
                    </x-slot>

                    @if ($user?->is_super_admin)
                        <a href="{{ route('super-admin.users.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('super-admin.users.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.user_management') }}</a>
                    @endif

                    @if ($canManageAcademicCore)
                        <x-sidebar.collapsible-submenu id="mobile-admin-academic-core" :title="__('app.sidebar.academic_core')" :active="$academicCoreActive" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5Z" />
                                    <path d="M8 7h8" />
                                    <path d="M8 11h6" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('academic-core.semesters.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('academic-core.semesters.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_semesters') }}</a>
                            <a href="{{ route('academic-core.subjects.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('academic-core.subjects.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_subjects') }}</a>
                            <a href="{{ route('academic-core.class-groups.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('academic-core.class-groups.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.academic_class_groups') }}</a>
                            <a href="{{ route('academic-core.offerings.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('academic-core.offerings.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.subject_offerings') }}</a>
                        </x-sidebar.collapsible-submenu>
                    @endif

                    @if ($canManageSurvey)
                        <x-sidebar.collapsible-submenu id="mobile-admin-survey-go" title="Survey" :active="$surveyGoActive" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M6 3h12a2 2 0 0 1 2 2v14H4V5a2 2 0 0 1 2-2Z" />
                                    <path d="M7 9h10" />
                                    <path d="M7 13h6" />
                                    <path d="M8 19h8" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('survey-go.dashboard') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('survey-go.dashboard') ? $subActive : $subIdle }}">Dashboard</a>
                            <a href="{{ route('survey-go.admin.surveys.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('survey-go.admin.surveys.*') ? $subActive : $subIdle }}">Surveys</a>
                            <a href="{{ route('survey-go.admin.questions.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('survey-go.admin.questions.*') ? $subActive : $subIdle }}">Questions</a>
                            <a href="{{ route('survey-go.admin.responses.index') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('survey-go.admin.responses.*') ? $subActive : $subIdle }}">Responses</a>
                            <a href="{{ route('survey-go.admin.analytics') }}" class="{{ $mobileNestedSubItem }} {{ request()->routeIs('survey-go.admin.analytics') ? $subActive : $subIdle }}">Analytics</a>
                        </x-sidebar.collapsible-submenu>
                    @endif

                    <a href="{{ route('admin.notifications.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('admin.notifications.*') || request()->routeIs('notifications.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.notifications') }}</a>
                    <a href="{{ route('admin.module-access-requests.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('admin.module-access-requests.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.access_requests') }}</a>
                    @if ($user?->is_super_admin)
                        <a href="{{ route('super-admin.access-control.index') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('super-admin.access-control.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.access_control') }}</a>
                        <a href="{{ route('super-admin.settings.branding.edit') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('super-admin.settings.branding.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.branding_settings') }}</a>
                        <x-sidebar.collapsible-submenu id="admin-email-mobile" :title="__('app.sidebar.email')" :active="request()->routeIs('super-admin.settings.mail.*') || request()->routeIs('super-admin.email-logs.*')" :nested="true">
                            <x-slot name="icon">
                                <svg class="h-4 w-4 text-[var(--color-sidebar-active-text)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <path d="m3 7 9 6 9-6" />
                                </svg>
                            </x-slot>

                            <a href="{{ route('super-admin.settings.mail.edit') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('super-admin.settings.mail.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.mail_setting') }}</a>
                            <a href="{{ route('super-admin.email-logs.index') }}" class="{{ $nestedSubItem }} {{ request()->routeIs('super-admin.email-logs.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.email_log') }}</a>
                        </x-sidebar.collapsible-submenu>
                        <a href="{{ route('super-admin.announcements.create') }}" class="{{ $mobileSubItem }} {{ request()->routeIs('super-admin.announcements.*') ? $subActive : $subIdle }}">{{ __('app.sidebar.announcements') }}</a>
                    @endif
                </x-sidebar.collapsible-submenu>
            </div>
        @endif
    </nav>
</aside>
