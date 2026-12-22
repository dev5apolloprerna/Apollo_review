@extends('layouts.base', ['noindex' => true])

{{-- Shared shell for the customer, reseller and admin panels. --}}
@php
    $nav = \App\View\Navigation::for($portal);
    $admin = $portal === 'admin' ? auth('admin')->user() : null;
    $user = match ($portal) { 'admin' => auth('admin')->user(), 'reseller' => auth('reseller')->user(), default => auth('web')->user() };
    $logout = match ($portal) { 'admin' => route('admin.logout'), 'reseller' => route('reseller.logout'), default => route('logout') };
    $brand = match ($portal) { 'admin' => 'Super Admin', 'reseller' => 'Partner Portal', default => current_business()?->name };
    $accent = match ($portal) { 'admin' => 'bg-slate-900', 'reseller' => 'bg-emerald-900', default => 'bg-brand-900' };
@endphp

@push('head')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

    /* ==========================================
       MY REVIEWS - SHARED PANEL THEME
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) {
        --plum: #682D43;
        --plum-deep: #4A1D2F;
        --plum-soft: #7E3A55;
        --champ: #F3E8DC;
        --rose: #C58C91;

        --mr-white: #FFFDFC;
        --mr-border: #E2D0CA;
        --mr-muted: #80666F;
        --mr-surface: #FAF5F0;

        min-height: 100vh;
        font-family: 'Hanken Grotesk', sans-serif;
        background: var(--champ);
        color: var(--plum-deep);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *::before,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *::after {
        box-sizing: border-box;
    }

    /* ==========================================
       SIDEBAR
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar {
        width: 256px;
        padding: 20px 14px;

        background:
            radial-gradient(
                ellipse at 0% 0%,
                rgba(197, 140, 145, .20),
                transparent 45%
            ),
            linear-gradient(
                165deg,
                #682D43 0%,
                #4A1D2F 60%,
                #381522 100%
            ) !important;

        border-right: 1px solid rgba(243, 232, 220, .10);

        scrollbar-width: thin;
        scrollbar-color: #9E6479 transparent;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar::-webkit-scrollbar {
        width: 5px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar::-webkit-scrollbar-track {
        background: transparent;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar::-webkit-scrollbar-thumb {
        background: #9E6479;
        border-radius: 10px;
    }

    /* ==========================================
       SIDEBAR BRANDING
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar-brand {
        padding: 0 5px 20px;
        margin-bottom: 20px;

        border-bottom: 1px solid rgba(243, 232, 220, .15);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar-logo {
        display: flex;
        justify-content: center;
        align-items: center;

        width: 100%;
        padding: 10px 15px;

        background: var(--champ);
        border-radius: 12px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar-logo img {
        display: block;
        width: 175px;
        max-width: 100%;
        height: auto;
        object-fit: contain;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-business-name {
        display: flex;
        align-items: center;
        gap: 8px;

        padding: 10px 12px;
        margin-top: 14px;

        background: rgba(243, 232, 220, .07);
        border: 1px solid rgba(243, 232, 220, .12);
        border-radius: 8px;

        color: var(--champ);
        font-size: 12px;
        font-weight: 600;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-business-name svg {
        width: 16px;
        height: 16px;
        color: var(--rose);
        flex-shrink: 0;
    }

    /* ==========================================
       SIDEBAR NAVIGATION
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-sidebar nav {
        font-size: 13px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-group {
        margin-bottom: 8px;
        padding-left: 10px;

        color: var(--rose) !important;

        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-link {
        position: relative;

        display: flex;
        align-items: center;
        gap: 10px;

        min-height: 36px;
        margin-bottom: 3px;
        padding: 8px 11px;

        border: 1px solid transparent;
        border-radius: 8px;

        color: rgba(243, 232, 220, .85) !important;

        font-size: 13px;
        font-weight: 500;
        line-height: 1.4;
        text-decoration: none;

        transition:
            background .2s ease,
            color .2s ease,
            border-color .2s ease;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-link:hover {
        background: rgba(243, 232, 220, .08) !important;
        color: #FFFFFF !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-link[aria-current="page"] {
        background: rgba(197, 140, 145, .23) !important;
        border-color: rgba(197, 140, 145, .24);

        color: #FFFFFF !important;
        font-weight: 700;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-link[aria-current="page"]::before {
        content: "";

        position: absolute;
        top: 8px;
        bottom: 8px;
        left: 0;

        width: 3px;

        background: var(--rose);
        border-radius: 0 4px 4px 0;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-nav-icon {
        flex-shrink: 0;
        width: 20px;
        text-align: center;
        font-size: 15px;
    }

    /* ==========================================
       LOGOUT BUTTON
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-logout-form {
        padding: 15px 5px 0;
        margin-top: 24px;
        border-top: 1px solid rgba(243, 232, 220, .14);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-logout-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;

        width: 100%;
        padding: 11px 14px;

        background: rgba(243, 232, 220, .07);
        border: 1px solid rgba(243, 232, 220, .15);
        border-radius: 9px;

        color: var(--champ) !important;
        font-size: 13px;
        font-weight: 600;

        transition: background .2s;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-logout-button:hover {
        background: rgba(197, 140, 145, .20);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-logout-button svg {
        width: 17px;
        height: 17px;
    }

    /* ==========================================
       TOP HEADER
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-panel-header {
        min-height: 70px;
        height: auto;
        padding: 12px 26px;

        background: rgba(255, 253, 252, .94) !important;
        border-bottom: 1px solid var(--mr-border);

        backdrop-filter: blur(15px);

        box-shadow: 0 3px 15px rgba(104, 45, 67, .035);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-header-title {
        color: var(--plum-deep);
        font-size: 17px;
        font-weight: 700;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-header-subtitle {
        margin-top: 2px;

        color: var(--mr-muted);
        font-size: 11px;
        font-weight: 400;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-menu-toggle {
        width: 36px;
        height: 36px;

        align-items: center;
        justify-content: center;

        border: 1px solid var(--mr-border);
        border-radius: 8px;

        color: var(--plum);
        background: var(--champ);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-link {
        display: flex;
        align-items: center;
        gap: 12px;

        text-decoration: none;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-avatar {
        display: grid;
        place-items: center;

        width: 40px;
        height: 40px;

        flex-shrink: 0;

        background: linear-gradient(
            145deg,
            var(--plum-soft),
            var(--plum-deep)
        );

        color: var(--champ);
        border-radius: 12px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-avatar svg {
        width: 20px;
        height: 20px;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-name {
        color: var(--plum-deep);
        font-size: 13px;
        font-weight: 700;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-email {
        color: var(--mr-muted);
        font-size: 11px;
    }

    /* ==========================================
       MAIN CONTENT
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-panel-main {
        max-width: 1600px;
        padding: 25px;
    }

    /* ==========================================
       SHARED CARDS
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .card {
        position: relative;

        background: var(--mr-white) !important;
        border: 1px solid var(--mr-border) !important;
        border-radius: 15px !important;

        box-shadow: 0 5px 20px rgba(104, 45, 67, .035);

        color: var(--plum-deep);

        transition:
            border-color .2s,
            box-shadow .2s;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .card:hover {
        border-color: #D6B8B9 !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .h1,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .h2,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .h3 {
        color: var(--plum-deep);
        font-weight: 700;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .muted,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .help {
        color: var(--mr-muted);
    }

    /* ==========================================
       SHARED BUTTONS
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-primary {
        background: var(--plum) !important;
        border: 1px solid var(--plum) !important;
        border-radius: 9px !important;

        color: #FFFFFF !important;
        font-weight: 700;

        box-shadow: 0 4px 12px rgba(104, 45, 67, .12);

        transition:
            background .2s,
            transform .2s,
            box-shadow .2s;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-primary:hover:not(:disabled) {
        background: var(--plum-deep) !important;
        border-color: var(--plum-deep) !important;
        transform: translateY(-1px);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-secondary {
        background: var(--mr-white) !important;
        border: 1px solid #DCC5C5 !important;
        border-radius: 9px !important;

        color: var(--plum) !important;
        font-weight: 600;

        transition:
            background .2s,
            border-color .2s;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-secondary:hover:not(:disabled) {
        background: #F1E2DC !important;
        border-color: var(--rose) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-primary:disabled,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .btn-secondary:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    /* ==========================================
       SHARED FORM INPUTS
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .label {
        color: var(--plum-deep);
        font-size: 13px;
        font-weight: 600;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .input {
        background: var(--mr-white) !important;
        border: 1px solid var(--mr-border) !important;
        border-radius: 9px !important;

        color: var(--plum-deep) !important;

        transition:
            border-color .2s,
            box-shadow .2s;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .input:focus {
        border-color: var(--plum-soft) !important;
        outline: none !important;

        box-shadow:
            0 0 0 3px rgba(104, 45, 67, .10) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .input::placeholder {
        color: #A28C92;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) input[type="checkbox"],
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) input[type="radio"] {
        accent-color: var(--plum);
        color: var(--plum);
        --tw-ring-color: var(--rose);
    }

    /* ==========================================
       COMMON LINKS AND BRAND CLASSES
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .text-brand-600,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .text-brand-700,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .text-brand-800,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .text-brand-900 {
        color: var(--plum) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-50 {
        background-color: #F3E5E4 !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-100 {
        background-color: #EAD0D2 !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-500,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-600,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-700 {
        background-color: var(--plum) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-800,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .bg-brand-900 {
        background-color: var(--plum-deep) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .border-brand-600,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .border-brand-700 {
        border-color: var(--plum) !important;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .ring-brand-500,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .ring-brand-600 {
        --tw-ring-color: var(--rose);
    }

    /* ==========================================
       COMMON TABLES
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) table {
        color: var(--plum-deep);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) table thead {
        background: #F1E3DC;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) table thead th {
        color: var(--plum);
        font-weight: 700;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) table td,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) table th {
        border-color: var(--mr-border);
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .divide-y > :not([hidden]) ~ :not([hidden]) {
        border-color: #EADDD7;
    }

    /* ==========================================
       DASHBOARD PAGE HEADER
    ========================================== */

    .mr-dashboard-welcome {
        margin-bottom: 24px;
    }

    .mr-dashboard-eyebrow {
        display: flex;
        align-items: center;
        gap: 7px;

        margin-bottom: 8px;

        color: var(--plum-soft);
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.8px;
    }

    .mr-dashboard-title {
        margin: 0;

        font-family: 'Fraunces', Georgia, serif;
        font-size: clamp(26px, 3vw, 36px);
        font-weight: 500;
        letter-spacing: -.8px;
        line-height: 1.2;

        color: var(--plum-deep);
    }

    .mr-dashboard-title em {
        color: var(--plum-soft);
        font-weight: 400;
    }

    .mr-dashboard-description {
        margin-top: 7px;

        color: var(--mr-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    /* ==========================================
       DASHBOARD STAT CARDS
    ========================================== */

    .mr-dashboard-stat {
        position: relative;
        min-width: 0;
    }

    .mr-dashboard-stat > .card {
        height: 100%;
        min-height: 125px;
        padding: 18px !important;
    }

    .mr-dashboard-stat-icon {
        position: absolute;

        top: 16px;
        right: 15px;

        z-index: 1;

        display: grid;
        place-items: center;

        width: 34px;
        height: 34px;

        color: var(--plum);
        background: #F2E2DE;

        border-radius: 9px;
        pointer-events: none;
    }

    .mr-dashboard-stat-icon svg {
        width: 17px;
        height: 17px;
    }

    .mr-dashboard-stat .card > :first-child {
        padding-right: 38px;
    }

    .mr-dashboard-stat .card .text-2xl {
        color: var(--plum-deep);
        font-weight: 800;
    }

    /* ==========================================
       DASHBOARD TRIAL BANNER
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-trial-banner {
        position: relative;
        overflow: hidden;
        isolation: isolate;

        background: linear-gradient(
            110deg,
            var(--plum-soft),
            var(--plum),
            var(--plum-deep)
        ) !important;

        border-radius: 16px !important;
        box-shadow: 0 10px 30px rgba(104, 45, 67, .15);
    }

    .mr-trial-banner::after {
        content: "";

        position: absolute;

        top: -90px;
        right: -35px;

        width: 260px;
        height: 260px;

        border: 1px solid rgba(255,255,255,.12);
        border-radius: 50%;

        box-shadow:
            0 0 0 30px rgba(255,255,255,.035),
            0 0 0 60px rgba(255,255,255,.025);

        z-index: -1;
        pointer-events: none;
    }

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-trial-upgrade {
        background: var(--champ) !important;
        color: var(--plum) !important;

        border-radius: 8px;
        font-weight: 700;
    }

    /* ==========================================
       DASHBOARD SECTION TITLES
    ========================================== */

    .mr-dashboard-section-heading {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mr-dashboard-section-icon {
        display: grid;
        place-items: center;

        width: 34px;
        height: 34px;

        border-radius: 9px;

        color: var(--plum);
        background: #F2E2DE;
    }

    .mr-dashboard-section-icon svg {
        width: 18px;
        height: 18px;
    }

    /* ==========================================
       AUTHORISED PARTNER INFORMATION
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-authorised-partner {
        display: flex;
        align-items: flex-start;
        gap: 12px;

        background: #EAD0D2 !important;
        border: 1px solid #DDB9BE;
        border-radius: 12px;

        color: var(--plum-deep) !important;
        box-shadow: none !important;
    }

    .mr-authorised-partner svg {
        width: 21px;
        height: 21px;
        flex-shrink: 0;
        color: var(--plum);
    }

    /* ==========================================
       KEYBOARD ACCESSIBILITY
    ========================================== */

    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) a:focus-visible,
    :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) button:focus-visible {
        outline: 2px solid var(--rose);
        outline-offset: 3px;
    }

    /* ==========================================
       RESPONSIVE
    ========================================== */

    @media (max-width: 1023px) {

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-panel-header {
            min-height: 62px;
            padding: 10px 16px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-panel-main {
            padding: 18px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-menu-toggle {
            display: inline-flex;
        }
    }

    @media (max-width: 640px) {

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-panel-main {
            padding: 14px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-email {
            display: none;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-name {
            font-size: 11px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-profile-avatar {
            width: 34px;
            height: 34px;
            border-radius: 9px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-header-title {
            font-size: 14px;
        }

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) .mr-header-subtitle {
            display: none;
        }

        .mr-dashboard-welcome {
            margin-bottom: 18px;
        }

        .mr-dashboard-stat > .card {
            min-height: 115px;
            padding: 12px !important;
        }

        .mr-dashboard-stat-icon {
            top: 10px;
            right: 10px;
            width: 26px;
            height: 26px;
        }

        .mr-dashboard-stat-icon svg {
            width: 14px;
            height: 14px;
        }

        .mr-dashboard-stat .card > :first-child {
            padding-right: 27px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *,
        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *::before,
        :is(.mr-panel--customer, .mr-panel--reseller, .mr-panel--admin) *::after {
            transition: none !important;
        }
    }


    /* Reseller-only palette: light rose sidebar, plum actions. */
    .mr-panel--reseller .mr-sidebar {
        background: linear-gradient(155deg, #F3E8DC, #EAD0D2 55%, #DAB0B6) !important;
        border-right: 1px solid #DDB9BE;
        scrollbar-color: #C58C91 transparent;
    }
    .mr-panel--reseller .mr-sidebar-brand,
    .mr-panel--reseller .mr-logout-form { border-color: #682D4326; }
    .mr-panel--reseller .mr-sidebar-logo { background: #FFFDFC; }
    .mr-panel--reseller .mr-business-name {
        color: #4A1D2F; background: #FFFFFF50; border-color: #682D4326;
    }
    .mr-panel--reseller .mr-business-name svg { color: #682D43; }
    .mr-panel--reseller .mr-nav-group { color: #7E3A55 !important; }
    .mr-panel--reseller .mr-nav-link { color: #4A1D2F !important; }
    .mr-panel--reseller .mr-nav-link:hover {
        background: #682D4310 !important; color: #4A1D2F !important;
    }
    .mr-panel--reseller .mr-nav-link[aria-current="page"] {
        background: #682D43 !important; color: #FFFDFC !important; border-color: #682D43;
    }
    .mr-panel--reseller .mr-logout-button {
        color: #682D43 !important; background: #FFFFFF50; border-color: #682D4333;
    }
    .mr-panel--reseller .mr-logout-button:hover { background: #FFFDFC; }
    .mr-panel--reseller a.text-emerald-700,
    .mr-panel--reseller button.text-emerald-700 { color: #682D43 !important; }
    .mr-panel--reseller .btn.bg-emerald-700,
    .mr-panel--reseller .btn.bg-emerald-600 {
        background: #682D43 !important; color: #FFFFFF !important;
        border-color: #682D43 !important; border-radius: 9px;
    }
    .mr-panel--reseller .btn.bg-emerald-700:hover,
    .mr-panel--reseller .btn.bg-emerald-600:hover { background: #4A1D2F !important; }
    .mr-panel--reseller .mr-reseller-stats > * { min-width: 0; }
    .mr-panel--reseller .mr-reseller-stats .card { height: 100%; min-height: 105px; }
    .mr-panel--reseller .mr-reseller-stats .text-2xl { color: #4A1D2F; }
    .mr-panel--reseller .mr-reseller-table { overflow-x: auto; }
    .mr-panel--reseller .mr-reseller-table table { width: 100%; }
    .mr-panel--reseller .mr-reseller-filters { flex-wrap: wrap; }
    .mr-panel--reseller .mr-reseller-filters .input { min-width: 0; max-width: 100%; }

    /* Admin-only palette: deep burgundy gradient, matching admin login. */
    .mr-panel--admin {
        background: linear-gradient(135deg, #FAF5F0, #F3E8DC 70%, #EFDFDD);
    }
    .mr-panel--admin .mr-sidebar {
        background: radial-gradient(ellipse at top right, #C58C9133, transparent 45%),
                    linear-gradient(155deg, #7E3A55, #4A1D2F 48%, #321422) !important;
    }
    .mr-panel--admin .mr-nav-group { color: #E0B9BE !important; }
    .mr-panel--admin .mr-nav-link[aria-current="page"] {
        background: #C58C913D !important;
        border-color: #C58C9166;
    }
    .mr-panel--admin .mr-sidebar-logo { background: #F3E8DC; }
    .mr-panel--admin .mr-panel-header {
        background: linear-gradient(105deg, #FFFDFC, #F3E8DC) !important;
    }
    .mr-panel--admin .btn-primary {
        background: linear-gradient(110deg, #7E3A55, #4A1D2F) !important;
    }
    .mr-panel--admin .btn-primary:hover:not(:disabled) { background: #4A1D2F !important; }
    .mr-panel--admin .mr-admin-dashboard .mr-admin-filters {
        flex-wrap: wrap;
        align-items: center;
    }
    .mr-panel--admin .mr-admin-filters .input { min-width: 0; max-width: 100%; }
    .mr-panel--admin .mr-admin-filters .btn-secondary {
        background: var(--plum) !important;
        border-color: var(--plum) !important;
        color: #FFFDFC !important;
    }
    .mr-panel--admin .mr-admin-filters .btn-secondary:hover { background: var(--plum-deep) !important; }
    .mr-panel--admin .mr-admin-section { margin-top: 26px; }
    .mr-panel--admin .mr-admin-section-title {
        display: flex; align-items: center; gap: 10px;
        padding-bottom: 10px; border-bottom: 1px solid var(--mr-border);
        color: var(--plum-deep);
    }
    .mr-panel--admin .mr-admin-section-title::before {
        content: ''; width: 4px; height: 20px; border-radius: 4px;
        background: linear-gradient(var(--rose), var(--plum));
    }
    .mr-panel--admin .mr-admin-stats {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px;
    }
    .mr-panel--admin .mr-admin-stats > * { min-width: 0; }
    .mr-panel--admin .mr-admin-stats .card {
        height: 100%; min-height: 102px; padding: 16px !important;
        border-top: 3px solid var(--rose) !important;
    }
    .mr-panel--admin .mr-admin-stats .text-2xl { color: var(--plum-deep); overflow-wrap: anywhere; }
    .mr-panel--admin .mr-admin-note {
        background: #FFFDFC; border: 1px solid var(--mr-border);
        border-radius: 12px; padding: 14px; color: var(--mr-muted);
    }
    @media (min-width: 768px) {
        .mr-panel--admin .mr-admin-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (min-width: 1280px) {
        .mr-panel--admin .mr-admin-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    }
    @media (max-width: 480px) {
        .mr-panel--admin .mr-admin-stats { gap: 10px; }
        .mr-panel--admin .mr-admin-stats .card { padding: 12px !important; }
    }

</style>

@endpush

@section('body')

<div x-data="{ open: false }"
     class="min-h-full mr-panel {{ $portal === 'customer' ? 'mr-panel--customer' : ($portal === 'reseller' ? 'mr-panel--reseller' : ($portal === 'admin' ? 'mr-panel--admin' : '')) }}">

    {{-- SIDEBAR --}}

    <aside
        :class="open ? 'translate-x-0' : '-translate-x-full'"
        class="mr-sidebar fixed inset-y-0 left-0 z-40 w-64 overflow-y-auto {{ $accent }} px-4 py-5 text-white transition lg:translate-x-0">

        {{-- BRAND LOGO --}}

        @if (in_array($portal, ['customer', 'reseller', 'admin'], true))

            <div class="mr-sidebar-brand">

                <div class="mr-sidebar-logo">

                    <img
                        src="{{ asset('assets/home/images/my-reviews-logo.png') }}"
                        alt="My Reviews"
                    >

                </div>

                <div class="mr-business-name">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <rect x="4" y="3"
                              width="16" height="18" rx="2"/>

                        <path d="M9 21v-4h6v4M8 7h2m4 0h2M8 11h2m4 0h2"/>

                    </svg>

                    <span class="truncate">
                        {{ $brand }}
                    </span>

                </div>

            </div>

        @else

            <div class="mb-6 px-2">
                <div class="text-lg font-bold">Apollo Review</div>
                <div class="truncate text-xs text-white/60">{{ $brand }}</div>
            </div>

        @endif

        @php
            // Highlight the single best match: exact URL (incl. ?filters) > exact page > longest parent page (e.g. /feedback for /feedback/abc).
            // Admin hubs (Subscription Management, Billing & Invoices, …): every tab page of a hub highlights the hub's entry.
            $current = url()->current(); $full = request()->fullUrl(); $activeUrl = null; $best = 0;
            $currentHub = \App\View\Navigation::currentHub($portal);
            foreach ($nav as $navItems) {
                foreach ($navItems as $i) {
                    $u = route($i[1], $i[2] ?? []); $p = rtrim(strtok($u, '?'), '/'); $hasQuery = str_contains($u, '?');
                    $score = ($currentHub && ($i[5] ?? null) === $currentHub['key']) ? 5000 : ($full === $u ? 3000 : (! $hasQuery && $current === $p ? 2000 : (! $hasQuery && str_starts_with($current, $p.'/') ? strlen($p) : 0)));
                    if ($score > $best) { $best = $score; $activeUrl = $u; }
                }
            }
        @endphp

        {{-- NAVIGATION --}}

        <nav class="space-y-5 text-sm" aria-label="Main">

            @foreach ($nav as $group => $items)

                @php
                    $visible = collect($items)->filter(fn ($i) => ! isset($i[3]) || ($admin && $admin->hasPermission($i[3])));
                @endphp

                @if ($visible->isNotEmpty())

                    <div>

                        <div class="mr-nav-group mb-1 px-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">
                            {{ $group }}
                        </div>

                        @foreach ($visible as $item)

                            @php $url = route($item[1], $item[2] ?? []); $active = $url === $activeUrl; @endphp

                            <a href="{{ $url }}"
                               @if ($active) aria-current="page" @endif
                               class="mr-nav-link flex items-center gap-2 rounded-md px-2 py-1.5 {{ $active ? 'bg-white/15 font-semibold' : 'text-white/80 hover:bg-white/10' }}">

                                @if (! empty($item[4]))

                                    <span class="mr-nav-icon w-5 text-center"
                                          aria-hidden="true">

                                        {{ $item[4] }}

                                    </span>

                                @endif

                                <span>{{ $item[0] }}</span>

                            </a>

                        @endforeach

                    </div>

                @endif

            @endforeach

        </nav>

        {{-- LOGOUT --}}

        <form method="POST"
              action="{{ $logout }}"
              class="mr-logout-form mt-6 px-2">

            @csrf

            <button type="submit"
                    class="mr-logout-button text-sm text-white/70 hover:text-white">

                @if (in_array($portal, ['customer', 'reseller', 'admin'], true))

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M10 17l5-5-5-5M15 12H3"/>

                        <path d="M12 3h7a2 2 0 0 1 2 2v14
                                 a2 2 0 0 1-2 2h-7"/>

                    </svg>

                @endif

                Log out

            </button>

        </form>

    </aside>

    {{-- MOBILE OVERLAY --}}

    <div x-show="open"
         x-cloak
         @click="open = false"
         class="fixed inset-0 z-30 bg-black/40 lg:hidden">
    </div>

    {{-- MAIN PANEL --}}

    <div class="lg:pl-64">

        {{-- TOP HEADER --}}

        <header class="mr-panel-header sticky top-0 z-20 flex h-14 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur">

            <button @click="open = true"
                    class="mr-menu-toggle lg:hidden"
                    aria-label="Open menu">

                @if (in_array($portal, ['customer', 'reseller', 'admin'], true))

                    <svg width="19"
                         height="19"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         aria-hidden="true">

                        <path d="M4 6h16M4 12h16M4 18h16"/>

                    </svg>

                @else

                    &#9776;

                @endif

            </button>

            <div>

                <div class="mr-header-title text-sm font-semibold text-slate-700">
                    @yield('title')
                </div>

                @if (in_array($portal, ['customer', 'reseller', 'admin'], true))

                    <div class="mr-header-subtitle">
                        My Reviews &middot; {{ $portal === 'admin' ? 'Administration' : ($portal === 'reseller' ? 'Partner Portal' : 'Business Portal') }}
                    </div>

                @endif

            </div>

            @php $profileUrl = match ($portal) { 'admin' => route('admin.profile'), 'reseller' => route('reseller.profile'), default => route('settings') }; @endphp

            @if (in_array($portal, ['customer', 'reseller', 'admin'], true))

                <a href="{{ $profileUrl }}"
                   class="mr-profile-link"
                   title="My profile & password">

                    <div class="text-right">

                        <div class="mr-profile-name">
                            {{ $user?->name }}
                        </div>

                        <div class="mr-profile-email">
                            {{ $user?->email }}
                        </div>

                    </div>

                    <div class="mr-profile-avatar">

                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <circle cx="12" cy="8" r="4"/>

                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                        </svg>

                    </div>

                </a>

            @else

                <a href="{{ $profileUrl }}"
                   class="text-right text-xs text-slate-500 hover:text-slate-800"
                   title="My profile & password">

                    {{ $user?->name }}<br>

                    <span class="text-slate-400">
                        {{ $user?->email }}
                    </span>

                </a>

            @endif

        </header>

        {{-- PAGE CONTENT --}}

        <main class="mr-panel-main mx-auto max-w-7xl p-4 sm:p-6">

            @include('layouts.partials.flash')

            @if ($portal === 'customer')
                @include('customer.partials.renewal-banner')
            @endif

            @if ($currentHub ?? null)
                @include('shared.hub-tabs', ['hubNav' => $currentHub])
            @endif

            @yield('content')

        </main>

        <footer class="mr-panel-footer" style="padding: 8px 16px 20px; text-align: center; font-size: 12px; color: #94a3b8;">
            Powered By Apollo Infotech
        </footer>

    </div>

</div>

@endsection