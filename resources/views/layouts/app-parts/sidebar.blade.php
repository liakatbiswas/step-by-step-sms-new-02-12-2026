<aside id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-all duration-300 dark:border-slate-800 dark:bg-slate-900 lg:translate-x-0"
    :class="{ '-translate-x-full': !sidebarOpen }" @click="onSidebarClick($event)" aria-label="{{ __('Sidebar') }}">
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-4 dark:border-slate-800">
        <a href="{{ route('dashboard') }}" class="brand flex items-center gap-2.5 overflow-hidden">
            <img src="{{ $site->logoUrl() }}" alt="{{ $site->localizedSchoolName() }}"
                class="h-9 w-auto shrink-0 rounded-[10px]">
            <span
                class="sidebar-label brand-text line-clamp-2 text-sm leading-tight font-bold tracking-tight text-slate-800 dark:text-white"
                title="{{ $site->localizedSchoolName() }}">{{ $site->localizedSchoolName() }}</span>
        </a>
        <button id="sidebar-close" type="button"
            class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white lg:hidden"
            aria-label="{{ __('Close sidebar') }}" @click="closeSidebar()">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto px-3 py-4">
        <p
            class="sidebar-label sidebar-extra px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
            {{ __('Menu') }}</p>
        <nav class="space-y-1">
            <a href="{{ route('dashboard') }}" @class([
                'nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm',
                'font-semibold bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' => request()->routeIs(
                    'dashboard'),
                'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' => !request()->routeIs(
                    'dashboard'),
            ])>
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="9" rx="1" />
                    <rect x="14" y="3" width="7" height="5" rx="1" />
                    <rect x="14" y="12" width="7" height="9" rx="1" />
                    <rect x="3" y="16" width="7" height="5" rx="1" />
                </svg>
                <span class="sidebar-label">{{ __('Dashboard') }}</span>
            </a>
        </nav>

        <p
            class="sidebar-label sidebar-extra mt-6 px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
            {{ __('Management') }}</p>
        <nav class="space-y-1">
            @if (auth()->user()->canany(['users.view', 'teaching-assignments.manage']))
                <button id="teachers-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'teachers'" @click="toggleSubmenu('teachers')"
                    aria-controls="teachers-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.teachers.*', 'admin.class-teachers.*', 'admin.teaching-assignments.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Teachers') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="teachers-submenu" data-submenu x-cloak x-show="openSubmenu === 'teachers'" x-transition
                    class="sidebar-submenu" aria-label="{{ __('Teachers submenu') }}">
                    @canany(['users.view', 'teaching-assignments.manage'])
                        <a href="{{ route('admin.teachers.index') }}"
                           class="{{ request()->routeIs('admin.teachers.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                            </svg>
                            <span>{{ __('Teacher List') }}</span>
                        </a>
                    @endcanany
                    @can('teaching-assignments.manage')
                        <a href="{{ route('admin.class-teachers.index') }}"
                           class="{{ request()->routeIs('admin.class-teachers.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                            </svg>
                            <span>{{ __('Class Teachers') }}</span>
                        </a>
                        <a href="{{ route('admin.teaching-assignments.index') }}"
                           class="{{ request()->routeIs('admin.teaching-assignments.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                            </svg>
                            <span>{{ __('Teaching Assignments') }}</span>
                        </a>
                    @endcan
                </div>
            @endif
            @if (auth()->user()->can('attendance.take') || auth()->user()->can('attendance.manage-all') || auth()->user()->can('attendance.correct'))
                <button id="attendance-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'attendance'" @click="toggleSubmenu('attendance')"
                    aria-controls="attendance-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('attendance.index', 'attendance.logs', 'attendance.correct') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <path d="M8 2v4M16 2v4M3 10h18" />
                        <path d="m9 16 2 2 4-4" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Attendance') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="attendance-submenu" data-submenu x-cloak x-show="openSubmenu === 'attendance'" x-transition
                    class="sidebar-submenu" aria-label="{{ __('Attendance submenu') }}">
                    @if (auth()->user()->can('attendance.take') || auth()->user()->can('attendance.manage-all'))
                        <a href="{{ route('attendance.index') }}" data-student-nav class="{{ request()->routeIs('attendance.index') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M8 2v4M16 2v4M3 10h18" />
                                <path d="m9 16 2 2 4-4" />
                            </svg>
                            <span>{{ __('Daily Attendance') }}</span>
                        </a>
                    @endif
                    @if (auth()->user()->can('attendance.correct') || auth()->user()->can('attendance.manage-all'))
                        <a href="{{ route('attendance.logs') }}" data-student-nav class="{{ request()->routeIs('attendance.logs') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                <path d="M3 3v5h5" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>{{ __('Attendance Corrections') }}</span>
                        </a>
                    @endif
                </div>
            @endif

            @if (auth()->user()->can('marks.enter') || auth()->user()->can('marks.manage-all') || auth()->user()->can('marks.verify') || auth()->user()->can('marks.approve'))
                <button id="marks-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'marks'" @click="toggleSubmenu('marks')"
                    aria-controls="marks-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('marks.index', 'marks.entry', 'marks.save', 'marks.submit', 'marks.review.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Marks') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="marks-submenu" data-submenu x-cloak x-show="openSubmenu === 'marks'" x-transition
                    class="sidebar-submenu" aria-label="{{ __('Marks submenu') }}">
                    @if (auth()->user()->can('marks.enter') || auth()->user()->can('marks.manage-all'))
                        <a href="{{ route('marks.index') }}" class="{{ request()->routeIs('marks.index', 'marks.entry') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 20h9" />
                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                            </svg>
                            <span>{{ __('Mark Entry') }}</span>
                        </a>
                    @endif
                    @if (auth()->user()->can('marks.verify') || auth()->user()->can('marks.approve') || auth()->user()->can('marks.manage-all'))
                        <a href="{{ route('marks.review.index') }}" class="{{ request()->routeIs('marks.review.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="4" width="14" height="17" rx="2" />
                                <path d="M9 3h6v3H9z" />
                                <path d="m9 14 2 2 4-4" />
                            </svg>
                            <span>{{ __('Mark Verification') }}</span>
                        </a>
                    @endif
                </div>
            @endif

            <!-- Students dropdown -->
            <button id="students-toggle" type="button" data-submenu-toggle :aria-expanded="openSubmenu === 'students'"
                @click="toggleSubmenu('students')" aria-controls="students-submenu"
                class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.students.*', 'admin.admissions.*', 'admin.guardians.*', 'admin.promotions.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
                <span class="sidebar-label flex-1">{{ __('Students') }}</span>
                <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </button>
            <div id="students-submenu" data-submenu x-cloak x-show="openSubmenu === 'students'" x-transition
                class="sidebar-submenu" aria-label="{{ __('Students submenu') }}">
                <a href="{{ route('admin.students.index') }}" data-student-nav
                    class="{{ request()->routeIs('admin.students.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                    </svg>
                    <span>{{ __('Student List') }}</span>
                </a>
                @can('admissions.view')
                    <a href="{{ route('admin.admissions.index') }}" data-student-nav
                        class="{{ request()->routeIs('admin.admissions.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <path d="M14 2v6h6M9 15l2 2 4-4" />
                        </svg>
                        <span>{{ __('Admission Applications') }}</span>
                    </a>
                @endcan
                @can('guardians.view')
                    <a href="{{ route('admin.guardians.index') }}" data-student-nav
                        class="{{ request()->routeIs('admin.guardians.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                        <span>{{ __('Guardians') }}</span>
                    </a>
                @endcan
                @canany(['promotions.manage', 'promotions.exceptional'])
                    <a href="{{ route('admin.promotions.index') }}" data-student-nav
                        class="{{ request()->routeIs('admin.promotions.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 17l6-6 4 4 8-8" />
                            <path d="M15 7h6v6" />
                        </svg>
                        <span>{{ __('Promotions') }}</span>
                    </a>
                @endcanany
            </div>

            @if (auth()->user()->can('exams.manage') || auth()->user()->can('results.view') || auth()->user()->can('results.scheme.manage') || auth()->user()->can('results.calculate') || auth()->user()->can('teacher.view-assigned'))
                <button id="exams-results-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'exams-results'" @click="toggleSubmenu('exams-results')"
                    aria-controls="exams-results-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.exams.*', 'admin.result-schemes.*', 'admin.results.*', 'teacher.results.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19h16M4 15l4-4 4 4 4-6 4 3" />
                        <path d="M7 3h10v4H7zM5 7h14v14H5z" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Exams & Results') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="exams-results-submenu" data-submenu x-cloak x-show="openSubmenu === 'exams-results'" x-transition
                    class="sidebar-submenu" aria-label="{{ __('Exams & Results submenu') }}">
                    @can('exams.manage')
                        <a href="{{ route('admin.exams.index') }}" class="{{ request()->routeIs('admin.exams.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                                <rect x="9" y="3" width="6" height="4" rx="1" />
                                <path d="m9 14 2 2 4-4" />
                            </svg>
                            <span>{{ __('Exams') }}</span>
                        </a>
                    @endcan
                    @if (auth()->user()->can('results.view') || auth()->user()->can('results.scheme.manage') || auth()->user()->can('results.calculate'))
                        <a href="{{ route('admin.result-schemes.index') }}" class="{{ request()->routeIs('admin.result-schemes.*', 'admin.results.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19h16M4 15l4-4 4 4 4-6 4 3" />
                            </svg>
                            <span>{{ __('Results & Merit') }}</span>
                        </a>
                    @endif
                    @can('teacher.view-assigned')
                        <a href="{{ route('teacher.results.index') }}" class="{{ request()->routeIs('teacher.results.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 17v-3M12 17v-6M16 17v-4" />
                            </svg>
                            <span>{{ __('Published Results') }}</span>
                        </a>
                    @endcan
                </div>
            @endif

            @if (auth()->user()->can('reports.students.view') || auth()->user()->can('audit-logs.view'))
                <button id="reports-activity-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'reports-activity'" @click="toggleSubmenu('reports-activity')"
                    aria-controls="reports-activity-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.reports.students.*', 'admin.audit-logs.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14.5" />
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20v4H6.5A2.5 2.5 0 0 1 4 18.5z" />
                        <path d="M8 7h8M8 11h8" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Reports & Activity') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="reports-activity-submenu" data-submenu x-cloak x-show="openSubmenu === 'reports-activity'" x-transition
                    class="sidebar-submenu" aria-label="{{ __('Reports & Activity submenu') }}">
                    @can('reports.students.view')
                        <a href="{{ route('admin.reports.students.index') }}" class="{{ request()->routeIs('admin.reports.students.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 3H5a2 2 0 0 0-2 2v16h18V5a2 2 0 0 0-2-2h-3" />
                                <rect x="8" y="2" width="8" height="4" rx="1" />
                                <path d="M8 11h8M8 15h8M8 19h5" />
                            </svg>
                            <span>{{ __('Student Reports') }}</span>
                        </a>
                    @endcan
                    @can('audit-logs.view')
                        <a href="{{ route('admin.audit-logs.index') }}" class="{{ request()->routeIs('admin.audit-logs.*') ? 'is-active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                                <path d="M3 3v5h5" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>{{ __('Audit Activity Log') }}</span>
                        </a>
                    @endcan
                </div>
            @endif

            {{-- Academic Setting dropdown --}}
            @if (auth()->user()->can('academics.manage') ||
                    auth()->user()->can('subjects.manage') ||
                    auth()->user()->can('students.manage-fourth-subject') ||
                    auth()->user()->can('teaching-assignments.manage') ||
                    auth()->user()->can('admission.manage'))
                <button id="academic-settings-toggle" type="button" data-submenu-toggle
                    :aria-expanded="openSubmenu === 'academic-settings'" @click="toggleSubmenu('academic-settings')"
                    aria-controls="academic-settings-submenu"
                    class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.school-classes.*', 'admin.shifts.*', 'admin.sections.*', 'admin.academic-years.*', 'admin.classrooms.*', 'admin.subjects.*', 'admin.academic-subjects.*', 'admin.fourth-subjects.*', 'admin.class-teachers.*', 'admin.teaching-assignments.*', 'admin.settings.admission.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 7v14" />
                        <path
                            d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z" />
                    </svg>
                    <span class="sidebar-label flex-1">{{ __('Academic Setting') }}</span>
                    <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <div id="academic-settings-submenu" data-submenu x-cloak x-show="openSubmenu === 'academic-settings'"
                    x-transition class="sidebar-submenu" aria-label="{{ __('Academic Setting submenu') }}">
            @can('academics.manage')
                <a href="{{ route('admin.school-classes.index') }}"
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.school-classes.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                    </svg>
                    <span class="sidebar-label">{{ __('School Classes') }}</span>
                </a>

                <a href="{{ route('admin.shifts.index') }}"
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.shifts.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    <span class="sidebar-label">{{ __('Shifts') }}</span>
                </a>

                <a href="{{ route('admin.sections.index') }}"
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.sections.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <rect x="14" y="14" width="7" height="7" rx="1" />
                    </svg>
                    <span class="sidebar-label">{{ __('Sections') }}</span>
                </a>

                <a href="{{ route('admin.academic-years.index') }}"
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.academic-years.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    <span class="sidebar-label">{{ __('Academic Years') }}</span>
                </a>

                <a href="{{ route('admin.classrooms.index') }}"
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.classrooms.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6" />
                    </svg>
                    <span class="sidebar-label">{{ __('Classrooms') }}</span>
                </a>
            @endcan

                @can('subjects.manage')
                    <a href="{{ route('admin.subjects.index') }}"
                        class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.subjects.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span class="sidebar-label">{{ __('Subject Catalog') }}</span>
                    </a>
                    <a href="{{ route('admin.academic-subjects.index') }}"
                        class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.academic-subjects.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" rx="1" />
                            <path d="M9 13h6M9 17h4" />
                        </svg>
                        <span class="sidebar-label">{{ __('Academic Subjects') }}</span>
                    </a>
                @endcan

                @can('teaching-assignments.manage')
                    <a href="{{ route('admin.class-teachers.index') }}"
                       class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.class-teachers.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="10" cy="7" r="4" />
                            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                        <span class="sidebar-label">{{ __('Class Teachers') }}</span>
                    </a>
                    <a href="{{ route('admin.teaching-assignments.index') }}"
                       class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.teaching-assignments.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8 6h13M8 12h13M8 18h13" />
                            <path d="M3 6h.01M3 12h.01M3 18h.01" />
                        </svg>
                        <span class="sidebar-label">{{ __('Teaching Assignments') }}</span>
                    </a>
                @endcan

                @can('students.manage-fourth-subject')
                    <a href="{{ route('admin.fourth-subjects.index') }}"
                        class="nav-link flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.fourth-subjects.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 8v8M8 12h8" />
                        </svg>
                        <span class="sidebar-label">{{ __('Fourth Subjects') }}</span>
                    </a>
                @endcan

                @can('admission.manage')
                    <a href="{{ route('admin.settings.admission.edit') }}"
                        class="{{ request()->routeIs('admin.settings.admission.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
                        </svg>
                        <span>{{ __('Admission Settings') }}</span>
                    </a>
                @endcan
                </div>
            @endif

        {{-- Site Setting dropdown --}}
        <button id="site-settings-toggle" type="button" data-submenu-toggle
            :aria-expanded="openSubmenu === 'site-settings'" @click="toggleSubmenu('site-settings')"
            aria-controls="site-settings-submenu"
            class="nav-link flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium {{ request()->routeIs('admin.users.*', 'admin.contact-verifications.*', 'admin.roles.*', 'admin.settings.site.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="3" />
                <path
                    d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
            </svg>
            <span class="sidebar-label flex-1">{{ __('Site Setting') }}</span>
            <svg class="sidebar-label submenu-chevron h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </button>
        <div id="site-settings-submenu" data-submenu x-cloak x-show="openSubmenu === 'site-settings'" x-transition
            class="sidebar-submenu" aria-label="{{ __('Site Setting submenu') }}">
            @can('users.view')
                <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.users.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span class="sidebar-label">{{ __('Users') }}</span>
                </a>
            @endcan
            @can('users.verify')
                <a href="{{ route('admin.contact-verifications.index') }}"
                    @if (request()->routeIs('admin.contact-verifications.*')) aria-current="page" @endif
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.contact-verifications.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5" />
                    </svg>
                    <span class="sidebar-label">{{ __('Contact Verification') }}</span>
                </a>
            @endcan
            @can('roles.manage')
                <a href="{{ route('admin.roles.index') }}" @if (request()->routeIs('admin.roles.*')) aria-current="page" @endif
                    class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.roles.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    </svg>
                    <span class="sidebar-label">{{ __('Roles') }}</span>
                </a>
            @endcan

            @can('site-settings.manage')
                <a href="{{ route('admin.settings.site.edit') }}" @if (request()->routeIs('admin.settings.site.*')) aria-current="page" @endif
                   class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.settings.site.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" />
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                    </svg>
                    <span class="sidebar-label">{{ __('General Settings') }}</span>
                </a>
            @endcan

            @can('site-content.manage')
                <a href="{{ route('admin.notices.index') }}" @if (request()->routeIs('admin.notices.*')) aria-current="page" @endif
                   class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.notices.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path d="M14 2v6h6M8 13h8M8 17h5" />
                    </svg>
                    <span class="sidebar-label">{{ __('Notices') }}</span>
                </a>

                <a href="{{ route('admin.contact.edit') }}" @if (request()->routeIs('admin.contact.*')) aria-current="page" @endif
                   class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs('admin.contact.*') ? 'bg-indigo-50 font-semibold text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' : 'font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                    <span class="sidebar-label">{{ __('Contact') }}</span>
                </a>
            @endcan

            <a href="#">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
                </svg>
                <span>{{ __('General') }}</span>
                <svg class="submenu-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </a>
        </div>
        </nav>

        @can('teacher.view-assigned')
            <a href="{{ route('teacher.assignments.index') }}"
               class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('teacher.assignments.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="3" width="16" height="18" rx="2" />
                    <path d="M8 8h8M8 12h5M8 16h3" />
                    <path d="m15 15 1.5 1.5L20 13" />
                </svg>
                <span class="sidebar-label">{{ __('My Teaching Assignments') }}</span>
            </a>
            <a href="{{ route('teacher.students.index') }}"
               class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('teacher.students.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="8" r="3" />
                    <path d="M3 20v-1a6 6 0 0 1 12 0v1H3z" />
                    <path d="M16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6V20h-4" />
                </svg>
                <span class="sidebar-label">{{ __('My Assigned Students') }}</span>
            </a>
        @endcan

        @role('student')
            <a href="{{ route('student.results.index') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('student.results.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <span>{{ __('My Results') }}</span>
            </a>
        @endrole

        @role('guardian')
            <a href="{{ route('guardian.results.index') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('guardian.results.*') ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                <span>{{ __('Ward Results') }}</span>
            </a>
        @endrole

        <p
            class="sidebar-label sidebar-extra mt-6 px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
            {{ __('Pages') }}</p>
        <nav class="space-y-1">
            <a href="{{ route('profile.edit') }}"
                class="nav-link flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-white">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                </svg>
                <span class="sidebar-label">{{ __('My Profile') }}</span>
            </a>
        </nav>

        </div>

        <div class="border-t border-slate-200 p-1 dark:border-slate-800">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="nav-link flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-500/10 dark:hover:text-rose-400">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <path d="m16 17 5-5-5-5M21 12H9" />
                    </svg>
                    <span class="sidebar-label">{{ __('Logout') }}</span>
                </button>
            </form>
        </div>
    </aside>
