<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | BMS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            color-scheme: light;
            --bg: #f5f5f5;
            --surface: #ffffff;
            --text: #111111;
            --muted: #737373;
            --border: #e5e5e5;
            --accent: #dc2626;
            --sidebar: #111111;
            --sidebar-text: #ffffff;
            --input: #ffffff;
        }

        [data-theme="dark"] {
            color-scheme: dark;
            --bg: #111111;
            --surface: #1c1c1c;
            --text: #ffffff;
            --muted: #a3a3a3;
            --border: #333333;
            --accent: #ef4444;
            --sidebar: #090909;
            --sidebar-text: #ffffff;
            --input: #262626;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: Arial, sans-serif;
            transition: background .2s, color .2s;
        }

        .bms-sidebar {
            width: 250px;
            min-height: 100vh;
            background: var(--sidebar);
            color: var(--sidebar-text);
            position: fixed;
            inset: 0 auto 0 0;
            padding: 24px 16px;
            z-index: 50;
        }

        .bms-brand {
            font-size: 24px;
            font-weight: 800;
            padding: 8px 12px 28px;
        }

        .bms-brand span {
            color: #ef4444;
        }

        .bms-nav a {
            display: block;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 6px;
            color: #d4d4d4;
            text-decoration: none;
            font-size: 14px;
        }

        .bms-nav a:hover,
        .bms-nav a.active {
            background: #dc2626;
            color: white;
        }

        .bms-main {
            margin-left: 250px;
        }

        .bms-header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .bms-content {
            padding: 28px;
        }

        .bms-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
        }

        .bms-muted {
            color: var(--muted);
        }

        .bms-input {
            width: 100%;
            background: var(--input);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 12px;
            outline: none;
        }

        .bms-input:focus {
            border-color: var(--accent);
        }

        .bms-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border: 0;
            border-radius: 8px;
            background: var(--accent);
            color: white;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .bms-button:hover {
            opacity: .9;
        }

        .bms-button-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .bms-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bms-table th,
        .bms-table td {
            padding: 13px 14px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 14px;
        }

        .bms-table th {
            color: var(--muted);
            font-weight: 700;
        }

        .bms-table tr:last-child td {
            border-bottom: 0;
        }

        .bms-mobile-menu {
            display: none;
        }

        @media(max-width: 768px) {
            .bms-sidebar {
                transform: translateX(-100%);
                transition: transform .2s;
            }

            .bms-sidebar.open {
                transform: translateX(0);
            }

            .bms-main {
                margin-left: 0;
            }

            .bms-content {
                padding: 16px;
            }

            .bms-header {
                padding: 14px 16px;
            }

            .bms-mobile-menu {
                display: inline-flex;
            }

            .bms-table-wrap {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>
    <aside class="bms-sidebar" id="bmsSidebar">
        <div class="bms-brand">BMS<span>.</span></div>

        <nav class="bms-nav">
            @if(auth()->user()->hasRole('Admin'))
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>

            @can('users.view')
            <a href="{{ route('admin.users.index') }}"
                class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                User Management
            </a>
            @endcan

            @can('employees.view')
            <a href="{{ route('admin.employees.index') }}"
                class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}">
                Employee Management
            </a>
            @endcan

            @elseif(auth()->user()->hasRole('Manager'))
            <a href="{{ route('manager.dashboard') }}">Dashboard</a>
            @endif

            @can('attendance.view')
            <a href="{{ route('admin.attendances.index') }}"
                class="{{ request()->routeIs('admin.attendances.*') ? 'active' : '' }}">
                <span>Attendance Management</span>
            </a>
            @endcan
        </nav>

        <div style="position:absolute;bottom:24px;left:16px;right:16px">
            <div style="padding:12px;color:#a3a3a3;font-size:13px">
                {{ auth()->user()->name }}
                <br>
                {{ auth()->user()->getRoleNames()->implode(', ') }}
            </div>
        </div>
    </aside>

    <div class="bms-main">
        <header class="bms-header">
            <div style="display:flex;align-items:center;gap:12px">
                <button type="button" id="menuToggle"
                    class="bms-button bms-button-secondary bms-mobile-menu">
                    ☰
                </button>

                <strong>@yield('page-heading', 'Dashboard')</strong>
            </div>

            <div style="display:flex;align-items:center;gap:10px">
                <button type="button" id="themeToggle"
                    class="bms-button bms-button-secondary">
                    <span id="themeIcon">☾</span>
                    <span id="themeLabel">Dark</span>
                </button>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bms-button">Logout</button>
                </form>
            </div>
        </header>

        <main class="bms-content">
            @if(session('success'))
            <div class="bms-card" style="border-left:4px solid #16a34a;margin-bottom:20px">
                {{ session('success') }}
            </div>
            @endif

            @if($errors->any())
            <div class="bms-card" style="border-left:4px solid #dc2626;margin-bottom:20px">
                <ul style="margin:0;padding-left:20px">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>

</html>