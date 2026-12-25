<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta name="description" content="POS - Bootstrap Admin Template">
    <meta name="keywords" content="admin, estimates, bootstrap, business, corporate, creative, management, minimal, modern,  html5, responsive">
    <meta name="author" content="Dreamguys - Bootstrap Admin Template">
    <meta name="robots" content="noindex, nofollow">
    <title>@hasSection('title')@yield('title') - {{ config('app.name') }}@else{{ ucwords(str_replace('.', ' - ', Route::currentRouteName())) }}@endif</title>

    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap-datetimepicker.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/animate.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dms.css') }}?v={{ filemtime(public_path('assets/css/dms.css')) }}">

    {{--
        THEME SWITCHER — apply saved/system theme BEFORE first paint to avoid a
        flash of the wrong theme (FOUC). This runs synchronously in <head>.
    --}}
    <script>
        (function () {
            // The logged-in user's saved preference wins over this browser's last choice.
            var saved = @json($actor?->theme_preference);
            var theme = saved || localStorage.getItem('theme') || 'light';
            localStorage.setItem('theme', theme);
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    {{--
        THEME VARIABLES / OVERRIDES
        This is a starting point using CSS variables + a [data-theme="dark"]
        override. Adjust colors here (or move them into style.css) to match
        your existing design system more precisely.
    --}}
    <style>
        /* Theme sets width: 38px; a matching height + cover keeps uploaded photos round instead of stretched. */
        .user-img img.header-avatar {
            height: 38px;
            object-fit: cover;
        }

        :root {
            --body-bg: #f8f9fa;
            --surface-bg: #ffffff;
            --text-color: #292929;
            --border-color: #e2e2e2;
            /* Header stays light in both themes for readable icons/dropdowns */
            --header-bg: #ffffff;
            --header-text: #292929;
            --sidebar-bg: #ffffff;
        }

        [data-theme="dark"] {
            /* Higher-contrast dark palette: near-black bg, near-white text */
            --body-bg: #0f1115;
            --surface-bg: #1a1d23;
            --text-color: #f1f1f1;
            --border-color: #33373f;
            /* Header intentionally NOT overridden — stays light, see below */
            --sidebar-bg: #1a1d23;
        }

        body {
            background-color: var(--body-bg);
            color: var(--text-color);
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        /* Header always uses the light palette, regardless of theme,
           so the theme switcher and its icons stay clearly visible. */
        .header {
            background-color: var(--header-bg);
            color: var(--header-text);
            border-color: #e2e2e2;
        }

        .sidebar,
        .card,
        .table-responsive,
        .dropdown-menu {
            background-color: var(--surface-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] table,
        [data-theme="dark"] .table,
        [data-theme="dark"] input,
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .select2-container--default .select2-selection--single {
            background-color: var(--surface-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        /* Dropdown menus opened FROM the header (theme switcher, profile menu)
           keep the light surface so their text/icons remain visible against
           the light header, even when the rest of the page is dark. */
        .header .dropdown-menu {
            background-color: #ffffff;
            color: #292929;
            border-color: #e2e2e2;
        }

        .header .dropdown-menu .dropdown-item {
            color: #292929;
        }

        .header .dropdown-menu .dropdown-item:hover {
            background-color: #f1f1f1;
            color: #14161a;
        }

        /* Extra dark-mode contrast pass for common text elements below the header */
        [data-theme="dark"] .page-title h4,
        [data-theme="dark"] .page-title h6,
        [data-theme="dark"] h1,
        [data-theme="dark"] h2,
        [data-theme="dark"] h3,
        [data-theme="dark"] h4,
        [data-theme="dark"] h5,
        [data-theme="dark"] h6,
        [data-theme="dark"] p,
        [data-theme="dark"] span,
        [data-theme="dark"] label,
        [data-theme="dark"] td,
        [data-theme="dark"] th {
            color: var(--text-color);
        }

        [data-theme="dark"] .card,
        [data-theme="dark"] .table-responsive {
            box-shadow: none;
        }

        /* Select2 builds its list from <span>s appended to <body> with a white background,
           so the light dark-mode text above would be invisible. Give the list a dark surface. */
        [data-theme="dark"] .select2-dropdown {
            background-color: var(--surface-bg);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .select2-container--default .select2-results__option,
        [data-theme="dark"] .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: var(--text-color);
        }

        [data-theme="dark"] .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: #2a2e36;
            color: var(--text-color);
        }

        [data-theme="dark"] .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #ff9f43;
            color: #ffffff;
        }

        [data-theme="dark"] .select2-container--default .select2-results__option[aria-disabled=true] {
            color: #8a8f98;
        }

        [data-theme="dark"] .select2-container--default .select2-search--dropdown .select2-search__field {
            background-color: var(--body-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #8a8f98;
        }

        /* Tables / CRUD lists. The template's own dark rules target body[data-theme=dark],
           but the theme attribute is set on <html>, so they never apply; these replace them. */
        [data-theme="dark"] .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-color);
            --bs-table-accent-bg: transparent;
            --bs-table-striped-color: var(--text-color);
            --bs-table-hover-bg: #262a32;
            --bs-table-hover-color: #ffffff;
            color: var(--text-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .table thead tr th {
            color: #ffffff;
            background-color: #22262d;
            border-color: var(--border-color);
        }

        [data-theme="dark"] .table tbody tr td {
            color: #d7dbe0;
            border-color: var(--border-color);
        }

        [data-theme="dark"] .table tbody tr:hover,
        [data-theme="dark"] .table tbody tr:hover > td {
            background-color: #262a32;
            color: #ffffff;
        }

        [data-theme="dark"] .table tbody tr td a {
            color: #8ab4f8;
        }

        [data-theme="dark"] .table tbody tr td a:hover {
            color: #ff9f43;
        }

        /* Navy/grey action icons (view, edit, ...) -> light grey. The red delete icon is already visible. */
        [data-theme="dark"] .table td img[src*="/icons/"]:not([src*="delete"]) {
            filter: brightness(0) invert(0.85);
        }

        /* DataTables controls around the table */
        [data-theme="dark"] .dataTables_wrapper .dataTables_info,
        [data-theme="dark"] .dataTables_wrapper .dataTables_length,
        [data-theme="dark"] .dataTables_wrapper .dataTables_length label,
        [data-theme="dark"] .dataTables_wrapper .dataTables_filter label,
        [data-theme="dark"] .dataTables_wrapper .dataTables_empty {
            color: #c3c8cf;
        }

        [data-theme="dark"] .dataTables_wrapper .dataTables_length select,
        [data-theme="dark"] .dataTables_wrapper .dataTables_filter input,
        [data-theme="dark"] .search-set .search-input input[type=search] {
            background-color: var(--body-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .dataTables_wrapper .dataTables_filter input::placeholder,
        [data-theme="dark"] .search-set .search-input input[type=search]::placeholder {
            color: #8a8f98;
        }

        [data-theme="dark"] .pagination .page-link {
            background-color: var(--surface-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .pagination .page-link:hover {
            background-color: #262a32;
            color: #ffffff;
        }

        [data-theme="dark"] .pagination li.active a.page-link {
            background-color: #ff9f43;
            border-color: #ff9f43;
            color: #ffffff;
        }

        [data-theme="dark"] .pagination li.disabled .page-link {
            background-color: var(--surface-bg);
            color: #6c727c;
        }

        /* Native <select> menus */
        [data-theme="dark"] select,
        [data-theme="dark"] select option {
            background-color: var(--surface-bg);
            color: var(--text-color);
        }

        /* Header dropdowns stay light, so their text must stay dark in dark mode too. */
        [data-theme="dark"] .header .dropdown-menu :is(h1, h2, h3, h4, h5, h6, p, label, span:not(.badge):not(.status)) {
            color: #292929;
        }

        .theme-switcher .dropdown-menu {
            min-width: 160px;
        }

        .theme-switcher .dropdown-item.active-theme {
            font-weight: 600;
        }

        .theme-switcher .dropdown-item.active-theme i {
            visibility: visible;
        }

        .theme-switcher .dropdown-item i.check-icon {
            visibility: hidden;
            float: right;
        }
    </style>
</head>

<body>
    <div id="global-loader">
        <div class="whirly-loader"> </div>
    </div>

    <div class="main-wrapper">
        <div class="header">
            <div class="header-left active">
                <a href="{{ $homeUrl }}" class="logo">
                    <img src="{{ asset('assets/img/logo.png') }}?v={{ filemtime(public_path('assets/img/logo.png')) }}" alt="Applicant Document Management System">
                </a>
                <a href="{{ $homeUrl }}" class="logo-small">
                    <img src="{{ asset('assets/img/logo-small.png') }}" alt="">
                </a>
                <a id="toggle_btn" href="javascript:void(0);">
                </a>
            </div>

            <a id="mobile_btn" class="mobile_btn" href="#sidebar">
                <span class="bar-icon">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </a>

            <ul class="nav user-menu">


                {{-- THEME SWITCHER --}}
                <li class="nav-item dropdown has-arrow main-drop theme-switcher">
                    <a href="javascript:void(0);" class="dropdown-toggle nav-link" data-bs-toggle="dropdown" title="Change theme">
                        <i class="fa fa-circle-half-stroke" id="themeIcon"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item theme-option" href="javascript:void(0);" data-theme-choice="light">
                            <i class="fa fa-sun me-2"></i>Light
                            <i class="fa fa-check check-icon"></i>
                        </a>
                        <a class="dropdown-item theme-option" href="javascript:void(0);" data-theme-choice="dark">
                            <i class="fa fa-moon me-2"></i>Dark
                            <i class="fa fa-check check-icon"></i>
                        </a>
                    </div>
                </li>

                <li class="nav-item dropdown has-arrow main-drop">
                    <a href="javascript:void(0);" class="dropdown-toggle nav-link userset" data-bs-toggle="dropdown">
                        <span class="user-img">
                            <img src="{{ $avatarUrl }}" alt="" class="header-avatar">
                            <span class="status online"></span>
                        </span>
                    </a>
                    <div class="dropdown-menu menu-drop-user">
                        <div class="profilename">
                            <div class="profileset">
                                <span class="user-img"><img src="{{ $avatarUrl }}" alt="" class="header-avatar">
                                    <span class="status online"></span></span>
                                <div class="profilesets">
                                    <h6>{{ $displayName }}</h6>
                                    <h5>{{ $roleLabel }}</h5>
                                </div>
                            </div>
                            <hr class="m-0">
                            <a class="dropdown-item" href="{{ $profileUrl }}">
                                <i class="me-2" data-feather="user"></i>
                                {{ $profileLabel }}
                            </a>
                            <a class="dropdown-item" href="{{ $portal === \App\Support\Portal::APPLICANT ? $settingsUrl : route('settings') }}">
                                <i class="me-2" data-feather="settings"></i>Settings</a>

                            <hr class="m-0">
                            @if ($logoutIsPost)
                                <form method="POST" action="{{ $logoutUrl }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item logout pb-0 border-0 bg-transparent w-100 text-start">
                                        <img src="{{ asset('assets/img/icons/log-out.svg') }}" class="me-2" alt="">Logout
                                    </button>
                                </form>
                            @else
                                <a class="dropdown-item logout pb-0" href="{{ $logoutUrl }}">
                                    <img src="{{ asset('assets/img/icons/log-out.svg') }}" class="me-2" alt="img">Logout
                                </a>
                            @endif
                        </div>
                    </div>
                </li>
            </ul>

            <div class="dropdown mobile-user-menu">
                <a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="{{ $profileUrl }}">{{ $profileLabel }}</a>
                    <a class="dropdown-item" href="{{ $portal === \App\Support\Portal::APPLICANT ? $settingsUrl : route('settings') }}">Settings</a>
                    @if ($logoutIsPost)
                        <form method="POST" action="{{ $logoutUrl }}">
                            @csrf
                            <button type="submit" class="dropdown-item border-0 bg-transparent w-100 text-start">Logout</button>
                        </form>
                    @else
                        <a class="dropdown-item" href="{{ $logoutUrl }}">Logout</a>
                    @endif
                </div>
            </div>

        </div>

        <x-sidebar />
        @include('partials.flash')
        @yield('content')
    </div>

    <script src="{{ asset('assets/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('assets/js/feather.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.slimscroll.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap-datetimepicker.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/apexchart/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/apexchart/chart-data.js') }}"></script>
    <script src="{{ asset('assets/js/script.js') }}"></script>
    <script src="{{ asset('assets/js/sidebar.js') }}"></script>

    {{-- THEME SWITCHER LOGIC --}}
    <script>
        (function () {
            var root = document.documentElement;

            function applyTheme(mode) {
                root.setAttribute('data-theme', mode);
                localStorage.setItem('theme', mode);
                updateActiveMenuItem(mode);
                updateThemeIcon(mode);
            }

            function saveTheme(mode) {
                @if ($actor)
                    fetch(@json($themeUrl), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({ theme: mode }),
                    }).then(function (response) {
                        if (!response.ok) console.warn('Theme preference was not saved (HTTP ' + response.status + ').');
                    }).catch(function () {
                        console.warn('Theme preference was not saved (network error).');
                    });
                @endif
            }

            function updateActiveMenuItem(mode) {
                document.querySelectorAll('.theme-option').forEach(function (el) {
                    el.classList.toggle('active-theme', el.getAttribute('data-theme-choice') === mode);
                });
            }

            function updateThemeIcon(mode) {
                var icon = document.getElementById('themeIcon');
                if (!icon) return;
                icon.className = mode === 'dark' ? 'fa fa-moon' : 'fa fa-sun';
            }

            // Wire up the dropdown options
            document.querySelectorAll('.theme-option').forEach(function (el) {
                el.addEventListener('click', function () {
                    var mode = el.getAttribute('data-theme-choice');
                    if (mode === root.getAttribute('data-theme')) return;
                    applyTheme(mode);
                    saveTheme(mode);
                });
            });

            // Reflect current state in the menu/icon on load
            var currentMode = root.getAttribute('data-theme') || 'light';
            updateActiveMenuItem(currentMode);
            updateThemeIcon(currentMode);
        })();
    </script>

    @yield('script')

</body>
</html>