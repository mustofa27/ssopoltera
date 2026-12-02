<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'SSO Portal' }}</title>
    <style>
        :root {
            --bg-canvas: #f8fafc;
            --bg-surface: #ffffff;
            --bg-subtle: #f1f5f9;
            --sidebar-bg: #0f172a;
            --sidebar-border: rgba(148, 163, 184, 0.14);
            --sidebar-text: #cbd5e1;
            --sidebar-muted: #64748b;
            --sidebar-hover: rgba(148, 163, 184, 0.12);
            --sidebar-active-bg: rgba(59, 130, 246, 0.18);
            --sidebar-active-border: #3b82f6;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --border-strong: #cbd5e1;
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-soft: #eff6ff;
            --success: #15803d;
            --danger: #dc2626;
            --danger-hover: #b91c1c;
            --warning: #b45309;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 14px;
            --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.05);
            --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.05);
            --shadow-lg: 0 14px 34px rgba(15, 23, 42, 0.14);
            --font-sans: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: var(--font-sans);
            font-size: 14px;
            line-height: 1.5;
            background: var(--bg-canvas);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        h2 { font-size: 1.375rem; font-weight: 700; letter-spacing: -0.02em; color: var(--text-primary); }
        h3 { font-size: 1.0625rem; font-weight: 600; letter-spacing: -0.015em; color: var(--text-primary); }
        h4 { font-size: 0.96875rem; font-weight: 600; color: var(--text-primary); }

        a { color: var(--primary); }
        input[type="checkbox"], input[type="radio"] { accent-color: var(--primary); width: 16px; height: 16px; cursor: pointer; }

        .app-shell { min-height: 100vh; }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            background: var(--sidebar-bg);
            color: #fff;
            padding: 16px 12px;
            transition: width 0.2s ease, transform 0.22s ease;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
            border-right: 1px solid var(--sidebar-border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 6px 8px 16px;
            border-bottom: 1px solid var(--sidebar-border);
            margin-bottom: 14px;
            text-decoration: none;
            color: #fff;
            white-space: nowrap;
        }

        .sidebar-brand-mark {
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            color: #fff;
        }

        .sidebar-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .sidebar-brand-title { font-weight: 700; font-size: 15px; letter-spacing: -0.01em; color: #fff; }
        .sidebar-brand-sub { font-size: 11px; color: #94a3b8; font-weight: 500; margin-top: 2px; }

        .sidebar-section-label {
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--sidebar-muted);
            padding: 12px 10px 6px;
            white-space: nowrap;
        }

        .sidebar-nav { display: flex; flex-direction: column; gap: 3px; }

        .sidebar-link {
            color: var(--sidebar-text);
            text-decoration: none;
            padding: 9px 11px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            font-size: 13.5px;
            font-weight: 500;
            position: relative;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .menu-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            min-width: 18px;
            color: #94a3b8;
            transition: color 0.15s ease;
        }

        .menu-icon svg { width: 18px; height: 18px; }

        .sidebar-link:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }

        .sidebar-link:hover .menu-icon { color: #e2e8f0; }

        .sidebar-link.active {
            background: var(--sidebar-active-bg);
            color: #fff;
            font-weight: 600;
        }

        .sidebar-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 7px;
            bottom: 7px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: var(--sidebar-active-border);
        }

        .sidebar-link.active .menu-icon { color: #60a5fa; }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
            z-index: 998;
        }

        /* Main Area & Topbar */
        .main-area {
            margin-left: 260px;
            transition: margin-left 0.2s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 990;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .topbar-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .icon-btn {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-secondary);
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .icon-btn:hover { background: var(--bg-subtle); border-color: var(--border-strong); color: var(--text-primary); }
        .icon-btn svg { width: 18px; height: 18px; }

        .user-menu { position: relative; }

        .user-menu-button {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 5px 10px 5px 6px;
            cursor: pointer;
            display: flex;
            gap: 9px;
            align-items: center;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .user-menu-button:hover { background: var(--bg-subtle); border-color: var(--border-strong); }

        .user-avatar {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #fff;
            font-size: 11.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 0.03em;
        }

        .user-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            min-width: 230px;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            padding: 8px;
            display: none;
            z-index: 1005;
        }

        .user-dropdown.show { display: block; }

        .dropdown-label {
            padding: 8px 10px 10px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 6px;
        }

        .dropdown-user-name { font-size: 13.5px; font-weight: 600; color: var(--text-primary); }
        .dropdown-user-email { font-size: 12px; color: var(--text-muted); margin-top: 2px; word-break: break-all; }

        .dropdown-item {
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            color: var(--text-secondary);
            padding: 9px 10px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .dropdown-item:hover { background: var(--bg-subtle); color: var(--text-primary); }
        .dropdown-item:focus-visible { outline: 2px solid #93c5fd; outline-offset: 1px; }

        .dropdown-item-primary {
            background: var(--primary-soft);
            color: var(--primary-hover);
            border: 1px solid #bfdbfe;
            margin-bottom: 4px;
            font-weight: 600;
        }

        .dropdown-item-primary:hover { background: #dbeafe; color: #1e40af; }
        .dropdown-item-danger:hover { background: #fef2f2; color: var(--danger); }
        .dropdown-item-icon { font-size: 14px; line-height: 1; }

        /* Collapsed Sidebar State */
        .app-shell.collapsed .sidebar { width: 74px; }
        .app-shell.collapsed .main-area { margin-left: 74px; }
        .app-shell.collapsed .sidebar-brand { justify-content: center; padding-left: 0; padding-right: 0; }
        .app-shell.collapsed .sidebar-link { justify-content: center; padding: 10px; }
        .app-shell.collapsed .menu-label,
        .app-shell.collapsed .sidebar-brand-text,
        .app-shell.collapsed .sidebar-section-label { display: none; }

        /* Page Container & Cards */
        .container {
            width: 100%;
            max-width: 1240px;
            margin: 0 auto;
            padding: 24px 24px 40px;
        }

        .card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 22px 24px;
            box-shadow: var(--shadow-md);
        }

        .card-soft {
            background: var(--bg-canvas);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 16px;
            box-shadow: none;
        }

        /* Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 16px;
            font-size: 13.5px;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .plain-list { margin: 0; padding-left: 18px; }
        .plain-list li + li { margin-top: 4px; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: var(--primary);
            color: #fff;
            border: 1px solid transparent;
            padding: 9px 15px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
            box-shadow: var(--shadow-sm);
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
        }

        .btn:hover { background: var(--primary-hover); }
        .btn:active { transform: translateY(0.5px); }
        .btn:focus-visible { outline: 2px solid #93c5fd; outline-offset: 2px; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }

        .btn-secondary {
            background: var(--bg-surface);
            color: var(--text-secondary);
            border-color: var(--border-strong);
        }

        .btn-secondary:hover {
            background: var(--bg-subtle);
            color: var(--text-primary);
            border-color: #94a3b8;
        }

        .btn-warning {
            background: #fffbeb;
            color: #b45309;
            border-color: #fcd34d;
        }

        .btn-warning:hover {
            background: #fef3c7;
            color: #92400e;
            border-color: #f59e0b;
        }

        .btn-danger {
            background: var(--danger);
            color: #fff;
        }

        .btn-danger:hover { background: var(--danger-hover); }

        .btn-sm { padding: 6px 11px; font-size: 12.5px; border-radius: 7px; }

        /* Tables */
        .table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-surface);
        }

        .table thead th {
            background: var(--bg-canvas);
            color: var(--text-muted);
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 11px 14px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        .table td {
            border-bottom: 1px solid #f1f5f9;
            padding: 12px 14px;
            text-align: left;
            vertical-align: middle;
            color: var(--text-secondary);
        }

        .table tbody tr:last-child td { border-bottom: 0; }
        .table tbody tr:hover td { background: #f8fafc; }

        /* Keep action buttons inside tables tidy and compact automatically */
        .table td .btn {
            padding: 5px 10px;
            font-size: 12.5px;
            border-radius: 7px;
            margin-right: 4px;
            margin-bottom: 3px;
        }

        .table td .inline-form .btn { margin-right: 0; }

        .table-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .table-actions .btn { margin: 0; }

        /* Pagination */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        nav[role="navigation"] p {
            margin: 0;
            font-size: 13px;
            color: var(--text-muted);
        }

        nav[role="navigation"] a,
        nav[role="navigation"] span.inline-flex {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 34px;
            min-width: 34px;
            padding: 6px 10px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            background: var(--bg-surface);
            color: var(--text-secondary);
            text-decoration: none;
            line-height: 1;
            font-size: 13px;
            font-weight: 500;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        nav[role="navigation"] a:hover {
            background: var(--bg-subtle);
            border-color: var(--border-strong);
            color: var(--text-primary);
        }

        nav[role="navigation"] span[aria-current="page"] > span {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            font-weight: 600;
        }

        nav[role="navigation"] span[aria-disabled="true"] > span,
        nav[role="navigation"] span.inline-flex.cursor-not-allowed {
            color: #94a3b8;
            background: var(--bg-canvas);
            cursor: not-allowed;
        }

        nav[role="navigation"] svg {
            width: 15px;
            height: 15px;
            display: inline-block;
            vertical-align: middle;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
            border: 1px solid transparent;
        }

        .badge-green { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
        .badge-red { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .badge-blue { background: #e0f2fe; color: #075985; border-color: #bae6fd; }
        .badge-violet { background: #ede9fe; color: #5b21b6; border-color: #ddd6fe; }
        .badge-indigo { background: #e0e7ff; color: #3730a3; border-color: #c7d2fe; }
        .badge-amber { background: #fef3c7; color: #92400e; border-color: #fde68a; }

        /* Forms & Inputs */
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }

        .input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-sm);
            background: var(--bg-surface);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 13.5px;
            line-height: 1.4;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }

        .input[readonly] {
            background: var(--bg-canvas);
            color: var(--text-muted);
        }

        .label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
        }

        /* Layout Utilities */
        .muted { color: var(--text-muted); }
        .mono { font-family: var(--font-mono); font-size: 12.5px; }
        .code-pill {
            display: inline-block;
            font-family: var(--font-mono);
            font-size: 12px;
            background: var(--bg-subtle);
            color: var(--text-secondary);
            padding: 2px 7px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }

        .mb-8 { margin-bottom: 8px; }
        .mb-12 { margin-bottom: 12px; }
        .mb-16 { margin-bottom: 16px; }
        .mb-20 { margin-bottom: 20px; }
        .mb-24 { margin-bottom: 24px; }
        .mt-4 { margin-top: 4px; }
        .mt-8 { margin-top: 8px; }
        .mt-14 { margin-top: 14px; }
        .mt-20 { margin-top: 20px; }
        .mt-28 { margin-top: 24px; }

        .flex { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .inline-form { display: inline; }
        .row-between { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .heading-reset { margin: 0; }
        .heading-top-reset { margin-top: 0; margin-bottom: 4px; }

        .form-inline { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .form-inline .input { flex: 1 1 200px; }
        .form-inline select.input { flex: 0 1 180px; }

        .checkbox-row { display: flex; align-items: center; gap: 8px; margin-top: 28px; }
        .choice-group { display: flex; gap: 10px 14px; flex-wrap: wrap; }
        .choice-item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            background: var(--bg-canvas);
            cursor: pointer;
            font-size: 13px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .choice-item:hover { border-color: var(--border-strong); background: var(--bg-subtle); }

        /* Stat Cards & App Launcher Cards */
        .stat-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 20px 22px;
            box-shadow: var(--shadow-md);
            display: flex;
            flex-direction: column;
            gap: 8px;
            text-decoration: none;
            color: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }
        a.stat-card:hover {
            border-color: #93c5fd;
            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.08);
            transform: translateY(-1px);
        }
        .stat-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .stat-label { font-size: 13px; font-weight: 600; color: var(--text-muted); }
        .stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-soft);
            color: var(--primary);
        }
        .stat-icon svg { width: 18px; height: 18px; }
        .stat-value { font-size: 1.875rem; font-weight: 700; letter-spacing: -0.03em; font-variant-numeric: tabular-nums; line-height: 1.1; }
        .stat-meta { font-size: 12.5px; color: var(--text-muted); }

        .app-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }
        .app-card:hover {
            border-color: #bfdbfe;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
            transform: translateY(-1px);
        }
        .app-avatar {
            width: 40px;
            height: 40px;
            min-width: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* User Picker */
        .user-picker { position: relative; }
        .user-picker-results {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            z-index: 30;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-lg);
            display: none;
            max-height: 240px;
            overflow-y: auto;
            padding: 4px;
        }
        .user-picker-results.show { display: block; }
        .user-picker-option {
            width: 100%;
            border: 0;
            background: transparent;
            text-align: left;
            padding: 8px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
            color: var(--text-primary);
        }
        .user-picker-option:hover { background: var(--bg-subtle); }
        .user-picker-empty { padding: 10px; color: var(--text-muted); font-size: 13px; }

        /* Audit Metadata Details */
        .details-json summary {
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--primary);
            user-select: none;
        }
        .details-json pre {
            margin: 8px 0 0;
            padding: 10px 12px;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 8px;
            font-family: var(--font-mono);
            font-size: 11.5px;
            max-width: 340px;
            overflow-x: auto;
        }

        /* Typography & Spacing Helpers */
        .text-strong { font-weight: 600; color: var(--text-primary); }
        .text-xs { font-size: 12px; }
        .text-sm { font-size: 13px; }
        .text-xl { font-size: 1.875rem; font-weight: 700; letter-spacing: -0.025em; font-variant-numeric: tabular-nums; }
        .text-green { color: var(--success); }
        .text-red { color: var(--danger); }
        .text-center { text-align: center; }
        .p-14 { padding: 16px; }
        .p-20 { padding: 24px; }
        .max-h-220 { max-height: 240px; overflow: auto; border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 12px; background: var(--bg-canvas); }

        /* Toast */
        .toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            background: #0f172a;
            color: #fff;
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 500;
            box-shadow: var(--shadow-lg);
            opacity: 0;
            transform: translateY(12px);
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 9999;
        }
        .toast.show { opacity: 1; transform: translateY(0); }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { width: 230px; }
            .main-area { margin-left: 230px; }
            .app-shell.collapsed .sidebar { width: 72px; }
            .app-shell.collapsed .main-area { margin-left: 72px; }
            .container { padding: 20px 18px 32px; }
        }

        @media (max-width: 768px) {
            .grid,
            .grid-3 { grid-template-columns: 1fr; }
            .sidebar {
                width: 260px;
                transform: translateX(-100%);
            }
            .main-area,
            .app-shell.collapsed .main-area { margin-left: 0; }
            .app-shell.mobile-open .sidebar { transform: translateX(0); }
            .app-shell.mobile-open .sidebar-backdrop { display: block; }
            .app-shell.collapsed .sidebar { width: 260px; }
            .app-shell.collapsed .menu-label,
            .app-shell.collapsed .sidebar-brand-text,
            .app-shell.collapsed .sidebar-section-label { display: initial; }
            .app-shell.collapsed .sidebar-brand-text { display: flex; }
            .app-shell.collapsed .sidebar-link { justify-content: flex-start; padding: 9px 11px; }
            .topbar { padding: 10px 14px; }
            .container { padding: 16px 14px 28px; }
            .card { padding: 16px; }
            .table th,
            .table td { white-space: nowrap; }
            .user-menu-name { max-width: 110px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        }
    </style>
</head>
<body>
    @auth
        @php
            $currentUser = auth()->user();
            $nameParts = preg_split('/\s+/', trim((string) $currentUser->name)) ?: [];
            $initials = collect($nameParts)
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                ->implode('') ?: 'U';

            $routeTitleMap = [
                'dashboard' => 'Dashboard',
                'users.*' => 'User Management',
                'departments.*' => 'Departments',
                'program-studies.*' => 'Program Studies',
                'support-units.*' => 'Support Units',
                'direction-board.*' => 'Direction Board',
                'profile-sync.*' => 'Microsoft Profile Sync',
                'roles.*' => 'Roles & Permissions',
                'applications.*' => 'Registered Applications',
                'sessions.*' => 'Active Sessions',
                'tokens.*' => 'OAuth Tokens',
                'audit-logs.*' => 'Audit Logs',
                'profile.*' => 'My Profile',
            ];

            $topbarTitle = 'SSO Portal';
            foreach ($routeTitleMap as $pattern => $label) {
                if (request()->routeIs($pattern)) {
                    $topbarTitle = $label;
                    break;
                }
            }

            $canManageDirectory = $currentUser->hasPermission('manage_users');
            $canManageSecurity = $currentUser->hasPermission('manage_roles')
                || $currentUser->hasPermission('manage_applications')
                || $currentUser->hasPermission('manage_sessions')
                || $currentUser->hasPermission('view_audit_logs');
        @endphp

        <div id="app-shell" class="app-shell">
            <div id="sidebar-backdrop" class="sidebar-backdrop"></div>

            <aside class="sidebar" aria-label="Primary Navigation">
                <a class="sidebar-brand" href="{{ route('dashboard') }}">
                    <span class="sidebar-brand-mark" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                    <span class="sidebar-brand-text">
                        <span class="sidebar-brand-title">SSO Portal</span>
                        <span class="sidebar-brand-sub">Campus Identity</span>
                    </span>
                </a>

                <nav class="sidebar-nav">
                    <div class="sidebar-section-label">Overview</div>
                    <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        <span class="menu-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        </span>
                        <span class="menu-label">Dashboard</span>
                    </a>

                    @if($canManageDirectory)
                        <div class="sidebar-section-label">Directory</div>
                        <a class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <span class="menu-label">Users</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('departments.*') ? 'active' : '' }}" href="{{ route('departments.index') }}" @if(request()->routeIs('departments.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/></svg>
                            </span>
                            <span class="menu-label">Departments</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('program-studies.*') ? 'active' : '' }}" href="{{ route('program-studies.index') }}" @if(request()->routeIs('program-studies.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/></svg>
                            </span>
                            <span class="menu-label">Programs</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('support-units.*') ? 'active' : '' }}" href="{{ route('support-units.index') }}" @if(request()->routeIs('support-units.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>
                            </span>
                            <span class="menu-label">Support Units</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('direction-board.*') ? 'active' : '' }}" href="{{ route('direction-board.edit') }}" @if(request()->routeIs('direction-board.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                            </span>
                            <span class="menu-label">Direction Board</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('profile-sync.*') ? 'active' : '' }}" href="{{ route('profile-sync.index') }}" @if(request()->routeIs('profile-sync.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                            </span>
                            <span class="menu-label">Profile Sync</span>
                        </a>
                    @endif

                    @if($canManageSecurity)
                        <div class="sidebar-section-label">Access &amp; Security</div>
                    @endif

                    @if($currentUser->hasPermission('manage_roles'))
                        <a class="sidebar-link {{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}" @if(request()->routeIs('roles.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <span class="menu-label">Roles</span>
                        </a>
                    @endif
                    @if($currentUser->hasPermission('manage_applications'))
                        <a class="sidebar-link {{ request()->routeIs('applications.*') ? 'active' : '' }}" href="{{ route('applications.index') }}" @if(request()->routeIs('applications.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                            </span>
                            <span class="menu-label">Applications</span>
                        </a>
                    @endif
                    @if($currentUser->hasPermission('manage_sessions'))
                        <a class="sidebar-link {{ request()->routeIs('sessions.*') ? 'active' : '' }}" href="{{ route('sessions.index') }}" @if(request()->routeIs('sessions.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            </span>
                            <span class="menu-label">Sessions</span>
                        </a>
                        <a class="sidebar-link {{ request()->routeIs('tokens.*') ? 'active' : '' }}" href="{{ route('tokens.index') }}" @if(request()->routeIs('tokens.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                            </span>
                            <span class="menu-label">Tokens</span>
                        </a>
                    @endif
                    @if($currentUser->hasPermission('view_audit_logs'))
                        <a class="sidebar-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.index') }}" @if(request()->routeIs('audit-logs.*')) aria-current="page" @endif>
                            <span class="menu-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
                            </span>
                            <span class="menu-label">Audit Logs</span>
                        </a>
                    @endif
                </nav>
            </aside>

            <div class="main-area">
                <header class="topbar">
                    <div class="topbar-left">
                        <button id="sidebar-toggle" class="icon-btn" type="button" aria-label="Toggle navigation menu" aria-expanded="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="3" y1="6" x2="21" y2="6"/>
                                <line x1="3" y1="12" x2="21" y2="12"/>
                                <line x1="3" y1="18" x2="21" y2="18"/>
                            </svg>
                        </button>
                        <span class="topbar-title">{{ $topbarTitle }}</span>
                    </div>

                    <div class="user-menu">
                        <button id="user-menu-button" class="user-menu-button" type="button" aria-haspopup="true" aria-expanded="false">
                            <span class="user-avatar" aria-hidden="true">{{ $initials }}</span>
                            <span class="user-menu-name">{{ $currentUser->name }}</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </button>

                        <div id="user-dropdown" class="user-dropdown" role="menu">
                            <div class="dropdown-label">
                                <div class="dropdown-user-name">{{ $currentUser->name }}</div>
                                <div class="dropdown-user-email">{{ $currentUser->email }}</div>
                            </div>
                            <a class="dropdown-item dropdown-item-primary" href="{{ route('profile.edit') }}" role="menuitem">
                                <span>My Profile</span>
                                <span class="dropdown-item-icon" aria-hidden="true">→</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item dropdown-item-danger" type="submit" role="menuitem">
                                    <span>Sign Out</span>
                                    <span class="dropdown-item-icon" aria-hidden="true">⎋</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="container">
                    @if(session('success'))
                        <div class="alert alert-success" role="status">{{ session('success') }}</div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-error" role="alert">
                            <ul class="plain-list">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main class="container">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-error" role="alert">
                    <ul class="plain-list">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    @endauth

    <div id="app-toast" class="toast" role="status" aria-live="polite"></div>

    <script>
        let toastTimeout;

        function showToast(message) {
            const toast = document.getElementById('app-toast');

            if (! toast) {
                return;
            }

            toast.textContent = message;
            toast.classList.add('show');

            clearTimeout(toastTimeout);

            toastTimeout = setTimeout(() => {
                toast.classList.remove('show');
            }, 2200);
        }

        const appShell = document.getElementById('app-shell');
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');
        const userMenuButton = document.getElementById('user-menu-button');
        const userDropdown = document.getElementById('user-dropdown');

        if (appShell) {
            try {
                if (window.innerWidth > 768 && window.localStorage.getItem('sso_sidebar_collapsed') === '1') {
                    appShell.classList.add('collapsed');
                    if (sidebarToggle) {
                        sidebarToggle.setAttribute('aria-expanded', 'false');
                    }
                }
            } catch (e) {}
        }

        if (sidebarToggle && appShell) {
            sidebarToggle.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    const isOpen = appShell.classList.toggle('mobile-open');
                    sidebarToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    return;
                }

                const isCollapsed = appShell.classList.toggle('collapsed');
                sidebarToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');

                try {
                    window.localStorage.setItem('sso_sidebar_collapsed', isCollapsed ? '1' : '0');
                } catch (e) {}
            });
        }

        if (sidebarBackdrop && appShell) {
            sidebarBackdrop.addEventListener('click', () => {
                appShell.classList.remove('mobile-open');
                if (sidebarToggle) {
                    sidebarToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        if (userMenuButton && userDropdown) {
            const closeUserMenu = () => {
                userDropdown.classList.remove('show');
                userMenuButton.setAttribute('aria-expanded', 'false');
            };

            userMenuButton.addEventListener('click', () => {
                const isOpen = userDropdown.classList.toggle('show');
                userMenuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (event) => {
                const withinMenu = userMenuButton.contains(event.target) || userDropdown.contains(event.target);

                if (! withinMenu) {
                    closeUserMenu();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeUserMenu();
                    if (appShell) {
                        appShell.classList.remove('mobile-open');
                    }
                }
            });
        }

        function initUserPickers() {
            const pickers = document.querySelectorAll('.js-user-picker');

            pickers.forEach((picker) => {
                const url = picker.getAttribute('data-search-url');
                const input = picker.querySelector('.js-user-search');
                const hidden = picker.querySelector('.js-user-id');
                const results = picker.querySelector('.js-user-results');

                if (! url || ! input || ! hidden || ! results) {
                    return;
                }

                input.dataset.selectedLabel = input.value;
                let timerId;
                let activeRequest;

                const closeResults = () => {
                    results.classList.remove('show');
                };

                const renderResults = (items) => {
                    results.textContent = '';

                    if (! items.length) {
                        const empty = document.createElement('div');
                        empty.className = 'user-picker-empty';
                        empty.textContent = 'No users found.';
                        results.appendChild(empty);
                        results.classList.add('show');
                        return;
                    }

                    items.forEach((item) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'user-picker-option';
                        button.dataset.id = String(item.id ?? '');
                        button.dataset.label = String(item.label ?? '');
                        button.textContent = String(item.label ?? '');
                        results.appendChild(button);
                    });

                    results.classList.add('show');
                };

                const searchUsers = (term) => {
                    if (activeRequest) {
                        activeRequest.abort();
                    }

                    const controller = new AbortController();
                    activeRequest = controller;

                    fetch(`${url}?q=${encodeURIComponent(term)}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: controller.signal,
                    })
                        .then((response) => response.ok ? response.json() : { data: [] })
                        .then((payload) => {
                            if (controller.signal.aborted) {
                                return;
                            }

                            renderResults(Array.isArray(payload.data) ? payload.data : []);
                        })
                        .catch((error) => {
                            if (error.name !== 'AbortError') {
                                closeResults();
                            }
                        });
                };

                input.addEventListener('input', () => {
                    const value = input.value.trim();

                    if (value !== input.dataset.selectedLabel) {
                        hidden.value = '';
                    }

                    clearTimeout(timerId);

                    if (value.length < 2) {
                        closeResults();
                        return;
                    }

                    timerId = setTimeout(() => searchUsers(value), 180);
                });

                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeResults();
                    }
                });

                results.addEventListener('click', (event) => {
                    const option = event.target.closest('.user-picker-option');

                    if (! option) {
                        return;
                    }

                    const selectedId = option.getAttribute('data-id') ?? '';
                    const selectedLabel = option.getAttribute('data-label') ?? '';

                    hidden.value = selectedId;
                    input.value = selectedLabel;
                    input.dataset.selectedLabel = selectedLabel;
                    closeResults();
                });

                document.addEventListener('click', (event) => {
                    if (! picker.contains(event.target)) {
                        closeResults();
                    }
                });
            });
        }

        initUserPickers();
    </script>
</body>
</html>
