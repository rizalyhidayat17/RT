<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SI-RT - Sistem Informasi Rumah Tangga UNEJ</title>

    <!-- PWA (Progressive Web App) Manifest & Meta -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1E3A8A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SI-RT UNEJ">
    <link rel="apple-touch-icon" href="assets/img/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/img/icon-192.png">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Bootstrap 5.3.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome 6 Free -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Modern Google Fonts: Plus Jakarta Sans & Inter (Standard Modern Laravel / Filament 3) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- jQuery Core (Local with CDN fallback) -->
    <script src="assets/js/jquery.min.js"></script>
    <script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.7.1.min.js"><\/script>')</script>

    <!-- Feather & Lucide Icons -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- SweetAlert2 (Modern Animated Alerts & Toasts) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* ==========================================================
           MODERN LARAVEL 11 & FILAMENT 3 DESIGN SYSTEM TOKENS
           ========================================================== */
        :root {
            --lv-font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --lv-font-mono: 'JetBrains Mono', monospace;
            --lv-red: #FF2D20;
            --lv-red-dark: #E02619;
            --lv-sidebar-bg: #090D16;
            --lv-sidebar-border: #1E293B;
            --lv-body-bg: #F8FAFC;
        }

        body {
            font-family: var(--lv-font-sans);
            background: var(--lv-body-bg);
            margin: 0;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            animation: lvFadeIn 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes lvFadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ----------------------------------------------------------
           SIDEBAR STYLING (MODERN LARAVEL / FILAMENT 3 DARK SLATE)
           ---------------------------------------------------------- */
        .sidebar {
            width: 270px;
            min-height: 100vh;
            background: var(--lv-sidebar-bg) !important;
            border-right: 1px solid var(--lv-sidebar-border) !important;
            flex-shrink: 0;
            padding: 20px 14px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #1E293B transparent;
            z-index: 40;
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background-color: #1E293B;
            border-radius: 9999px;
        }

        /* Brand / Header Sidebar */
        .sidebar-brand-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 10px 20px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            margin-bottom: 16px;
            text-decoration: none;
        }

        .sidebar-brand-logo-box {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            transition: all 0.3s ease;
        }

        .sidebar-brand-wrapper:hover .sidebar-brand-logo-box {
            transform: scale(1.05) rotate(2deg);
            border-color: rgba(255, 45, 32, 0.4);
            box-shadow: 0 0 16px rgba(255, 45, 32, 0.25);
        }

        .sidebar-brand-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #F8FAFC;
            letter-spacing: -0.02em;
            line-height: 1.1;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .sidebar-brand-badge {
            font-size: 0.62rem;
            font-family: var(--lv-font-mono);
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 9999px;
            background: rgba(255, 45, 32, 0.15);
            color: #FF6B6B;
            border: 1px solid rgba(255, 45, 32, 0.3);
            letter-spacing: 0;
        }

        .sidebar-brand-sub {
            font-size: 0.72rem;
            font-weight: 500;
            color: #64748B;
            margin-top: 2px;
        }

        /* Label Kategori Menu */
        .sidebar-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #475569;
            margin: 16px 0 6px 10px;
        }

        /* Navigasi Link Sidebar */
        .sidebar-nav-link {
            color: #94A3B8 !important;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 0.835rem;
            font-weight: 500;
            margin-bottom: 2px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .sidebar-icon-box {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 11px;
            flex-shrink: 0;
            color: #94A3B8;
            font-size: 0.95rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-nav-link:hover {
            background: rgba(255, 255, 255, 0.05) !important;
            color: #F8FAFC !important;
            transform: translateX(3px);
        }

        .sidebar-nav-link:hover .sidebar-icon-box {
            background: rgba(255, 255, 255, 0.1);
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.15);
        }

        /* Active State Menu ala Laravel 11 */
        .sidebar-nav-link.active {
            background: linear-gradient(90deg, rgba(255, 45, 32, 0.18) 0%, rgba(255, 45, 32, 0.04) 100%) !important;
            color: #FF5A4E !important;
            font-weight: 600;
            border: 1px solid rgba(255, 45, 32, 0.25);
            box-shadow: 0 2px 8px rgba(255, 45, 32, 0.08);
        }

        .sidebar-nav-link.active .sidebar-icon-box {
            background: #FF2D20;
            color: #FFFFFF !important;
            border-color: #FF2D20;
            box-shadow: 0 4px 12px rgba(255, 45, 32, 0.4);
        }

        .sidebar-nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 15%;
            height: 70%;
            width: 3.5px;
            background: #FF2D20;
            border-radius: 0 4px 4px 0;
            box-shadow: 0 0 8px rgba(255, 45, 32, 0.8);
        }

        /* Pill Badge New / Count */
        .sidebar-badge {
            background-color: #FF2D20;
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 9999px;
            margin-left: auto;
            box-shadow: 0 0 10px rgba(255, 45, 32, 0.4);
        }

        /* ----------------------------------------------------------
           TOP NAVBAR
           ---------------------------------------------------------- */
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .top-navbar {
            height: 64px;
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            padding: 0 28px;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 30;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.03);
        }

        .top-search-pill {
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            border-radius: 9999px;
            padding: 6px 14px;
            display: flex;
            align-items: center;
            width: 280px;
            gap: 8px;
            color: #64748B;
            font-size: 0.835rem;
            transition: all 0.2s;
        }

        .top-search-pill:focus-within {
            background: #FFFFFF;
            border-color: #FF2D20;
            box-shadow: 0 0 0 3px rgba(255, 45, 32, 0.15);
            color: #0F172A;
        }

        .top-search-pill input {
            background: transparent;
            border: none;
            outline: none;
            width: 100%;
            font-size: 0.835rem;
            color: inherit;
        }

        /* ----------------------------------------------------------
           MODERN LARAVEL ACTION BUTTONS (.btn-action-pill)
           Sistem Tombol Aksi Tabel Terstandar & Modern
           ---------------------------------------------------------- */
        .btn-action-group {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            vertical-align: middle;
        }

        .btn-action-pill {
            width: 32px;
            height: 32px;
            min-width: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid transparent;
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            background: #F1F5F9;
            color: #475569;
            padding: 0;
        }

        .btn-action-pill:hover {
            transform: translateY(-2px);
            text-decoration: none;
        }

        .btn-action-pill:active {
            transform: translateY(0);
        }

        .btn-action-pill i, .btn-action-pill svg {
            font-size: 0.875rem;
            width: 15px;
            height: 15px;
            line-height: 1;
        }

        /* Action Pill Color Variants */
        /* 1. View / Detail / Preview (Sky Blue) */
        .btn-action-view {
            background: #EFF6FF;
            color: #2563EB;
            border-color: #DBEAFE;
        }
        .btn-action-view:hover {
            background: #2563EB;
            color: #FFFFFF;
            border-color: #2563EB;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
        }

        /* 2. Edit (Amber / Gold) */
        .btn-action-edit {
            background: #FEF3C7;
            color: #D97706;
            border-color: #FDE68A;
        }
        .btn-action-edit:hover {
            background: #D97706;
            color: #FFFFFF;
            border-color: #D97706;
            box-shadow: 0 4px 10px rgba(217, 119, 6, 0.35);
        }

        /* 3. Delete / Hapus (Rose / Red) */
        .btn-action-delete {
            background: #FEE2E2;
            color: #DC2626;
            border-color: #FECACA;
        }
        .btn-action-delete:hover {
            background: #DC2626;
            color: #FFFFFF;
            border-color: #DC2626;
            box-shadow: 0 4px 10px rgba(220, 38, 38, 0.35);
        }

        /* 4. Download / Unduh (Teal / Cyan) */
        .btn-action-download {
            background: #CCFBF1;
            color: #0D9488;
            border-color: #99F6E4;
        }
        .btn-action-download:hover {
            background: #0D9488;
            color: #FFFFFF;
            border-color: #0D9488;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.35);
        }

        /* 5. PDF / Cetak (Purple / Violet) */
        .btn-action-pdf {
            background: #F3E8FF;
            color: #7E22CE;
            border-color: #E9D5FF;
        }
        .btn-action-pdf:hover {
            background: #7E22CE;
            color: #FFFFFF;
            border-color: #7E22CE;
            box-shadow: 0 4px 10px rgba(126, 34, 206, 0.35);
        }

        /* 6. Excel / Ekspor (Emerald / Green) */
        .btn-action-excel {
            background: #DCFCE7;
            color: #16A34A;
            border-color: #BBF7D0;
        }
        .btn-action-excel:hover {
            background: #16A34A;
            color: #FFFFFF;
            border-color: #16A34A;
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.35);
        }

        /* 7. Stock / Gudang (Indigo) */
        .btn-action-stock {
            background: #EEF2FF;
            color: #4F46E5;
            border-color: #E0E7FF;
        }
        .btn-action-stock:hover {
            background: #4F46E5;
            color: #FFFFFF;
            border-color: #4F46E5;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.35);
        }

        /* 8. Approve / Setujui (Emerald) */
        .btn-action-approve {
            background: #DCFCE7;
            color: #15803D;
            border-color: #BBF7D0;
        }
        .btn-action-approve:hover {
            background: #15803D;
            color: #FFFFFF;
            border-color: #15803D;
            box-shadow: 0 4px 10px rgba(21, 128, 61, 0.35);
        }

        /* 9. Reject / Tolak (Rose) */
        .btn-action-reject {
            background: #FFE4E6;
            color: #E11D48;
            border-color: #FECDD3;
        }
        .btn-action-reject:hover {
            background: #E11D48;
            color: #FFFFFF;
            border-color: #E11D48;
            box-shadow: 0 4px 10px rgba(225, 29, 72, 0.35);
        }

        /* 10. More / Titik Tiga (Slate) */
        .btn-action-more {
            background: #F1F5F9;
            color: #475569;
            border-color: #E2E8F0;
        }
        .btn-action-more:hover {
            background: #334155;
            color: #FFFFFF;
            border-color: #334155;
            box-shadow: 0 4px 10px rgba(51, 65, 85, 0.35);
        }

        /* ----------------------------------------------------------
           MODERN CARDS, TABLES, & DROPDOWNS
           ---------------------------------------------------------- */
        .lv-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04), 0 1px 2px -1px rgba(0, 0, 0, 0.02);
            overflow: hidden;
            transition: box-shadow 0.2s ease;
        }
        .lv-card:hover {
            box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.06), 0 2px 4px -2px rgba(0, 0, 0, 0.03);
        }

        .lv-thead th {
            background-color: #F8FAFC !important;
            color: #475569 !important;
            font-size: 0.72rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.06em !important;
            border-bottom: 1px solid #E2E8F0 !important;
            padding: 13px 16px !important;
            white-space: nowrap;
        }

        .lv-tbody td {
            padding: 12px 16px !important;
            color: #334155;
            font-size: 0.84rem;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
            transition: background-color 0.15s;
        }

        .lv-tbody tr:hover td {
            background-color: #F8FAFC !important;
        }

        /* Modern Dropdown */
        .lv-dropdown {
            border-radius: 12px !important;
            border: 1px solid #E2E8F0 !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04) !important;
            padding: 6px !important;
            min-width: 210px;
        }

        .lv-dropdown-item {
            border-radius: 8px !important;
            padding: 7px 12px !important;
            font-size: 0.825rem !important;
            font-weight: 500 !important;
            display: flex !important;
            align-items: center !important;
            gap: 9px !important;
            transition: all 0.15s ease !important;
        }
        .lv-dropdown-item:hover {
            background-color: #F1F5F9 !important;
            transform: translateX(2px);
        }

        /* Badges */
        .lv-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-weight: 600;
            font-size: 0.72rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* Modern Button Dark / Red */
        .lv-btn-dark {
            background-color: #0F172A;
            color: #FFFFFF;
            border-radius: 10px;
            padding: 8px 16px;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.2s;
            border: 1px solid #0F172A;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .lv-btn-dark:hover {
            background-color: #1E293B;
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
        }

        .lv-btn-primary {
            background-color: #FF2D20;
            color: #FFFFFF;
            border-radius: 10px;
            padding: 8px 16px;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.2s;
            border: 1px solid #FF2D20;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .lv-btn-primary:hover {
            background-color: #E02619;
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(255, 45, 32, 0.35);
        }

        .lv-btn-outline {
            background-color: #FFFFFF;
            color: #334155;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 8px 16px;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .lv-btn-outline:hover {
            background-color: #F8FAFC;
            color: #0F172A;
            border-color: #94A3B8;
        }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- Sidebar Container Start -->
    <aside class="sidebar">
