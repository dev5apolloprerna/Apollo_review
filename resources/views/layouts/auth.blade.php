{{-- resources/views/layouts/auth.blade.php --}}

@extends('layouts.base', ['noindex' => true])

@push('head')
@if (($tone ?? 'customer') === 'admin')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;1,400&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    .mr-auth {
        --plum:#682D43; --plum-deep:#4A1D2F; --plum-soft:#7E3A55;
        --champ:#F3E8DC; --rose:#C58C91; --white:#FFFDFC;
        --ink:#4A1D2F; --muted:#765E67; --accent:#682D43;
        --line:#DFC9C5; --card:#FFFDFC; --button:#682D43; --button-text:#fff;
        --back:#682D43;
        min-height:100vh; min-height:100dvh; width:100%;
        display:flex; flex-direction:column; position:relative; isolation:isolate;
        padding:24px clamp(18px,5vw,72px) 18px;
        background:radial-gradient(ellipse at 0% 0%,#E8C7C9 0%,transparent 45%),radial-gradient(ellipse at 100% 100%,#E4C4B5 0%,transparent 48%),#F3E8DC;
        font-family:'Hanken Grotesk',sans-serif; color:var(--ink);
    }
    .mr-auth *, .mr-auth *::before, .mr-auth *::after {box-sizing:border-box;}
    .mr-auth::before {content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background-image:radial-gradient(#682D4325 1px,transparent 1px);background-size:25px 25px;mask-image:linear-gradient(120deg,#000,transparent 65%);}
    .mr-auth--reseller {--back:#F3E8DC;--card:#FFF9F6;--button:#682D43;background:radial-gradient(ellipse at 12% 15%,#C58C91 0%,transparent 46%),radial-gradient(ellipse at 90% 100%,#7E3A55,transparent 50%),linear-gradient(135deg,#682D43,#4A1D2F);}
    .mr-auth--admin {--back:#F3E8DC;--card:#FFFDFC;--button:#4A1D2F;background:radial-gradient(ellipse at 90% 0%,#C58C91AA,transparent 42%),radial-gradient(ellipse at 0% 100%,#7E3A55,transparent 55%),linear-gradient(145deg,#321422,#682D43 55%,#4A1D2F);}
    .mr-auth--reseller::before,.mr-auth--admin::before {background-image:radial-gradient(#F3E8DC38 1px,transparent 1px);}
    .mr-auth-header {display:flex;align-items:center;justify-content:space-between;gap:16px;width:100%;max-width:1280px;margin:0 auto;}
    .mr-auth-logo {display:inline-flex;align-items:center;padding:7px 12px;background:#F3E8DC;border-radius:12px;flex-shrink:0;}
    .mr-auth-logo img {display:block;width:152px;height:auto;max-width:100%;}
    .mr-back-link {display:inline-flex;align-items:center;gap:8px;color:var(--back);font-weight:700;font-size:13px;text-decoration:none;}
    .mr-back-link svg {width:17px;height:17px;}
    .mr-auth-main {flex:1;display:grid;place-items:center;width:100%;padding:28px 0;}
    .mr-auth-shell {position:relative;width:100%;max-width:500px;}
    .mr-auth-shell--wide {max-width:660px;}
    .mr-auth-card {position:relative;width:100%;min-width:0;padding:30px 38px 32px;border:1px solid #FFFFFFAA;border-radius:24px;background:var(--card);box-shadow:0 24px 70px #4A1D2F26,0 0 0 7px #FFFFFF30;color:var(--ink);}
    .mr-auth-card::before {content:"";position:absolute;top:0;left:20%;right:20%;height:3px;border-radius:12px;background:linear-gradient(90deg,transparent,#C58C91,#682D43,#C58C91,transparent);}
    .mr-auth-emblem {width:48px;height:48px;border-radius:15px;margin:0 auto 14px;display:grid;place-items:center;background:linear-gradient(145deg,#7E3A55,#4A1D2F);color:#F3E8DC;box-shadow:0 8px 18px #682D4326;}
    .mr-auth-emblem svg {width:25px;height:25px;}
    .mr-auth-footer {text-align:center;color:var(--back);font-size:11px;line-height:1.6;}
    .mr-form-card .mr-form-label {display:flex;width:max-content;max-width:100%;align-items:center;gap:7px;margin:0 auto 10px;padding:5px 12px;border:1px solid var(--line);border-radius:30px;font-size:10px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:var(--accent);}
    .mr-form-card .mr-form-title,.mr-form-card .h1 {font-family:'Fraunces',Georgia,serif;font-size:clamp(30px,3.3vw,42px);font-weight:500;line-height:1.14;letter-spacing:-1.3px;color:var(--ink);text-align:center;margin:0 0 10px !important;}
    .mr-form-title em {color:var(--plum-soft);font-weight:400;}
    .mr-form-card .mr-form-description,.mr-form-card .muted {font-size:14px;line-height:1.6;color:var(--muted);text-align:center;margin:0 0 22px !important;}
    .mr-form {display:flex;flex-direction:column;gap:15px;margin:0;}
    .mr-field {min-width:0;}
    .mr-auth .mr-field label,.mr-auth .mr-form-card .label {display:block;font-size:13px;font-weight:700;color:var(--ink);margin-bottom:7px;line-height:1.4;}
    .mr-input-wrap {position:relative;width:100%;}
    .mr-input-icon {position:absolute;top:50%;left:15px;width:18px;height:18px;color:var(--plum-soft);transform:translateY(-50%);pointer-events:none;z-index:2;}
    .mr-auth input.mr-input,.mr-auth .mr-form-card .input {display:block!important;width:100%!important;min-width:0;height:50px!important;margin:0!important;padding:0 14px!important;background:#FFFDFC!important;border:1px solid var(--line)!important;border-radius:10px!important;font-family:inherit!important;font-size:14px!important;line-height:normal!important;color:var(--ink)!important;outline:none!important;box-shadow:none!important;}
    .mr-auth .mr-input-wrap input.mr-input {padding-left:42px!important;padding-right:14px!important;}
    .mr-auth .mr-input-wrap:has(.mr-password-toggle) input.mr-input {padding-right:44px!important;}
    .mr-auth input.mr-input::placeholder,.mr-auth .input::placeholder {color:#947F85!important;opacity:1;}
    .mr-auth input.mr-input:focus,.mr-auth .mr-form-card .input:focus {border-color:var(--accent)!important;box-shadow:0 0 0 3px #682D431A!important;}
    .mr-auth input.mr-input.is-invalid {border-color:#B91C1C!important;}
    .mr-auth input.mr-input:-webkit-autofill,.mr-auth .input:-webkit-autofill { -webkit-box-shadow:0 0 0 1000px #FFFDFC inset!important;-webkit-text-fill-color:#4A1D2F!important;caret-color:#4A1D2F;}
    .mr-auth input.mr-input:-webkit-autofill:focus,.mr-auth .input:-webkit-autofill:focus {-webkit-box-shadow:0 0 0 1000px #FFFDFC inset,0 0 0 3px #682D431A!important;}
    .mr-auth .mr-password-toggle {position:absolute;right:10px;top:50%;transform:translateY(-50%);width:32px;height:32px;display:grid;place-items:center;padding:5px!important;border:0!important;background:transparent!important;box-shadow:none!important;color:var(--plum-soft);cursor:pointer;}
    .mr-password-toggle svg {width:19px;height:19px;}
    .mr-field-error {font-size:12px;color:#B91C1C;line-height:1.5;margin:6px 0 0!important;}
    .mr-form-options {display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:13px;}
    .mr-remember {display:inline-flex;align-items:center;gap:8px;color:var(--ink);cursor:pointer;}
    .mr-auth input[type=checkbox] {width:16px!important;height:16px!important;flex-shrink:0;padding:0!important;accent-color:var(--plum);color:var(--plum)!important;border-color:#BEA4AA!important;border-radius:4px!important;}
    .mr-auth input[type=checkbox]:checked {background-color:var(--plum)!important;}
    .mr-text-link,.mr-auth .mr-form-card .text-brand-700,.mr-auth .mr-form-card .text-emerald-700 {color:var(--accent)!important;font-weight:700;text-decoration:none;}
    .mr-text-link:hover,.mr-back-link:hover {text-decoration:underline;text-underline-offset:3px;}
    .mr-auth .mr-submit,.mr-auth .mr-form-card .btn-primary,.mr-auth .mr-form-card .btn.bg-slate-900,.mr-auth .mr-form-card .btn.bg-emerald-700 {display:flex;align-items:center;justify-content:center;gap:12px;width:100%;min-height:49px;padding:12px 18px;background:var(--button)!important;color:var(--button-text)!important;border:1px solid var(--button)!important;border-radius:10px!important;font:700 14px 'Hanken Grotesk',sans-serif;cursor:pointer;box-shadow:0 8px 18px #682D431A;transition:transform .2s,background .2s;}
    .mr-auth .mr-submit:hover,.mr-auth .mr-form-card .btn-primary:hover {background:#4A1D2F!important;transform:translateY(-1px);}
    .mr-submit svg {width:18px;height:18px;flex-shrink:0;}
    .mr-auth--admin .mr-submit {background:linear-gradient(110deg,#7E3A55,#4A1D2F)!important;}
    .mr-register-text {margin:18px 0 0!important;text-align:center;font-size:13px;line-height:1.6;color:var(--muted);}
    .mr-divider {height:1px;background:#682D4320;margin:17px 0;}
    .mr-partner-link {display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:7px;font-size:13px;color:var(--muted);}
    .mr-auth .help {font-size:12px;color:var(--muted);}
    .mr-admin-intro {text-align:center;margin-bottom:20px;}
    .mr-admin-icon {display:none;}
    .mr-admin-security {display:flex;align-items:center;justify-content:center;gap:7px;color:var(--muted);font-size:12px;text-align:center;}
    .mr-admin-security svg {width:15px;height:15px;flex-shrink:0;}
    .mr-auth a:focus-visible,.mr-auth button:focus-visible,.mr-auth input[type=checkbox]:focus-visible {outline:2px solid #C58C91;outline-offset:3px;}
    .mr-auth-shell--wide .mr-form {gap:12px;}
    .mr-auth-shell--wide .mr-form-card .mr-form-description {margin-bottom:16px!important;}
    .mr-auth-shell--wide .mr-auth-card {padding-top:24px;padding-bottom:24px;}
    .mr-auth-shell--wide .mr-auth-emblem {width:40px;height:40px;margin-bottom:10px;}
    @media (min-width:701px) and (max-height:750px) {.mr-auth{padding-top:14px;padding-bottom:12px}.mr-auth-main{padding:19px 0}.mr-auth-logo img{width:125px}.mr-auth-card{padding:23px 32px}.mr-auth-emblem{width:40px;height:40px;margin-bottom:10px}.mr-form-card .mr-form-title,.mr-form-card .h1{font-size:35px}.mr-form{gap:12px}.mr-auth input.mr-input,.mr-auth .mr-form-card .input{height:47px!important}.mr-form-card .mr-form-description{margin-bottom:16px!important}}
    @media (max-width:600px) {.mr-auth{padding:16px 15px}.mr-auth-logo img{width:118px}.mr-back-link{font-size:12px}.mr-auth-main{padding:25px 0}.mr-auth-card,.mr-auth-shell--wide .mr-auth-card{padding:24px 20px;border-radius:18px}.mr-auth input.mr-input,.mr-auth .mr-form-card .input{font-size:16px!important}.mr-form-card .mr-form-title,.mr-form-card .h1{font-size:32px}.mr-auth-shell--wide .mr-form{gap:13px}}
    @media(prefers-reduced-motion:reduce){.mr-auth *{transition:none!important;}}
</style>
@else
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

    /* ==========================================
       MY REVIEWS AUTH THEME
    ========================================== */

    .mr-auth {
        --plum: #682D43;
        --plum-deep: #4A1D2F;
        --plum-soft: #7E3A55;
        --champ: #F3E8DC;
        --rose: #C58C91;
        --white: #FFFDFC;

        display: grid;
        grid-template-columns: 46% 54%;
        min-height: 100vh;
        min-height: 100dvh;
        width: 100%;
        font-family: 'Hanken Grotesk', sans-serif;
        background: var(--champ);
        color: var(--plum-deep);
    }

    .mr-auth *,
    .mr-auth *::before,
    .mr-auth *::after {
        box-sizing: border-box;
    }

    .mr-auth h1,
    .mr-auth h2,
    .mr-auth p {
        padding: 0;
    }

    /* ==========================================
       LEFT BRAND PANEL
    ========================================== */

    .mr-brand-panel {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        padding: 32px 45px;
        color: var(--champ);

        background:
            radial-gradient(
                ellipse at 100% 0%,
                rgba(197, 140, 145, .24),
                transparent 48%
            ),
            linear-gradient(
                145deg,
                var(--plum),
                var(--plum-deep)
            );
    }

    .mr-brand-panel::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: -1;
        background-image: radial-gradient(
            rgba(243, 232, 220, .20) 1px,
            transparent 1px
        );
        background-size: 24px 24px;
        opacity: .30;
        pointer-events: none;
    }


    /* ==========================================
       LOGO
    ========================================== */

    .mr-brand-logo {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        align-self: flex-start;
        background: var(--champ);
        padding: 9px 15px;
        border-radius: 12px;
        text-decoration: none;
    }

    .mr-brand-logo img {
        display: block;
        width: 165px;
        max-width: 100%;
        height: auto;
        object-fit: contain;
    }

    /* ==========================================
       BRAND CONTENT
    ========================================== */

    .mr-brand-content {
        position: relative;
        margin: 24px 0;
    }

    .mr-eyebrow {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 10px;
        letter-spacing: 2px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--rose);
    }

    .mr-spark {
        display: inline-block;
        font-size: 21px;
        line-height: 1;
        color: var(--rose);
    }

    .mr-brand-title {
        margin: 15px 0 !important;
        font-family: 'Fraunces', Georgia, serif;
        font-size: clamp(32px, 3.2vw, 48px);
        font-weight: 500;
        letter-spacing: -1.5px;
        line-height: 1.15;
        color: var(--champ);
    }

    .mr-brand-title em {
        color: var(--rose);
        font-weight: 400;
    }

    .mr-brand-description {
        max-width: 430px;
        margin: 0 !important;
        font-size: 14px;
        line-height: 1.7;
        color: rgba(243, 232, 220, .85);
    }

    /* ==========================================
       CREATIVE REVIEW CARD
    ========================================== */

    .mr-visual {
        position: relative;
        max-width: 340px;
        margin-top: 25px;
        padding: 8px 15px 20px 0;
    }

    .mr-review-card {
        position: relative;
        background: var(--champ);
        color: var(--plum-deep);
        padding: 18px 20px;
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(25, 5, 15, .20);
        transform: rotate(-4deg);
        animation: mr-card-float 6s ease-in-out infinite;
    }

    .mr-review-head {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .mr-review-avatar {
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--plum);
        color: var(--champ);
        flex-shrink: 0;
    }

    .mr-review-avatar svg {
        width: 19px;
        height: 19px;
    }

    .mr-review-head strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.4;
    }

    .mr-review-head small {
        display: block;
        font-size: 11px;
        color: var(--plum-soft);
        margin-top: 3px;
    }

    .mr-review-stars {
        color: var(--plum);
        font-size: 21px;
        letter-spacing: 4px;
        margin: 10px 0 7px;
        line-height: 1.3;
    }

    .mr-review-text {
        margin: 0 !important;
        font-family: 'Fraunces', Georgia, serif;
        font-size: 15px;
        line-height: 1.5;
        color: var(--plum-deep);
    }

    .mr-review-bottom {
        margin-top: 12px;
        border-top: 1px solid rgba(104, 45, 67, .15);
        padding-top: 10px;
        display: flex;
        align-items: center;
        gap: 7px;
        color: var(--plum-soft);
        font-size: 11px;
        font-weight: 700;
    }

    .mr-ai-badge {
        position: absolute;
        right: -8px;
        bottom: 3px;
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
        background: var(--rose);
        color: var(--plum-deep);
        border: 3px solid var(--plum);
        border-radius: 11px;
        font-size: 10px;
        font-weight: 800;
        transform: rotate(5deg);
        box-shadow: 0 10px 25px rgba(0, 0, 0, .15);
        animation: mr-badge-float 6s ease-in-out infinite;
    }

    .mr-decoration-star {
        position: absolute;
        right: 0;
        top: -16px;
        font-size: 38px;
        line-height: 1;
        color: var(--rose);
    }

    .mr-brand-footer {
        font-size: 11px;
        line-height: 1.65;
        color: rgba(243, 232, 220, .75);
    }

    @keyframes mr-card-float {
        0%, 100% {
            transform: translateY(0) rotate(-4deg);
        }

        50% {
            transform: translateY(-7px) rotate(-2deg);
        }
    }

    @keyframes mr-badge-float {
        0%, 100% {
            transform: translateY(0) rotate(5deg);
        }

        50% {
            transform: translateY(5px) rotate(3deg);
        }
    }

    /* ==========================================
       RIGHT FORM PANEL
    ========================================== */

    .mr-form-panel {
        position: relative;
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: 25px 45px;

        background:
            radial-gradient(
                ellipse at 100% 0%,
                rgba(197, 140, 145, .16),
                transparent 50%
            ),
            var(--champ);
    }

    .mr-form-top {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-shrink: 0;
    }

    .mr-back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        color: var(--plum);
        text-decoration: none;
        transition: opacity .2s;
    }

    .mr-back-link:hover {
        color: var(--plum-deep);
        opacity: .8;
    }

    .mr-back-link svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .mr-form-center {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 0;
    }

    .mr-form-card {
        width: 100%;
        max-width: 500px;
        min-width: 0;
    }

    .mr-form-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 13px;
        border: 1px solid rgba(104, 45, 67, .16);
        border-radius: 50px;
        color: var(--plum);
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.6px;
        margin-bottom: 12px;
    }

    .mr-form-title {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 44px;
        font-weight: 500;
        line-height: 1.15;
        letter-spacing: -1.5px;
        color: var(--plum-deep);
        margin: 0 0 8px !important;
    }

    .mr-form-title em {
        color: var(--plum-soft);
        font-weight: 400;
    }

    .mr-form-description {
        color: #80666F;
        font-size: 14px;
        line-height: 1.6;
        margin: 0 0 22px !important;
    }

    /* ==========================================
       FORM FIELDS
    ========================================== */

    .mr-form {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin: 0;
    }

    .mr-auth .mr-field label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--plum-deep);
        margin-bottom: 7px;
        line-height: 1.4;
    }

    .mr-auth .mr-input-wrap {
        position: relative;
        width: 100%;
    }

    .mr-auth .mr-input-icon {
        position: absolute;
        top: 50%;
        left: 16px;
        width: 18px;
        height: 18px;
        color: var(--plum-soft);
        transform: translateY(-50%);
        pointer-events: none;
        z-index: 2;
    }

    /* Prevent existing Tailwind and browser CSS overrides */

    .mr-auth input.mr-input {
        display: block !important;
        width: 100% !important;
        height: 52px !important;
        min-height: 52px !important;
        margin: 0 !important;
        padding: 0 46px !important;

        background: var(--white) !important;
        border: 1px solid #DCCAC5 !important;
        border-radius: 11px !important;

        font-family: 'Hanken Grotesk', sans-serif !important;
        font-size: 14px !important;
        font-weight: 500 !important;
        line-height: normal !important;
        color: var(--plum-deep) !important;

        outline: none !important;
        box-shadow: none !important;
        appearance: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .mr-auth input.mr-input::placeholder {
        color: #A28C92 !important;
        opacity: 1;
        font-weight: 400;
    }

    .mr-auth input.mr-input:hover {
        border-color: var(--rose) !important;
    }

    .mr-auth input.mr-input:focus {
        border-color: var(--plum) !important;
        outline: none !important;
        box-shadow:
            0 0 0 3px rgba(104, 45, 67, .10) !important;
    }

    .mr-auth input.mr-input.is-invalid {
        border-color: #B91C1C !important;
    }

    .mr-auth input.mr-input.is-invalid:focus {
        box-shadow:
            0 0 0 3px rgba(185, 28, 28, .10) !important;
    }

    .mr-field-error {
        color: #B91C1C;
        font-size: 12px;
        margin: 7px 0 0 !important;
        line-height: 1.5;
    }

    /* ==========================================
       CHROME AUTOFILL FIX
    ========================================== */

    .mr-auth input.mr-input:-webkit-autofill,
    .mr-auth input.mr-input:-webkit-autofill:hover,
    .mr-auth input.mr-input:-webkit-autofill:active {
        -webkit-box-shadow:
            0 0 0 1000px #FFFDFC inset !important;

        -webkit-text-fill-color: #4A1D2F !important;

        caret-color: #4A1D2F;
        border-radius: 11px !important;
    }

    .mr-auth input.mr-input:-webkit-autofill:focus {
        -webkit-box-shadow:
            0 0 0 1000px #FFFDFC inset,
            0 0 0 3px rgba(104, 45, 67, .10) !important;

        -webkit-text-fill-color: #4A1D2F !important;

        border-color: var(--plum) !important;
        outline: none !important;
    }

    /* ==========================================
       PASSWORD VISIBILITY BUTTON
    ========================================== */

    .mr-auth .mr-password-toggle {
        position: absolute;
        top: 50%;
        right: 12px;
        z-index: 3;

        width: 30px;
        height: 30px;
        padding: 5px !important;

        display: flex;
        align-items: center;
        justify-content: center;

        transform: translateY(-50%);

        color: var(--plum-soft);
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        border-radius: 6px;
        cursor: pointer;
    }

    .mr-password-toggle svg {
        width: 19px;
        height: 19px;
        flex-shrink: 0;
    }

    .mr-password-toggle:hover {
        color: var(--plum-deep);
    }

    /* ==========================================
       REMEMBER ME AND FORGOT PASSWORD
    ========================================== */

    .mr-form-options {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        font-size: 13px;
    }

    .mr-remember {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        color: var(--plum-deep);
        font-weight: 500;
    }

    .mr-auth input[type="checkbox"] {
        width: 16px !important;
        height: 16px !important;
        padding: 0 !important;
        margin: 0 !important;
        border: 1px solid #BEA4AA !important;
        border-radius: 4px !important;
        color: var(--plum) !important;
        accent-color: var(--plum) !important;
        cursor: pointer;
        flex-shrink: 0;
    }

    .mr-auth input[type="checkbox"]:checked {
        background-color: var(--plum) !important;
        border-color: var(--plum) !important;
    }

    .mr-auth input[type="checkbox"]:focus {
        outline: 2px solid var(--rose) !important;
        outline-offset: 2px;
        box-shadow: none !important;
    }

    .mr-text-link {
        color: var(--plum) !important;
        font-weight: 700;
        text-decoration: none;
        transition: color .2s;
    }

    .mr-text-link:hover {
        color: var(--plum-deep) !important;
        text-decoration: underline;
        text-underline-offset: 4px;
    }

    /* ==========================================
       SIGN IN BUTTON
    ========================================== */

    .mr-auth .mr-submit {
        width: 100%;
        min-height: 50px;
        padding: 12px 20px;

        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;

        background: var(--plum) !important;
        border: 1px solid var(--plum) !important;
        border-radius: 11px !important;

        color: white !important;
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;

        cursor: pointer;
        box-shadow: 0 8px 22px rgba(104, 45, 67, .15);

        transition:
            background .2s,
            transform .2s,
            box-shadow .2s;
    }

    .mr-auth .mr-submit:hover {
        background: var(--plum-deep) !important;
        border-color: var(--plum-deep) !important;
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(104, 45, 67, .20);
    }

    .mr-auth .mr-submit:active {
        transform: translateY(0);
    }

    .mr-submit svg {
        width: 18px;
        height: 18px;
        transition: transform .2s;
    }

    .mr-submit:hover svg {
        transform: translateX(4px);
    }

    /* ==========================================
       REGISTER AND RESELLER LINKS
    ========================================== */

    .mr-register-text {
        margin: 18px 0 0 !important;
        text-align: center;
        font-size: 13px;
        line-height: 1.6;
        color: #80666F;
    }

    .mr-divider {
        height: 1px;
        background: rgba(104, 45, 67, .13);
        margin: 18px 0;
    }

    .mr-partner-link {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        color: #80666F;
        font-size: 13px;
    }

    .mr-form-footer {
        text-align: center;
        color: #80666F;
        font-size: 11px;
        line-height: 1.6;
        flex-shrink: 0;
    }

    .mr-mobile-logo {
        display: none;
    }

    /* ==========================================
       EXISTING REGISTER AND AUTH FORM SUPPORT
    ========================================== */

    .mr-form-card .h1 {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 32px;
        line-height: 1.2;
        color: var(--plum-deep);
    }

    .mr-form-card .label {
        color: var(--plum-deep);
        font-weight: 600;
    }

    .mr-form-card .muted {
        color: #80666F;
    }

    .mr-form-card .input {
        background: var(--white) !important;
        border: 1px solid #DCCAC5 !important;
        border-radius: 10px !important;
        color: var(--plum-deep) !important;
    }

    .mr-form-card .input:focus {
        border-color: var(--plum) !important;
        outline: none !important;
        box-shadow:
            0 0 0 3px rgba(104, 45, 67, .10) !important;
    }

    .mr-form-card .btn-primary {
        background: var(--plum) !important;
        color: white !important;
        border-radius: 10px !important;
    }

    .mr-form-card .btn-primary:hover {
        background: var(--plum-deep) !important;
    }

    .mr-form-card .text-brand-700 {
        color: var(--plum) !important;
    }

    .mr-auth a:focus-visible,
    .mr-auth button:focus-visible {
        outline: 2px solid var(--plum-soft);
        outline-offset: 3px;
    }

    .mr-brand-panel a:focus-visible {
        outline-color: var(--champ);
    }

    /* ==========================================
       DESKTOP AND LAPTOP RESPONSIVE
    ========================================== */

    @media (min-width: 901px) and (max-height: 750px) {

        .mr-brand-panel {
            padding: 24px 40px;
        }

        .mr-brand-logo {
            padding: 7px 12px;
        }

        .mr-brand-logo img {
            width: 150px;
        }

        .mr-brand-content {
            margin: 16px 0;
        }

        .mr-brand-title {
            font-size: 38px;
            margin: 12px 0 !important;
        }

        .mr-brand-description {
            font-size: 13px;
            line-height: 1.6;
        }

        .mr-visual {
            max-width: 310px;
            margin-top: 18px;
            padding-bottom: 14px;
        }

        .mr-review-card {
            padding: 15px 17px;
        }

        .mr-review-stars {
            font-size: 19px;
        }

        .mr-review-text {
            font-size: 14px;
        }

        .mr-form-panel {
            padding: 20px 40px;
        }

        .mr-form-center {
            padding: 15px 0;
        }

        .mr-form-title {
            font-size: 38px;
        }

        .mr-form-description {
            margin-bottom: 18px !important;
        }

        .mr-form {
            gap: 13px;
        }

        .mr-auth input.mr-input {
            height: 48px !important;
            min-height: 48px !important;
        }

        .mr-auth .mr-submit {
            min-height: 48px;
        }

        .mr-register-text {
            margin-top: 15px !important;
        }

        .mr-divider {
            margin: 14px 0;
        }
    }

    @media (min-width: 901px) and (max-height: 620px) {

        .mr-brand-panel {
            padding: 20px 35px;
        }

        .mr-brand-content {
            margin: 12px 0;
        }

        .mr-brand-title {
            font-size: 33px;
        }

        .mr-brand-logo img {
            width: 135px;
        }

        .mr-visual {
            margin-top: 15px;
        }

        .mr-review-card {
            padding: 12px 15px;
        }

        .mr-form-panel {
            padding: 16px 35px;
        }

        .mr-form-center {
            padding: 15px 0;
        }

        .mr-form-label {
            margin-bottom: 9px;
        }

        .mr-form-title {
            font-size: 34px;
        }

        .mr-form-description {
            margin-bottom: 14px !important;
        }

        .mr-form {
            gap: 11px;
        }
    }

    /* ==========================================
       TABLET RESPONSIVE
    ========================================== */

    @media (max-width: 1100px) and (min-width: 901px) {

        .mr-auth {
            grid-template-columns: 45% 55%;
        }

        .mr-brand-panel {
            padding-left: 30px;
            padding-right: 30px;
        }

        .mr-form-panel {
            padding-left: 35px;
            padding-right: 35px;
        }

        .mr-brand-title {
            font-size: 36px;
        }
    }

    /* ==========================================
       MOBILE RESPONSIVE
    ========================================== */

    @media (max-width: 900px) {

        .mr-auth {
            display: block;
            min-height: 100vh;
            min-height: 100dvh;
        }

        .mr-brand-panel {
            display: none;
        }

        .mr-form-panel {
            min-height: 100vh;
            min-height: 100dvh;
            padding: 25px;
        }

        .mr-mobile-logo {
            display: block;
            flex-shrink: 0;
        }

        .mr-mobile-logo img {
            display: block;
            width: 145px;
            height: auto;
        }

        .mr-form-top {
            justify-content: space-between;
            gap: 15px;
        }

        .mr-form-center {
            padding: 35px 0;
        }

        .mr-form-card {
            max-width: 440px;
        }

        .mr-form-title {
            font-size: 38px;
        }

        .mr-auth input.mr-input {
            font-size: 16px !important;
        }
    }

    @media (max-width: 480px) {

        .mr-form-panel {
            padding: 22px 20px;
        }

        .mr-mobile-logo img {
            width: 125px;
        }

        .mr-back-link {
            font-size: 11px;
            gap: 5px;
        }

        .mr-back-link svg {
            width: 14px;
            height: 14px;
        }

        .mr-form-center {
            padding: 25px 0;
        }

        .mr-form-title {
            font-size: 35px;
        }

        .mr-form-description {
            font-size: 13px;
            margin-bottom: 22px !important;
        }

        .mr-form-options {
            font-size: 12px;
        }

        .mr-form {
            gap: 16px;
        }

        .mr-auth input.mr-input {
            height: 51px !important;
            min-height: 51px !important;
        }

        .mr-register-text,
        .mr-partner-link {
            font-size: 12px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .mr-review-card,
        .mr-ai-badge {
            animation: none;
        }

        .mr-auth *,
        .mr-auth *::before,
        .mr-auth *::after {
            transition: none !important;
        }
    }


    /* Reseller-only reverse palette; customer styles remain unchanged. */
    .mr-auth--reseller { background: #4A1D2F; }
    .mr-auth--reseller .mr-brand-panel {
        background: radial-gradient(ellipse at 100% 0%, #C58C9155, transparent 55%), linear-gradient(145deg, #F3E8DC, #EAD0D2 60%, #DAB0B6);
        color: #4A1D2F;
    }
    .mr-auth--reseller .mr-brand-panel::before { background-image: radial-gradient(#682D4340 1px, transparent 1px); }
    .mr-auth--reseller .mr-brand-logo { background: transparent; }
    .mr-auth--reseller .mr-brand-title { color: #4A1D2F; }
    .mr-auth--reseller .mr-brand-title em,
    .mr-auth--reseller .mr-eyebrow,
    .mr-auth--reseller .mr-spark,
    .mr-auth--reseller .mr-brand-footer { color: #7E3A55; }
    .mr-auth--reseller .mr-brand-description,
    .mr-auth--reseller .mr-decoration-star { color: #682D43; }
    .mr-auth--reseller .mr-review-card { background: #682D43; color: #F3E8DC; }
    .mr-auth--reseller .mr-review-avatar { background: #F3E8DC; color: #682D43; }
    .mr-auth--reseller .mr-review-head small,
    .mr-auth--reseller .mr-review-bottom { color: #EAD0D2; }
    .mr-auth--reseller .mr-review-bottom { border-color: #FFFFFF33; }
    .mr-auth--reseller .mr-ai-badge { background: #F3E8DC; border-color: #C58C91; color: #682D43; }
    .mr-auth--reseller .mr-partner-benefits { display: grid; gap: 10px; margin: 15px 0; font-size: 13px; }
    .mr-auth--reseller .mr-partner-benefits li { display: flex; align-items: center; gap: 8px; }
    .mr-auth--reseller .mr-partner-benefits span { color: #EAD0D2; }
    .mr-auth--reseller .mr-form-panel {
        background: radial-gradient(ellipse at 100% 0%, #C58C9129, transparent 50%), linear-gradient(145deg, #682D43, #4A1D2F);
        color: #F3E8DC;
    }
    .mr-auth--reseller .mr-back-link,
    .mr-auth--reseller .mr-back-link:hover,
    .mr-auth--reseller .mr-form-title,
    .mr-auth--reseller .mr-field label,
    .mr-auth--reseller .mr-remember,
    .mr-auth--reseller .mr-form-card .h1,
    .mr-auth--reseller .mr-form-card .label { color: #F3E8DC; }
    .mr-auth--reseller .mr-form-label { color: #F3E8DC; border-color: #FFFFFF40; }
    .mr-auth--reseller .mr-form-title em { color: #C58C91; }
    .mr-auth--reseller .mr-form-description,
    .mr-auth--reseller .mr-register-text,
    .mr-auth--reseller .mr-partner-link,
    .mr-auth--reseller .mr-form-footer,
    .mr-auth--reseller .mr-form-card .muted,
    .mr-auth--reseller .mr-form-card .help { color: #EAD0D2; }
    .mr-auth--reseller .mr-text-link,
    .mr-auth--reseller .mr-form-card .text-brand-700,
    .mr-auth--reseller .mr-form-card .text-emerald-700 { color: #F3E8DC !important; }
    .mr-auth--reseller .mr-text-link:hover { color: #EAD0D2 !important; }
    .mr-auth--reseller .mr-submit,
    .mr-auth--reseller .mr-form-card .btn-primary { background: #C58C91 !important; border-color: #C58C91 !important; color: #321422 !important; }
    .mr-auth--reseller .mr-submit:hover,
    .mr-auth--reseller .mr-form-card .btn-primary:hover { background: #EAD0D2 !important; border-color: #EAD0D2 !important; }
    .mr-auth--reseller .mr-divider { background: #FFFFFF30; }
    .mr-auth--reseller .mr-field-error { color: #FFC4C9; }
    .mr-auth--reseller input.mr-input:focus,
    .mr-auth--reseller .mr-form-card .input:focus { border-color: #C58C91 !important; box-shadow: 0 0 0 3px #C58C9140 !important; }
    .mr-auth--reseller input.mr-input:-webkit-autofill:focus { -webkit-box-shadow: 0 0 0 1000px #FFFDFC inset, 0 0 0 3px #C58C9140 !important; }
    .mr-auth--reseller input.mr-input.is-invalid { border-color: #FCA5A5 !important; }
    .mr-auth--reseller .mr-form-panel a:focus-visible,
    .mr-auth--reseller .mr-form-panel button:focus-visible { outline-color: #F3E8DC; }
    .mr-auth--reseller .mr-brand-panel a:focus-visible { outline-color: #682D43; }
    @media (max-width: 900px) {
        .mr-auth--reseller .mr-mobile-logo { background: #F3E8DC; padding: 8px 12px; border-radius: 10px; }
        .mr-auth--reseller .mr-mobile-logo img { width: 125px; }
    }

</style>
@endif
@endpush

@section('body')

@php

    $tone = $tone ?? 'customer';

    $tag = [
        'customer' => 'Business Login',
        'reseller' => 'Partner Portal',
        'admin' => 'Administration',
    ][$tone] ?? 'Business Login';

    $bg = [
        'customer' => 'from-brand-700 to-brand-900',
        'reseller' => 'from-emerald-700 to-emerald-900',
        'admin' => 'from-slate-800 to-slate-950',
    ][$tone] ?? 'from-brand-700 to-brand-900';

@endphp


@if (in_array($tone, ['customer', 'reseller'], true))

<div class="mr-auth{{ $tone === 'reseller' ? ' mr-auth--reseller' : '' }}">

    {{-- LEFT BRAND PANEL --}}

    <aside class="mr-brand-panel">

        <a href="{{ route('home') }}"
           class="mr-brand-logo"
           aria-label="My Reviews Home">

            <img
                src="{{ asset('assets/home/images/my-reviews-logo.png') }}"
                alt="My Reviews"
            >

        </a>


        <div class="mr-brand-content">
            @if ($tone === 'reseller')
                <div class="mr-eyebrow"><span class="mr-spark" aria-hidden="true">&#10022;</span> The partner program</div>
                <h2 class="mr-brand-title">Grow together.<br><em>Succeed together.</em></h2>
                <p class="mr-brand-description">Empower businesses with meaningful customer feedback and unlock new opportunities with the My Reviews Partner Program.</p>
                <div class="mr-visual" aria-hidden="true">
                    <span class="mr-decoration-star">&#10022;</span>
                    <div class="mr-review-card">
                        <div class="mr-review-head">
                            <div class="mr-review-avatar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18M10 13v2h4v-2"/></svg>
                            </div>
                            <div><strong>Partner program</strong><small>Your growth journey</small></div>
                        </div>
                        <ul class="mr-partner-benefits">
                            <li><span>&#10003;</span> Connect with businesses</li>
                            <li><span>&#10003;</span> Build lasting relationships</li>
                            <li><span>&#10003;</span> Unlock new opportunities</li>
                        </ul>
                        <div class="mr-review-bottom"><span>&#10022;</span> Your growth partner</div>
                    </div>
                    <div class="mr-ai-badge"><span>&#10022;</span> Better. Together.</div>
                </div>
            @else


            <div class="mr-eyebrow">

                <span class="mr-spark" aria-hidden="true">
                    &#10022;
                </span>

                Your reputation. Reimagined.

            </div>


            <h2 class="mr-brand-title">

                Real experiences.<br>

                <em>Meaningful reviews.</em>

            </h2>


            <p class="mr-brand-description">

                Turn genuine customer experiences into meaningful
                feedback. Listen better, build trust and grow your
                business with My Reviews.

            </p>


            {{-- DECORATIVE REVIEW CARD --}}

            <div class="mr-visual" aria-hidden="true">

                <span class="mr-decoration-star">
                    &#10022;
                </span>


                <div class="mr-review-card">

                    <div class="mr-review-head">

                        <div class="mr-review-avatar">

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round">

                                <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8
                                8.5 8.5 0 0 1-7.6 4.7
                                8.4 8.4 0 0 1-3.8-.9L3 21
                                l1.9-5.7a8.4 8.4 0 0 1-.9-3.8
                                8.5 8.5 0 0 1 4.7-7.6
                                8.4 8.4 0 0 1 3.8-.9h.5
                                a8.5 8.5 0 0 1 8 8z"/>

                                <path d="M8 12h8M8 8h5"/>

                            </svg>

                        </div>


                        <div>

                            <strong>
                                Customer experience
                            </strong>

                            <small>
                                Example feedback
                            </small>

                        </div>

                    </div>


                    <div class="mr-review-stars">

                        &#9733;&#9733;&#9733;&#9733;&#9733;

                    </div>


                    <p class="mr-review-text">

                        &ldquo;A wonderful experience and very
                        helpful service.&rdquo;

                    </p>


                    <div class="mr-review-bottom">

                        <span>&#10022;</span>

                        AI-assisted review draft

                    </div>

                </div>


                <div class="mr-ai-badge">

                    <span>&#10022;</span>

                    Real feedback. Real growth.

                </div>

            </div>

            @endif
        </div>


        <div class="mr-brand-footer">

            A product of Apollo Infotech<br>

            Made in Ahmedabad, India.

        </div>

    </aside>


    {{-- RIGHT FORM PANEL --}}

    <main class="mr-form-panel">

        <div class="mr-form-top">

            <a href="{{ route('home') }}"
               class="mr-mobile-logo"
               aria-label="My Reviews Home">

                <img
                    src="{{ asset('assets/home/images/my-reviews-logo.png') }}"
                    alt="My Reviews"
                >

            </a>


            <a href="{{ route('home') }}"
               class="mr-back-link">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <path d="m12 19-7-7 7-7"/>

                    <path d="M5 12h14"/>

                </svg>

                Back to website

            </a>

        </div>


        <div class="mr-form-center">

            <div class="mr-form-card">

                @include('layouts.partials.flash')

                @yield('content')

            </div>

        </div>


        <footer class="mr-form-footer">

            &copy; {{ date('Y') }} My Reviews.

            Powered By Apollo Infotech.

            <br>AI review generation will not be fetched by Google.

        </footer>

    </main>

</div>


@else


<div class="mr-auth mr-auth--{{ $tone }}">
    <header class="mr-auth-header">
        <a href="{{ route('home') }}" class="mr-auth-logo" aria-label="My Reviews Home">
            <img src="{{ asset('assets/home/images/my-reviews-logo.png') }}" alt="My Reviews">
        </a>
        <a href="{{ route('home') }}" class="mr-back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
            Back to website
        </a>
    </header>
    <main class="mr-auth-main">
        <div class="mr-auth-shell">
            <div class="mr-auth-card mr-form-card">
                <div class="mr-auth-emblem" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM9 12l2 2 4-4"/></svg>
                </div>
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </div>
    </main>
    <footer class="mr-auth-footer">&copy; {{ date('Y') }} My Reviews. Powered By Apollo Infotech. &middot; {{ $tag }}<br>AI review generation will not be fetched by Google.</footer>
</div>

@endif

@endsection