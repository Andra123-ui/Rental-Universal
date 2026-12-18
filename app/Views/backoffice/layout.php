<?php
helper('backoffice');
$nav = $nav ?? '';
$canPayments = admin_can('payment.view') || admin_can('payment.verify') || admin_can('payment.refund') || admin_can('booking.manage');
$canDeposits = admin_can('deposit.view') || admin_can('deposit.manage') || admin_can('payment.refund') || admin_can('booking.manage');
$canCharges = admin_can('charge.view') || admin_can('charge.manage') || admin_can('booking.manage');
$adminName = trim((string) (session()->get('admin_name') ?? 'Admin'));
$adminRole = trim((string) (session()->get('admin_role') ?? 'Staff'));
$adminInitial = $adminName !== '' ? strtoupper(mb_substr($adminName, 0, 1)) : 'A';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($title ?? 'Backoffice') ?> — Backoffice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
    :root {
        --accent: #4F46E5;
        --accent-hover: #4338CA;
        --accent-2: #06B6D4;
        --accent-soft: #EEF2FF;
        --ink: #0F172A;
        --ink-soft: #334155;
        --muted: #64748B;
        --paper: #F1F5F9;
        --card: #FFFFFF;
        --line: #E2E8F0;
        --line-soft: #F1F5F9;
        --sidebar-bg: #0F172A;
        --sidebar-surface: #1E293B;
        --sidebar-text: #94A3B8;
        --sidebar-hover: rgba(255, 255, 255, .07);
        --ok-bg: #DCFCE7;
        --ok-fg: #15803D;
        --warn-bg: #FEF3C7;
        --warn-fg: #B45309;
        --danger-bg: #FEE2E2;
        --danger-fg: #B91C1C;
        --info-bg: #DBEAFE;
        --info-fg: #1D4ED8;
        --off-bg: #F1F5F9;
        --off-fg: #64748B;
        --shadow-xs: 0 1px 2px rgba(15, 23, 42, .04);
        --shadow-sm: 0 1px 3px rgba(15, 23, 42, .06), 0 1px 2px rgba(15, 23, 42, .04);
        --shadow-md: 0 6px 18px -4px rgba(15, 23, 42, .08), 0 2px 6px -2px rgba(15, 23, 42, .04);
        --shadow-lg: 0 20px 40px -16px rgba(15, 23, 42, .22);
        --radius: 14px;
        --radius-sm: 10px;
        --ring: 0 0 0 3px rgba(79, 70, 229, .16);
        --sidebar-w: 264px;
        --topbar-h: 64px;
    }

    * {
        box-sizing: border-box;
    }

    html {
        -webkit-text-size-adjust: 100%;
    }

    body {
        margin: 0;
        display: flex;
        min-height: 100vh;
        background: var(--paper);
        color: var(--ink);
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
        line-height: 1.5;
        overflow-x: hidden;
    }

    body.drawer-open {
        overflow: hidden;
    }

    /* ============ SIDEBAR ============ */
    .sidebar {
        width: var(--sidebar-w);
        flex-shrink: 0;
        overflow-y: auto;
        background: linear-gradient(180deg, #0F172A 0%, #0B1120 100%);
        color: #fff;
        padding: 18px 14px 20px;
        position: sticky;
        top: 0;
        height: 100vh;
        display: flex;
        flex-direction: column;
        gap: 2px;
        border-right: 1px solid rgba(255, 255, 255, .06);
        z-index: 1001;
    }

    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, .22);
        border-radius: 999px;
    }

    .sidebar-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 8px 16px;
        margin-bottom: 6px;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
    }

    .sidebar .brand {
        font-size: 1.08rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #fff;
        text-decoration: none;
    }

    .brand-mark {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: linear-gradient(135deg, var(--accent), var(--accent-2));
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px -4px rgba(79, 70, 229, .65);
        flex-shrink: 0;
    }

    .brand-mark svg {
        width: 18px;
        height: 18px;
        stroke: #fff;
    }

    .brand-sub {
        display: block;
        font-size: .68rem;
        font-weight: 500;
        color: #64748B;
        letter-spacing: .04em;
        text-transform: uppercase;
        margin-top: 1px;
    }

    .sidebar-close {
        display: none;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, .12);
        background: rgba(255, 255, 255, .06);
        color: #CBD5E1;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }

    .sidebar .nav-label {
        margin: 16px 10px 4px;
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #64748B;
    }

    .sidebar a.nav-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 11px;
        border-radius: var(--radius-sm);
        color: var(--sidebar-text);
        text-decoration: none;
        font-size: .875rem;
        font-weight: 500;
        transition: background .16s ease, color .16s ease;
        position: relative;
    }

    .sidebar a.nav-link svg {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        stroke: currentColor;
        opacity: .85;
    }

    .sidebar a.nav-link:hover {
        background: var(--sidebar-hover);
        color: #F8FAFC;
    }

    .sidebar a.nav-link.active {
        background: linear-gradient(120deg, rgba(79, 70, 229, .95), rgba(6, 182, 212, .8));
        color: #fff;
        font-weight: 600;
        box-shadow: 0 8px 20px -8px rgba(79, 70, 229, .85);
    }

    .sidebar a.nav-link.active svg {
        opacity: 1;
    }

    .sidebar .spacer {
        flex: 1;
        min-height: 16px;
    }

    .sidebar-footer {
        margin-top: 8px;
        padding-top: 12px;
        border-top: 1px solid rgba(255, 255, 255, .08);
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .sidebar .who {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 10px;
        border-radius: var(--radius-sm);
        background: rgba(255, 255, 255, .04);
        border: 1px solid rgba(255, 255, 255, .06);
        text-decoration: none;
        color: #E2E8F0;
        transition: background .16s ease;
    }

    .sidebar .who:hover {
        background: rgba(255, 255, 255, .08);
    }

    .who-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent), var(--accent-2));
        color: #fff;
        font-weight: 700;
        font-size: .82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .who-meta {
        min-width: 0;
        flex: 1;
    }

    .who-name {
        font-size: .82rem;
        font-weight: 600;
        color: #F8FAFC;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .who-role {
        font-size: .72rem;
        color: #94A3B8;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sidebar-logout-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 12px;
        border: 1px solid rgba(248, 113, 113, .22);
        border-radius: var(--radius-sm);
        background: rgba(239, 68, 68, .08);
        color: #FCA5A5;
        font: inherit;
        font-size: .84rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .16s ease, color .16s ease;
    }

    .sidebar-logout-btn:hover {
        background: rgba(239, 68, 68, .18);
        color: #FECACA;
    }

    .sidebar-logout-btn svg {
        width: 16px;
        height: 16px;
    }

    .bo-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .5);
        backdrop-filter: blur(2px);
        z-index: 1000;
    }

    .bo-backdrop.open {
        display: block;
    }

    /* ============ APP SHELL (TOPBAR + MAIN) ============ */
    .app-shell {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }

    .topbar {
        height: var(--topbar-h);
        background: rgba(255, 255, 255, .88);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--line);
        padding: 0 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        position: sticky;
        top: 0;
        z-index: 900;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .bo-menu-btn {
        display: none;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--ink);
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        padding: 0;
    }

    .bo-menu-btn:hover {
        background: var(--paper);
    }

    .topbar-crumb {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        font-size: .88rem;
        color: var(--muted);
    }

    .topbar-crumb strong {
        color: var(--ink);
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .topbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .topbar-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 12px 5px 6px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: #fff;
        text-decoration: none;
        color: var(--ink);
        font-size: .82rem;
        font-weight: 600;
        transition: border-color .16s ease, box-shadow .16s ease;
    }

    .topbar-pill:hover {
        border-color: var(--accent);
        box-shadow: var(--shadow-xs);
    }

    .topbar-pill-avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--accent-soft);
        color: var(--accent);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .75rem;
        font-weight: 700;
    }

    .topbar-pill-role {
        font-size: .72rem;
        font-weight: 600;
        color: var(--muted);
        padding: 2px 8px;
        border-radius: 999px;
        background: var(--paper);
    }

    /* ============ MAIN ============ */
    .main {
        flex: 1;
        min-width: 0;
        padding: 26px 30px 48px;
        animation: fadeUp .35s ease both;
    }

    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
        padding-bottom: 18px;
        border-bottom: 1px solid var(--line);
    }

    .page-description {
        margin: 6px 0 0;
        max-width: 720px;
        color: var(--muted);
        font-size: .9rem;
    }

    .section-heading {
        margin: 24px 0 12px;
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -.01em;
    }

    .panel-intro {
        margin: -4px 0 16px;
        color: var(--muted);
        font-size: .88rem;
    }

    h1 {
        margin: 0;
        font-size: 1.55rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--ink);
        line-height: 1.25;
    }

    /* ============ PANEL ============ */
    .panel {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 20px 22px;
        box-shadow: var(--shadow-sm);
        transition: box-shadow .2s ease, border-color .2s ease;
    }

    .panel:hover {
        box-shadow: var(--shadow-md);
        border-color: #CBD5E1;
    }

    .panel-title {
        margin: 0 0 14px;
        font-size: .96rem;
        font-weight: 700;
        letter-spacing: -0.01em;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .panel-title::before {
        content: "";
        width: 4px;
        height: 16px;
        border-radius: 4px;
        background: linear-gradient(180deg, var(--accent), var(--accent-2));
    }

    /* ============ BUTTONS ============ */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 16px;
        border: 1px solid transparent;
        border-radius: var(--radius-sm);
        font: inherit;
        font-weight: 600;
        font-size: .85rem;
        cursor: pointer;
        text-decoration: none;
        transition: transform .14s ease, box-shadow .16s ease, background .16s ease, border-color .16s ease, color .16s ease;
        white-space: nowrap;
    }

    .btn:active {
        transform: translateY(1px) scale(.99);
    }

    .btn-primary {
        background: var(--accent);
        color: #fff;
        box-shadow: 0 4px 12px -4px rgba(79, 70, 229, .6);
    }

    .btn-primary:hover {
        background: var(--accent-hover);
        box-shadow: 0 8px 18px -6px rgba(79, 70, 229, .75);
    }

    .btn-ghost {
        background: #fff;
        border-color: var(--line);
        color: var(--ink-soft);
        box-shadow: var(--shadow-xs);
    }

    .btn-ghost:hover {
        border-color: var(--accent);
        color: var(--accent);
        background: var(--accent-soft);
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: .78rem;
    }

    .btn-danger {
        color: var(--danger-fg);
    }

    .btn-danger:hover {
        border-color: var(--danger-fg);
        color: var(--danger-fg);
        background: var(--danger-bg);
    }

    .btn[disabled] {
        opacity: .45;
        cursor: not-allowed;
        transform: none;
    }

    /* ============ ALERTS ============ */
    .alert {
        margin-bottom: 18px;
        padding: 13px 16px;
        border-radius: var(--radius-sm);
        font-size: .88rem;
        border: 1px solid transparent;
        animation: fadeUp .3s ease both;
    }

    .alert-error {
        background: var(--danger-bg);
        color: var(--danger-fg);
        border-color: #FECACA;
    }

    .alert-success {
        background: var(--ok-bg);
        color: var(--ok-fg);
        border-color: #BBF7D0;
    }

    .alert ul {
        margin: 0;
        padding-left: 18px;
    }

    /* ============ TABLE ============ */
    .table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: var(--radius-sm);
    }

    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .88rem;
    }

    th,
    td {
        padding: 12px 12px;
        text-align: left;
        border-bottom: 1px solid var(--line-soft);
        vertical-align: middle;
    }

    th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--muted);
        font-weight: 700;
        background: #F8FAFC;
        position: sticky;
        top: 0;
        white-space: nowrap;
    }

    th:first-child {
        border-top-left-radius: var(--radius-sm);
    }

    th:last-child {
        border-top-right-radius: var(--radius-sm);
    }

    tbody tr {
        transition: background .12s ease;
    }

    tbody tr:hover {
        background: #F8FAFF;
    }

    tr:last-child td {
        border-bottom: 0;
    }

    /* ============ TEXT / BADGE ============ */
    .muted {
        color: var(--muted);
        font-size: .82rem;
    }

    .badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .01em;
        white-space: nowrap;
    }

    .badge-ok {
        background: var(--ok-bg);
        color: var(--ok-fg);
    }

    .badge-off {
        background: var(--off-bg);
        color: var(--off-fg);
    }

    .badge-warn {
        background: var(--warn-bg);
        color: var(--warn-fg);
    }

    .badge-danger {
        background: var(--danger-bg);
        color: var(--danger-fg);
    }

    .badge-info {
        background: var(--info-bg);
        color: var(--info-fg);
    }

    /* ============ FORMS ============ */
    .filters {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
        padding: 16px;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        box-shadow: var(--shadow-xs);
    }

    label {
        display: block;
        margin-bottom: 6px;
        font-size: .74rem;
        font-weight: 700;
        letter-spacing: .03em;
        text-transform: uppercase;
        color: var(--muted);
    }

    input,
    select,
    textarea {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid var(--line);
        border-radius: var(--radius-sm);
        background: #fff;
        font: inherit;
        font-size: .88rem;
        color: var(--ink);
        transition: border-color .16s ease, box-shadow .16s ease;
    }

    input,
    select {
        height: 40px;
    }

    textarea {
        resize: vertical;
    }

    input:focus,
    select:focus,
    textarea:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: var(--ring);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 20px;
    }

    .form-grid .full {
        grid-column: 1 / -1;
    }

    .hint {
        margin-top: 5px;
        font-size: .76rem;
        color: var(--muted);
    }

    .actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 22px;
    }

    .inline {
        display: inline;
    }

    .pager {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 18px;
        font-size: .84rem;
        color: var(--muted);
    }

    dialog {
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 22px;
        max-width: min(540px, calc(100vw - 24px));
        width: 100%;
        box-shadow: var(--shadow-lg);
        background: #fff;
        color: var(--ink);
    }

    dialog::backdrop {
        background: rgba(15, 23, 42, .45);
        backdrop-filter: blur(2px);
    }

    /* ============ DASHBOARD ============ */
    .quick {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    /* ============ LIST ============ */
    .list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .list li {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid var(--line-soft);
        font-size: .88rem;
    }

    .list li:last-child {
        border-bottom: 0;
    }

    .list-time {
        flex: 0 0 66px;
        font-size: .76rem;
        font-weight: 700;
        color: var(--accent);
        background: var(--accent-soft);
        padding: 4px 8px;
        border-radius: 8px;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }

    .list-main {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .list-main a {
        color: var(--accent);
        font-weight: 600;
        text-decoration: none;
        transition: color .15s ease;
    }

    .list-main a:hover {
        color: var(--accent-hover);
        text-decoration: underline;
    }

    /* ============ FILTER SIZING ============ */
    .filters>div {
        flex: 1 1 150px;
        min-width: 140px;
    }

    .filters>.f-wide {
        flex: 2 1 240px;
    }

    .filters>.f-actions {
        flex: 0 0 auto;
        display: flex;
        gap: 8px;
        align-items: flex-end;
        padding-bottom: 1px;
    }

    /* ============ MISC ============ */
    .inv {
        font-weight: 600;
        color: var(--accent);
        text-decoration: none;
    }

    .row-actions {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    .dl {
        display: grid;
        grid-template-columns: 110px 1fr;
        gap: 9px 14px;
        margin: 0;
        font-size: .88rem;
    }

    .dl dt {
        color: var(--muted);
    }

    .dl dd {
        margin: 0;
        word-break: break-word;
    }

    .dl-money dd {
        text-align: right;
    }

    .dl .strong {
        font-weight: 700;
        color: var(--ink);
    }

    .text-danger {
        color: var(--danger-fg);
    }

    .tabs {
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--line);
    }

    .tab {
        padding: 10px 14px;
        border: 0;
        border-bottom: 2px solid transparent;
        background: transparent;
        color: var(--muted);
        font: inherit;
        font-size: .88rem;
        font-weight: 600;
        cursor: pointer;
        transition: color .15s ease, border-color .15s ease;
    }

    .tab:hover {
        color: var(--ink);
    }

    .tab.active {
        color: var(--accent);
        border-bottom-color: var(--accent);
    }

    .tab-n {
        display: inline-block;
        min-width: 20px;
        padding: 1px 6px;
        border-radius: 999px;
        background: var(--accent-soft);
        color: var(--accent);
        font-size: .72rem;
        text-align: center;
    }

    .sub-title {
        margin: 22px 0 9px;
        font-size: .9rem;
    }

    .action-row {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: flex-start;
        margin-bottom: 18px;
    }

    .form-box {
        border: 1px solid var(--line);
        border-radius: var(--radius-sm);
        padding: 12px;
        background: #fff;
        transition: border-color .18s ease, box-shadow .18s ease;
    }

    .form-box[open] {
        flex: 1 1 100%;
        box-shadow: var(--shadow-md);
        border-color: #CBD5E1;
    }

    .form-box summary {
        list-style: none;
        cursor: pointer;
        font-weight: 600;
        font-size: .88rem;
    }

    .form-box summary::-webkit-details-marker {
        display: none;
    }

    .form-box form {
        margin-top: 14px;
    }

    .handover-card {
        margin-bottom: 18px;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: var(--radius-sm);
        background: #FCFDFF;
    }

    .handover-head {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .timeline {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .timeline li {
        display: flex;
        gap: 16px;
        padding: 11px 0;
        border-bottom: 1px solid var(--line-soft);
        font-size: .88rem;
    }

    .tl-time {
        flex: 0 0 120px;
        color: var(--muted);
        font-size: .8rem;
        font-variant-numeric: tabular-nums;
    }

    .notes-box {
        padding: 14px;
        border-radius: var(--radius-sm);
        background: var(--paper);
        border: 1px solid var(--line-soft);
        font-size: .88rem;
        white-space: normal;
    }

    /* ===== DASHBOARD: STATS BAR ===== */
    .stats-bar {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .stat {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        box-shadow: var(--shadow-sm);
        transition: transform .16s ease, box-shadow .16s ease;
    }

    .stat:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .stat-label {
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .07em;
        text-transform: uppercase;
        color: var(--muted);
    }

    .stat-value {
        font-size: 1.95rem;
        font-weight: 800;
        line-height: 1.05;
        letter-spacing: -0.03em;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }

    .stat-value small {
        font-size: .82rem;
        font-weight: 600;
        color: var(--muted);
        margin-left: 2px;
    }

    .stat-sub {
        font-size: .76rem;
        color: var(--muted);
    }

    .stat.highlight {
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
        border-color: transparent;
    }

    .stat.highlight .stat-label {
        color: rgba(255, 255, 255, .82);
    }

    .stat.highlight .stat-value {
        color: #fff;
    }

    .stat.highlight .stat-sub {
        color: rgba(255, 255, 255, .88);
    }

    .util-track {
        margin-top: 6px;
        height: 5px;
        border-radius: 999px;
        background: var(--line);
        overflow: hidden;
    }

    .util-track span {
        display: block;
        height: 100%;
        background: linear-gradient(90deg, var(--accent), var(--accent-2));
        border-radius: 999px;
        transition: width .6s ease;
    }

    .stat.highlight .util-track {
        background: rgba(255, 255, 255, .24);
    }

    .stat.highlight .util-track span {
        background: #fff;
    }

    /* ===== DASHBOARD: FINANCE STRIP ===== */
    .finance-strip {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    .fin-cell {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        padding: 18px 20px;
        box-shadow: var(--shadow-sm);
    }

    .fin-cell .stat-label {
        margin-bottom: 8px;
    }

    .fin-cell .fin-amount {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }

    .fin-cell .fin-amount.is-danger {
        color: var(--danger-fg);
    }

    .fin-cell .fin-note {
        font-size: .76rem;
        color: var(--muted);
        margin-top: 4px;
    }

    /* ===== EMPTY STATE ===== */
    .empty-state {
        padding: 26px 12px;
        text-align: center;
    }

    .empty-state p {
        margin: 0;
        color: var(--muted);
        font-size: .84rem;
        font-style: italic;
    }

    /* ===== STAT PILL ===== */
    .stat-strip {
        margin-bottom: 14px;
    }

    .stat-pill {
        display: inline-flex;
        align-items: baseline;
        gap: 8px;
        padding: 6px 12px;
        border-radius: var(--radius-sm);
        font-size: .8rem;
        background: var(--warn-bg);
        color: var(--warn-fg);
        font-weight: 600;
    }

    .stat-pill .num {
        font-size: 1.1rem;
        font-weight: 800;
    }

    .badge-group {
        display: inline-flex;
        gap: 5px;
        flex-wrap: wrap;
    }

    /* ===== ROLE STRIP ===== */
    .role-strip {
        margin-top: 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        padding: 14px 20px;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        box-shadow: var(--shadow-sm);
    }

    .role-strip .role-label {
        font-size: .82rem;
        color: var(--muted);
    }

    .role-strip .role-label strong {
        font-size: .96rem;
        color: var(--ink);
        margin-left: 6px;
        font-weight: 700;
    }

    .role-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    /* ============ SCROLLBAR ============ */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 999px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #94A3B8;
    }

    /* ============ RESPONSIVE ============ */
    @media (max-width: 1120px) {
        .stats-bar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .grid-2 {
            grid-template-columns: 1fr;
        }

        .detail-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 960px) {
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: min(280px, 84vw);
            transform: translateX(-100%);
            transition: transform .24s cubic-bezier(.16, 1, .3, 1);
            box-shadow: var(--shadow-lg);
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-close {
            display: inline-flex;
        }

        .bo-menu-btn {
            display: inline-flex;
        }

        .topbar {
            padding: 0 16px;
        }

        .main {
            padding: 20px 16px 40px;
        }

        .page-head {
            align-items: flex-start;
        }

        h1 {
            font-size: 1.35rem;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .detail-grid {
            grid-template-columns: 1fr;
        }

        .table-wrap table {
            min-width: 620px;
        }
    }

    @media (max-width: 600px) {
        .stats-bar {
            grid-template-columns: 1fr;
        }

        .finance-strip {
            grid-template-columns: 1fr;
        }

        .stat-value {
            font-size: 1.7rem;
        }

        .topbar-pill-role {
            display: none;
        }

        .filters {
            padding: 14px;
        }

        .filters>div,
        .filters>.f-wide,
        .filters>.f-actions {
            flex: 1 1 100%;
            min-width: 0;
        }

        .filters>.f-actions .btn {
            flex: 1;
        }

        .panel {
            padding: 16px;
        }

        .dl {
            grid-template-columns: 1fr;
            gap: 4px 0;
        }

        .dl dt {
            font-size: .76rem;
            text-transform: uppercase;
            letter-spacing: .03em;
            margin-top: 6px;
        }

        .timeline li {
            flex-direction: column;
            gap: 4px;
        }

        .tl-time {
            flex: 0 0 auto;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            animation: none !important;
            transition: none !important;
        }
    }

    /* ============ RUPIAH INPUT ============ */
    .rp-wrap {
        display: flex;
        align-items: stretch;
        width: 100%;
    }

    .rp-prefix {
        display: inline-flex;
        align-items: center;
        padding: 0 11px;
        background: var(--off-bg);
        border: 1px solid var(--line);
        border-right: 0;
        border-radius: var(--radius-sm) 0 0 var(--radius-sm);
        color: var(--muted);
        font-size: .84rem;
        font-weight: 600;
        user-select: none;
    }

    .rp-wrap input.rp-display {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        flex: 1;
        min-width: 0;
        font-variant-numeric: tabular-nums;
    }
    </style>
</head>

<body>
    <div class="bo-backdrop" id="bo-backdrop" aria-hidden="true"></div>

    <aside class="sidebar" id="bo-sidebar" aria-label="Navigasi Backoffice">
        <div class="sidebar-head">
            <a href="<?= site_url('backoffice/dashboard') ?>" class="brand">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                </span>
                <span>
                    Backoffice
                    <span class="brand-sub">Rental Universal</span>
                </span>
            </a>
            <button type="button" class="sidebar-close" id="bo-close-btn" aria-label="Tutup menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <a href="<?= site_url('backoffice/dashboard') ?>"
            class="nav-link <?= $nav === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 13h8V3H3zM13 21h8V11h-8zM13 3h8v6h-8zM3 21h8v-6H3z" />
            </svg>
            <span>Dashboard</span>
        </a>

        <?php if (admin_can('booking.view')): ?>
        <div class="nav-label">Siklus Booking</div>
        <a href="<?= site_url('backoffice/bookings') ?>" class="nav-link <?= $nav === 'booking' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                <polyline points="14 2 14 8 20 8" />
                <line x1="16" y1="13" x2="8" y2="13" />
                <line x1="16" y1="17" x2="8" y2="17" />
            </svg>
            <span>Booking</span>
        </a>
        <a href="<?= site_url('backoffice/calendar') ?>" class="nav-link <?= $nav === 'calendar' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <span>Kalender</span>
        </a>
        <?php endif; ?>

        <?php if ($canPayments || $canDeposits || $canCharges): ?>
        <div class="nav-label">Keuangan</div>
        <?php if ($canPayments): ?>
        <a href="<?= site_url('backoffice/payments') ?>"
            class="nav-link <?= $nav === 'finance-payments' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="1" y="4" width="22" height="16" rx="2" />
                <line x1="1" y1="10" x2="23" y2="10" />
            </svg>
            <span>Pembayaran</span>
        </a>
        <?php endif; ?>
        <?php if ($canDeposits): ?>
        <a href="<?= site_url('backoffice/deposits') ?>"
            class="nav-link <?= $nav === 'finance-deposits' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
            </svg>
            <span>Deposit</span>
        </a>
        <?php endif; ?>
        <?php if ($canCharges): ?>
        <a href="<?= site_url('backoffice/charges') ?>"
            class="nav-link <?= $nav === 'finance-charges' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="16" />
                <line x1="8" y1="12" x2="16" y2="12" />
            </svg>
            <span>Biaya tambahan</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (admin_can('operations.view') || admin_can('operations.manage') || admin_can('booking.manage') || admin_can('resource.view') || admin_can('resource.manage')
               || admin_can('product.view') || admin_can('product.manage')): ?>
        <div class="nav-label">Operasional</div>
        <?php if (admin_can('operations.view') || admin_can('operations.manage') || admin_can('booking.manage')): ?>
        <a href="<?= site_url('backoffice/assignments') ?>"
            class="nav-link <?= $nav === 'ops-assignments' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 11 12 14 22 4" />
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
            </svg>
            <span>Assignment</span>
        </a>
        <a href="<?= site_url('backoffice/handovers') ?>"
            class="nav-link <?= $nav === 'ops-handovers' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="17 1 21 5 17 9" />
                <path d="M3 11V9a4 4 0 0 1 4-4h14" />
                <polyline points="7 23 3 19 7 15" />
                <path d="M21 13v2a4 4 0 0 1-4 4H3" />
            </svg>
            <span>Serah terima</span>
        </a>
        <a href="<?= site_url('backoffice/damages') ?>"
            class="nav-link <?= $nav === 'ops-damages' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <span>Kerusakan / kehilangan</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('resource.view') || admin_can('resource.manage') || admin_can('product.view') || admin_can('product.manage')): ?>
        <a href="<?= site_url('backoffice/maintenance') ?>"
            class="nav-link <?= $nav === 'ops-maintenance' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
            </svg>
            <span>Maintenance</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php
        $canCustomerList = admin_can('customer.view') || admin_can('customer.manage') || admin_can('customer.verify') || admin_can('booking.view');
        $canCustomerVerify = admin_can('customer.verify');
        $canCustomerResolve = (admin_can('customer.resolve') || admin_can('customer.manage')) && empty(session()->get('admin_branch_id'));
        ?>
        <?php if ($canCustomerList || $canCustomerVerify || $canCustomerResolve): ?>
        <div class="nav-label">Pelanggan</div>
        <?php if ($canCustomerList): ?>
        <a href="<?= site_url('backoffice/customers') ?>"
            class="nav-link <?= $nav === 'customer' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            <span>Customer</span>
        </a>
        <?php endif; ?>
        <?php if ($canCustomerVerify): ?>
        <a href="<?= site_url('backoffice/verifikasi-identitas') ?>"
            class="nav-link <?= $nav === 'verifikasi' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="5" width="20" height="14" rx="2" />
                <circle cx="8" cy="12" r="2" />
                <line x1="13" y1="10" x2="18" y2="10" />
                <line x1="13" y1="14" x2="17" y2="14" />
            </svg>
            <span>Verifikasi Identitas</span>
        </a>
        <?php endif; ?>
        <?php if ($canCustomerResolve): ?>
        <a href="<?= site_url('backoffice/customers/account-resolution') ?>"
            class="nav-link <?= $nav === 'customer-resolution' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <span>Account Resolution</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php
        $canProd = admin_can('product.view') || admin_can('product.manage');
        $canCat = admin_can('category.manage') || admin_can('product.manage');
        $canJenis = admin_can('jenis.manage');
        $canRes = admin_can('resource.view') || admin_can('resource.manage') || admin_can('product.view') || admin_can('product.manage');
        $canPrice = admin_can('pricing.manage') || admin_can('product.view') || admin_can('product.manage');
        $canAvail = admin_can('availability.manage') || admin_can('product.view') || admin_can('product.manage');
        $canBlackout = admin_can('blackout.manage') || admin_can('booking.view') || admin_can('booking.manage');
        ?>
        <?php if ($canProd || $canCat || $canJenis || $canRes || $canPrice || $canAvail || $canBlackout): ?>
        <div class="nav-label">Katalog &amp; Harga</div>
        <?php if ($canProd): ?>
        <a href="<?= site_url('backoffice/produk') ?>" class="nav-link <?= $nav === 'produk' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
            </svg>
            <span>Produk</span>
        </a>
        <?php endif; ?>
        <?php if ($canCat): ?>
        <a href="<?= site_url('backoffice/kategori') ?>" class="nav-link <?= $nav === 'kategori' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
            </svg>
            <span>Kategori</span>
        </a>
        <?php endif; ?>
        <?php if ($canJenis): ?>
        <a href="<?= site_url('backoffice/jenis') ?>" class="nav-link <?= $nav === 'jenis' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                <line x1="7" y1="7" x2="7.01" y2="7" />
            </svg>
            <span>Jenis</span>
        </a>
        <?php endif; ?>
        <?php if ($canRes): ?>
        <a href="<?= site_url('backoffice/resources') ?>"
            class="nav-link <?= $nav === 'resource' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="7" width="20" height="14" rx="2" />
                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
            </svg>
            <span>Resource</span>
        </a>
        <?php endif; ?>
        <?php if ($canProd): ?>
        <a href="<?= site_url('backoffice/packages') ?>" class="nav-link <?= $nav === 'paket' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <line x1="16.5" y1="9.4" x2="7.5" y2="4.21" />
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
                <line x1="12" y1="22.08" x2="12" y2="12" />
            </svg>
            <span>Paket</span>
        </a>
        <?php endif; ?>
        <?php if ($canPrice): ?>
        <a href="<?= site_url('backoffice/pricing-rules') ?>" class="nav-link <?= $nav === 'harga' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23" />
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
            </svg>
            <span>Aturan Harga</span>
        </a>
        <?php endif; ?>
        <?php if ($canAvail): ?>
        <a href="<?= site_url('backoffice/availability-rules') ?>"
            class="nav-link <?= $nav === 'ketersediaan' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
            </svg>
            <span>Ketersediaan</span>
        </a>
        <?php endif; ?>
        <?php if ($canBlackout): ?>
        <a href="<?= site_url('backoffice/blackouts') ?>"
            class="nav-link <?= $nav === 'blackout' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
            </svg>
            <span>Blackout</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (admin_can('document.view') || admin_can('document.manage') || admin_can('notification.view')): ?>
        <div class="nav-label">Dokumen &amp; Notifikasi</div>
        <?php if (admin_can('document.view') || admin_can('document.manage')): ?>
        <a href="<?= site_url('backoffice/documents') ?>" class="nav-link <?= $nav === 'dokumen' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                <polyline points="13 2 13 9 20 9" />
            </svg>
            <span>Dokumen</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('notification.view')): ?>
        <a href="<?= site_url('backoffice/notifications') ?>"
            class="nav-link <?= $nav === 'notifikasi' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg>
            <span>Notifikasi</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (admin_can('report.view') || admin_can('report.finance')): ?>
        <div class="nav-label">Laporan</div>
        <a href="<?= site_url('backoffice/reports') ?>"
            class="nav-link <?= $nav === 'laporan-dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="20" x2="18" y2="10" />
                <line x1="12" y1="20" x2="12" y2="4" />
                <line x1="6" y1="20" x2="6" y2="14" />
            </svg>
            <span>Ringkasan</span>
        </a>
        <?php if (admin_can('report.view')): ?>
        <a href="<?= site_url('backoffice/reports/bookings') ?>"
            class="nav-link <?= $nav === 'laporan-bookings' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                <polyline points="14 2 14 8 20 8" />
            </svg>
            <span>Laporan Booking</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('report.finance')): ?>
        <a href="<?= site_url('backoffice/reports/finance') ?>"
            class="nav-link <?= $nav === 'laporan-finance' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18" />
                <polyline points="17 6 23 6 23 12" />
            </svg>
            <span>Laporan Keuangan</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('report.view')): ?>
        <a href="<?= site_url('backoffice/reports/utilization') ?>"
            class="nav-link <?= $nav === 'laporan-utilization' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21.21 15.89A10 10 0 1 1 8 2.83" />
                <path d="M22 12A10 10 0 0 0 12 2v10z" />
            </svg>
            <span>Utilisasi Resource</span>
        </a>
        <a href="<?= site_url('backoffice/reports/customers') ?>"
            class="nav-link <?= $nav === 'laporan-customers' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="8.5" cy="7" r="4" />
                <polyline points="17 11 19 13 23 9" />
            </svg>
            <span>Laporan Customer</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (admin_can('branch.manage') || admin_can('user.manage') || admin_can('role.manage') || admin_can('permission.manage')
               || admin_can('setting.business') || admin_can('setting.system') || admin_can('audit.view')): ?>
        <div class="nav-label">Pengaturan</div>
        <?php endif; ?>
        <?php if (admin_can('branch.manage')): ?>
        <a href="<?= site_url('backoffice/branches') ?>" class="nav-link <?= $nav === 'cabang' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                <circle cx="12" cy="10" r="3" />
            </svg>
            <span>Cabang</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('user.manage')): ?>
        <a href="<?= site_url('backoffice/users') ?>" class="nav-link <?= $nav === 'user' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
            </svg>
            <span>User</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('role.manage')): ?>
        <a href="<?= site_url('backoffice/roles') ?>" class="nav-link <?= $nav === 'role' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                <path d="M9 12l2 2 4-4" />
            </svg>
            <span>Role</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('permission.manage')): ?>
        <a href="<?= site_url('backoffice/permissions') ?>"
            class="nav-link <?= $nav === 'permission' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
            </svg>
            <span>Permission</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('setting.business')): ?>
        <a href="<?= site_url('backoffice/settings/business') ?>"
            class="nav-link <?= $nav === 'profil-usaha' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            <span>Profil Usaha</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('setting.system')): ?>
        <a href="<?= site_url('backoffice/settings/system') ?>"
            class="nav-link <?= $nav === 'pengaturan' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3" />
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
            </svg>
            <span>Pengaturan Sistem</span>
        </a>
        <?php endif; ?>
        <?php if (admin_can('audit.view')): ?>
        <a href="<?= site_url('backoffice/activity-logs') ?>"
            class="nav-link <?= $nav === 'audit' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
            </svg>
            <span>Activity Log</span>
        </a>
        <?php endif; ?>

        <div class="spacer"></div>

        <div class="sidebar-footer">
            <a class="who" href="<?= site_url('backoffice/account') ?>"
                style="<?= $nav === 'akun' ? 'border-color:rgba(79,70,229,.7);background:rgba(79,70,229,.18);' : '' ?>">
                <span class="who-avatar"><?= esc($adminInitial) ?></span>
                <span class="who-meta">
                    <span class="who-name" style="display:block;"><?= esc($adminName) ?></span>
                    <span class="who-role" style="display:block;"><?= esc($adminRole) ?> · Profil Saya</span>
                </span>
            </a>
            <form action="<?= site_url('backoffice/logout') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="sidebar-logout-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="app-shell">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="bo-menu-btn" id="bo-open-btn" aria-label="Buka menu navigasi"
                    aria-controls="bo-sidebar" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                </button>
                <div class="topbar-crumb">
                    <span>Backoffice</span>
                    <span>/</span>
                    <strong><?= esc($title ?? 'Dashboard') ?></strong>
                </div>
            </div>

            <div class="topbar-right">
                <a href="<?= site_url('backoffice/account') ?>" class="topbar-pill" title="Profil Saya">
                    <span class="topbar-pill-avatar"><?= esc($adminInitial) ?></span>
                    <span><?= esc($adminName) ?></span>
                    <span class="topbar-pill-role"><?= esc($adminRole) ?></span>
                </a>
            </div>
        </header>

        <main class="main">
            <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('errors')): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
                    <li><?= esc($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>

    <script>
    (function() {
        var sidebar = document.getElementById('bo-sidebar');
        var backdrop = document.getElementById('bo-backdrop');
        var openBtn = document.getElementById('bo-open-btn');
        var closeBtn = document.getElementById('bo-close-btn');

        function setDrawer(open) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('open', open);
            backdrop.classList.toggle('open', open);
            document.body.classList.toggle('drawer-open', open);
            if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (openBtn) openBtn.addEventListener('click', function() { setDrawer(true); });
        if (closeBtn) closeBtn.addEventListener('click', function() { setDrawer(false); });
        if (backdrop) backdrop.addEventListener('click', function() { setDrawer(false); });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') setDrawer(false);
        });
        if (sidebar) {
            sidebar.querySelectorAll('a.nav-link, a.who').forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 960) setDrawer(false);
                });
            });
        }
    })();

    (function() {
        function formatDots(digits) {
            if (!digits) return '';
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function sanitizeDigits(val) {
            return String(val || '').replace(/[^0-9]/g, '');
        }

        window.initRupiahInput = function(el) {
            if (!el || el.dataset.rpReady === '1') return el;
            el.dataset.rpReady = '1';

            var name = el.getAttribute('name') || '';
            var minAttr = el.getAttribute('min');
            var maxAttr = el.getAttribute('max');
            var minVal = minAttr !== null && minAttr !== '' ? parseInt(minAttr, 10) : null;
            var maxVal = maxAttr !== null && maxAttr !== '' ? parseInt(maxAttr, 10) : null;

            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            if (name) {
                hidden.name = name;
                el.removeAttribute('name');
            }

            var rawInit = sanitizeDigits(el.value);
            hidden.value = rawInit;

            el.type = 'text';
            el.inputMode = 'numeric';
            el.autocomplete = 'off';
            el.removeAttribute('min');
            el.removeAttribute('max');
            el.removeAttribute('step');
            el.classList.add('rp-display');
            if (!el.placeholder) el.placeholder = '0';
            el.value = formatDots(rawInit);

            var wrap = document.createElement('div');
            wrap.className = 'rp-wrap';
            var prefix = document.createElement('span');
            prefix.className = 'rp-prefix';
            prefix.textContent = 'Rp';

            el.parentNode.insertBefore(wrap, el);
            wrap.appendChild(prefix);
            wrap.appendChild(el);
            wrap.appendChild(hidden);

            function syncValidity(raw) {
                if (el.required && raw === '') {
                    el.setCustomValidity('Nominal wajib diisi.');
                    return;
                }
                if (raw !== '') {
                    var num = parseInt(raw, 10);
                    if (minVal !== null && num < minVal) {
                        el.setCustomValidity('Minimal Rp ' + formatDots(String(minVal)));
                        return;
                    }
                    if (maxVal !== null && num > maxVal) {
                        el.setCustomValidity('Maksimal Rp ' + formatDots(String(maxVal)));
                        return;
                    }
                }
                el.setCustomValidity('');
            }

            el.addEventListener('input', function() {
                var raw = sanitizeDigits(el.value);
                hidden.value = raw;
                el.value = formatDots(raw);
                syncValidity(raw);
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
            });

            // Sinkronkan bila JS lain mengubah hidden.value
            hidden.setDisplayValue = function(v) {
                var raw = sanitizeDigits(v);
                hidden.value = raw;
                el.value = formatDots(raw);
                syncValidity(raw);
            };

            syncValidity(rawInit);
            return hidden;
        };

        window.initRupiahInputs = function(root) {
            (root || document).querySelectorAll('input[data-rupiah]').forEach(window.initRupiahInput);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                window.initRupiahInputs(document);
            });
        } else {
            window.initRupiahInputs(document);
        }
    })();
    </script>
</body>

</html>
