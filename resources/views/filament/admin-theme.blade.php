<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<style>
/* ==========================================================================
   Scotland Tours Executive Admin Console - Modern Luxury Theme
   ========================================================================== */

/* Font & Base Polish */
body, .fi-body {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
    letter-spacing: -0.01em;
}

/* Logo Sizing & Brand Lockup Safeguards Everywhere (Sidebar, Topbar, Login Page) */
.fi-logo {
    display: flex !important;
    align-items: center !important;
    max-height: 44px !important;
    overflow: hidden !important;
}

.fi-logo svg,
.fi-simple-header .fi-logo svg,
.fi-sidebar-header .fi-logo svg,
.fi-topbar .fi-logo svg {
    max-width: 22px !important;
    max-height: 22px !important;
    width: 20px !important;
    height: 20px !important;
    display: block !important;
}

.st-brand-lockup {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 38px;
    max-height: 38px;
    text-decoration: none;
    overflow: hidden;
}

.st-brand-img-wrap {
    display: inline-flex;
    align-items: center;
    max-height: 36px;
    border-radius: 7px;
    transition: background-color 0.2s ease;
}

.fi-logo img.st-brand-img {
    height: 30px !important;
    width: auto !important;
    max-width: 170px !important;
    object-fit: contain !important;
    display: block !important;
}

.st-brand-mark {
    width: 34px;
    height: 34px;
    min-width: 34px;
    border-radius: 50%;
    background: #EEF4F0;
    border: 1px solid #C8D9CF;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1E4A3B;
    flex-shrink: 0;
}

.st-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.12;
    justify-content: center;
    min-width: 0;
}

.st-brand-name {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 0.90rem;
    font-weight: 700;
    color: #16212A;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.st-brand-sub {
    font-size: 0.58rem;
    font-weight: 700;
    color: #1E4A3B;
    text-transform: uppercase;
    letter-spacing: 0.13em;
    margin-top: 2px;
    white-space: nowrap;
}

.fi-simple-layout {
    background-color: #F3F7F4 !important;
    background-image:
        radial-gradient(circle at 15% 15%, rgba(30, 74, 59, 0.08) 0%, transparent 45%),
        radial-gradient(circle at 85% 85%, rgba(212, 175, 55, 0.08) 0%, transparent 42%) !important;
    min-height: 100vh !important;
}

.fi-simple-main-ctn {
    padding: 28px 16px !important;
}

.fi-simple-main {
    background-color: #FFFFFF !important;
    border: 1px solid #DCE7E0 !important;
    border-top: 3px solid #184233 !important;
    border-radius: 18px !important;
    box-shadow: 0 20px 50px -18px rgba(18, 38, 28, 0.16), 0 4px 14px rgba(18, 38, 28, 0.05) !important;
    padding: 32px 28px 26px !important;
    max-width: 28rem !important;
}

.fi-simple-header {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    margin-bottom: 10px !important;
}

.fi-simple-header .fi-logo {
    justify-content: center !important;
    margin: 0 auto 14px auto !important;
}

.fi-simple-header-heading {
    font-family: 'Playfair Display', Georgia, serif !important;
    font-size: 1.55rem !important;
    font-weight: 700 !important;
    letter-spacing: -0.01em !important;
    color: #16212A !important;
}

.st-auth-intro {
    text-align: center;
    margin: 2px 0 18px;
}

.st-auth-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 9999px;
    background: #EEF4F0;
    border: 1px solid #D3E2D9;
    color: #184233;
    font-size: 0.70rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.st-auth-sub {
    margin: 0;
    font-size: 0.84rem;
    line-height: 1.45;
    color: #55675E;
}

.fi-simple-main .fi-input-wrp {
    border-radius: 10px !important;
    min-height: 44px !important;
    background-color: #FAFDFB !important;
    border-color: #D2DFD7 !important;
    transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease !important;
}

.fi-simple-main .fi-input-wrp:focus-within {
    background-color: #FFFFFF !important;
    border-color: #184233 !important;
    box-shadow: 0 0 0 3px rgba(24, 66, 51, 0.12) !important;
}

.fi-simple-main .fi-btn {
    border-radius: 10px !important;
    min-height: 44px !important;
    font-weight: 600 !important;
    letter-spacing: 0.01em !important;
    box-shadow: 0 4px 14px rgba(24, 66, 51, 0.22) !important;
}

.st-auth-footer {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #E8EFEA;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    text-align: center;
}

.st-auth-security {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: #62756B;
}

.st-auth-back {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.80rem;
    font-weight: 600;
    color: #184233;
    text-decoration: none;
    transition: color 0.15s ease;
}

.st-auth-back:hover {
    color: #0F2B20;
    text-decoration: underline;
}

/* Sidebar Refinements (Light Mode) */
.fi-sidebar {
    background-color: #F7FAF8 !important;
    border-right: 1px solid #E2EBE5 !important;
    box-shadow: 2px 0 18px rgba(18, 38, 28, 0.03) !important;
}

.fi-sidebar-header {
    border-bottom: 1px solid #E5EEE8 !important;
    padding-block: 14px !important;
    padding-inline: 16px !important;
    background: #F7FAF8 !important;
}

.fi-sidebar-nav {
    padding-inline: 10px !important;
    padding-top: 10px !important;
}

.fi-sidebar-group + .fi-sidebar-group {
    margin-top: 10px !important;
    padding-top: 10px !important;
    border-top: 1px solid #E8EFEA !important;
}

.fi-sidebar-group-label {
    font-size: 0.66rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.12em !important;
    text-transform: uppercase !important;
    color: #62776C !important;
    padding-inline: 12px !important;
}

.fi-sidebar-item {
    margin-block: 2px !important;
}

.fi-sidebar-item-btn {
    border-radius: 10px !important;
    transition: background-color 0.16s ease, color 0.16s ease, transform 0.16s ease !important;
    font-weight: 500 !important;
    font-size: 0.86rem !important;
    color: #2B3A33 !important;
    padding-inline: 12px !important;
    padding-block: 8px !important;
    gap: 10px !important;
}

.fi-sidebar-item-btn svg {
    color: #5C7266 !important;
    transition: color 0.16s ease !important;
}

.fi-sidebar-item-btn:hover {
    background-color: #E9F1EC !important;
    color: #163A2E !important;
    transform: translateX(2px) !important;
}

.fi-sidebar-item-btn:hover svg {
    color: #1E4A3B !important;
}

.fi-sidebar-item-active .fi-sidebar-item-btn,
.fi-sidebar-item-btn.fi-active {
    background: #184233 !important;
    color: #FFFFFF !important;
    font-weight: 600 !important;
    box-shadow: 0 3px 10px rgba(20, 61, 43, 0.20) !important;
}

.fi-sidebar-item-active .fi-sidebar-item-btn svg,
.fi-sidebar-item-btn.fi-active svg {
    color: #D4AF37 !important;
}

.fi-sidebar-item-badge {
    border-radius: 9999px !important;
    font-size: 0.66rem !important;
    font-weight: 700 !important;
    padding: 2px 8px !important;
    letter-spacing: 0.02em !important;
}

/* Sidebar Status Footer Card */
.st-sidebar-status {
    padding: 10px 12px;
    margin: 8px 10px 12px;
    border-radius: 11px;
    background: #EDF4F0;
    border: 1px solid #D4E2DA;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    box-shadow: 0 1px 3px rgba(22, 33, 42, 0.04);
    overflow: hidden;
}

.st-sidebar-status-left {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
}

.st-sidebar-status-dot {
    position: relative;
    display: flex;
    width: 8px;
    height: 8px;
    flex-shrink: 0;
}

.st-sidebar-status-dot-ring {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: #1B7A53;
    opacity: 0.45;
}

.st-sidebar-status-dot-core {
    position: relative;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #1B7A53;
    display: inline-block;
}

.st-sidebar-status-copy {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
    min-width: 0;
}

.st-sidebar-status-title {
    font-size: 0.68rem;
    font-weight: 700;
    color: #16212A;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
}

.st-sidebar-status-sub {
    font-size: 0.60rem;
    color: #55675E;
    white-space: nowrap;
}

.st-sidebar-status-pill {
    font-size: 0.60rem;
    font-family: ui-monospace, monospace;
    font-weight: 800;
    color: #1E4A3B;
    background: #FFFFFF;
    padding: 2px 7px;
    border-radius: 5px;
    border: 1px solid #C8D7CE;
    letter-spacing: 0.05em;
    flex-shrink: 0;
}

/* Topbar Refinement */
.fi-topbar {
    background: rgba(255, 255, 255, 0.92) !important;
    backdrop-filter: blur(16px) !important;
    -webkit-backdrop-filter: blur(16px) !important;
    border-bottom: 1px solid #E6ECE8 !important;
}

/* Topbar Global Search - Seamless Pill */
.fi-global-search-field {
    max-width: 380px !important;
}

.fi-global-search-field .fi-input-wrp {
    border-radius: 9999px !important;
    background-color: #F3F6F4 !important;
    border: 1px solid #D5E1DA !important;
    box-shadow: none !important;
    transition: all 0.2s ease !important;
    overflow: hidden !important;
    display: flex !important;
    align-items: center !important;
}

.fi-global-search-field .fi-input-wrp:hover {
    background-color: #EEF4F0 !important;
    border-color: #BACBC0 !important;
}

.fi-global-search-field .fi-input-wrp:focus-within {
    background-color: #FFFFFF !important;
    border-color: #1E4A3B !important;
    box-shadow: 0 0 0 3px rgba(30, 74, 59, 0.12) !important;
}

.fi-global-search-field .fi-input-wrp-prefix {
    padding-left: 12px !important;
    padding-right: 4px !important;
    color: #6C8276 !important;
}

.fi-global-search-field .fi-input-wrp-prefix svg {
    width: 17px !important;
    height: 17px !important;
    color: #6C8276 !important;
}

.fi-global-search-field input.fi-input,
.fi-global-search-field input {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    outline: none !important;
    border-radius: 0 !important;
    padding: 6px 12px 6px 4px !important;
    font-size: 0.84rem !important;
    color: #16212A !important;
    min-height: auto !important;
}

.fi-global-search-field input:focus {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    outline: none !important;
}

.fi-global-search-field .fi-input-wrp-suffix {
    padding-right: 10px !important;
}

.fi-global-search-field kbd {
    background: #E8EFEA !important;
    border: 1px solid #CCD9D0 !important;
    color: #55675E !important;
    border-radius: 6px !important;
    font-size: 0.65rem !important;
    font-weight: 600 !important;
    padding: 2px 5px !important;
}

/* Main Dashboard Page Heading */
.fi-header-heading {
    font-family: 'Playfair Display', Georgia, serif !important;
    font-size: 1.65rem !important;
    font-weight: 700 !important;
    color: #16212A !important;
    letter-spacing: -0.01em !important;
}

/* Stat Cards (KPI Overview) */
.fi-wi-stats-overview-stat {
    border-radius: 14px !important;
    border: 1px solid #E3ECE6 !important;
    background: #FFFFFF !important;
    box-shadow: 0 1px 3px rgba(22, 33, 42, 0.02), 0 8px 24px -6px rgba(22, 33, 42, 0.04) !important;
    position: relative !important;
    overflow: hidden !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease !important;
}

.fi-wi-stats-overview-stat:hover {
    transform: translateY(-2px) !important;
    border-color: #CCD8D0 !important;
    box-shadow: 0 4px 12px rgba(22, 33, 42, 0.04), 0 16px 32px -8px rgba(22, 33, 42, 0.06) !important;
}

.fi-wi-stats-overview-stat::before {
    content: '' !important;
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    height: 3px !important;
    background: linear-gradient(90deg, #1E4A3B 0%, #2A6652 100%) !important;
}

.fi-wi-stats-overview-stat-label {
    font-size: 0.74rem !important;
    font-weight: 600 !important;
    letter-spacing: 0.04em !important;
    text-transform: uppercase !important;
    color: #55675E !important;
}

.fi-wi-stats-overview-stat-value {
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
    font-size: 1.85rem !important;
    font-weight: 800 !important;
    color: #16212A !important;
    letter-spacing: -0.02em !important;
    line-height: 1.1 !important;
    margin-block: 6px !important;
}

.fi-wi-stats-overview-stat-description {
    font-size: 0.76rem !important;
    font-weight: 500 !important;
}

/* Filament Sections & Widget Cards */
.fi-section {
    border-radius: 14px !important;
    border: 1px solid #E3ECE6 !important;
    background: #FFFFFF !important;
    box-shadow: 0 1px 3px rgba(22, 33, 42, 0.02), 0 8px 24px -6px rgba(22, 33, 42, 0.04) !important;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease !important;
}

.fi-section-header-heading {
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
    font-size: 0.95rem !important;
    font-weight: 700 !important;
    color: #16212A !important;
    letter-spacing: -0.01em !important;
}

/* Clean Chart Widget Container (avoid nested card look) */
.fi-wi-chart {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
}

/* Table Widgets */
.fi-ta-ctn {
    border-radius: 14px !important;
    border: 1px solid #E3ECE6 !important;
    background: #FFFFFF !important;
    box-shadow: 0 1px 3px rgba(22, 33, 42, 0.02), 0 8px 24px -6px rgba(22, 33, 42, 0.04) !important;
    overflow: hidden !important;
}

.fi-ta-header {
    border-bottom: 1px solid #EAEFEA !important;
    padding: 14px 20px !important;
}

.fi-ta-header-heading {
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
    font-size: 0.95rem !important;
    font-weight: 700 !important;
    color: #16212A !important;
    letter-spacing: -0.01em !important;
}

.fi-ta-header-cell {
    background-color: #F8FAF9 !important;
    font-size: 0.70rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.08em !important;
    text-transform: uppercase !important;
    color: #55675E !important;
    padding-block: 10px !important;
}

.fi-ta-row {
    transition: background-color 0.15s ease !important;
}

.fi-ta-row:hover {
    background-color: #F8FAF9 !important;
}

.fi-badge {
    border-radius: 8px !important;
    font-weight: 600 !important;
    font-size: 0.70rem !important;
    letter-spacing: 0.02em !important;
}

/* Dark Mode Harmonization */
.dark .fi-sidebar {
    background-color: #0B1712 !important;
    border-right-color: rgba(255, 255, 255, 0.08) !important;
    box-shadow: 2px 0 24px rgba(0, 0, 0, 0.35) !important;
}

.dark .fi-sidebar-header {
    background-color: #0B1712 !important;
    border-bottom-color: rgba(255, 255, 255, 0.08) !important;
}

.dark .st-brand-img-wrap {
    background: rgba(255, 255, 255, 0.94);
    padding: 4px 10px;
}

.dark .st-brand-mark {
    background: #142B21;
    border-color: rgba(212, 175, 55, 0.42);
    color: #D4AF37;
}

.dark .st-brand-name {
    color: #F4F7F5;
}

.dark .st-brand-sub {
    color: #D4AF37;
}

.dark .fi-sidebar-group + .fi-sidebar-group {
    border-top-color: rgba(255, 255, 255, 0.07) !important;
}

.dark .fi-sidebar-group-label {
    color: #8EA699 !important;
}

.dark .fi-sidebar-item-btn {
    color: #D2DFD7 !important;
}

.dark .fi-sidebar-item-btn svg {
    color: #849E90 !important;
}

.dark .fi-sidebar-item-btn:hover {
    background-color: rgba(255, 255, 255, 0.07) !important;
    color: #FFFFFF !important;
}

.dark .fi-sidebar-item-btn:hover svg {
    color: #D4AF37 !important;
}

.dark .fi-sidebar-item-active .fi-sidebar-item-btn,
.dark .fi-sidebar-item-btn.fi-active {
    background: #194433 !important;
    color: #FFFFFF !important;
    box-shadow: inset 0 0 0 1px rgba(212, 175, 55, 0.32), 0 4px 12px rgba(0, 0, 0, 0.25) !important;
}

.dark .fi-sidebar-item-active .fi-sidebar-item-btn svg,
.dark .fi-sidebar-item-btn.fi-active svg {
    color: #D4AF37 !important;
}

.dark .st-sidebar-status {
    background: #12241C;
    border-color: rgba(255, 255, 255, 0.10);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.22);
}

.dark .st-sidebar-status-dot-ring,
.dark .st-sidebar-status-dot-core {
    background: #34D399;
}

.dark .st-sidebar-status-title {
    color: #F2F6F4;
}

.dark .st-sidebar-status-sub {
    color: #97ADA1;
}

.dark .st-sidebar-status-pill {
    color: #6EE7B7;
    background: rgba(52, 211, 153, 0.12);
    border-color: rgba(52, 211, 153, 0.28);
}

.dark .fi-topbar {
    background: rgba(14, 26, 20, 0.92) !important;
    border-bottom-color: rgba(255, 255, 255, 0.08) !important;
}

.dark .fi-global-search-field .fi-input-wrp {
    background-color: #14241C !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
}

.dark .fi-global-search-field .fi-input-wrp:hover {
    background-color: #182C22 !important;
    border-color: rgba(255, 255, 255, 0.20) !important;
}

.dark .fi-global-search-field .fi-input-wrp:focus-within {
    background-color: #122119 !important;
    border-color: #2F6B57 !important;
    box-shadow: 0 0 0 3px rgba(47, 107, 87, 0.25) !important;
}

.dark .fi-global-search-field input.fi-input,
.dark .fi-global-search-field input {
    color: #FFFFFF !important;
}

.dark .fi-wi-stats-overview-stat,
.dark .fi-section,
.dark .fi-ta-ctn {
    background: #122119 !important;
    border-color: rgba(255, 255, 255, 0.08) !important;
}

.dark .fi-wi-stats-overview-stat-value,
.dark .fi-header-heading,
.dark .fi-section-header-heading,
.dark .fi-ta-header-heading {
    color: #FFFFFF !important;
}

.dark .fi-ta-header-cell {
    background-color: #0F1C16 !important;
    color: #9EB0A5 !important;
}

.dark .fi-ta-row:hover {
    background-color: rgba(255, 255, 255, 0.03) !important;
}

/* Dark Mode Auth / Login Screen */
.dark .fi-simple-layout {
    background-color: #07110D !important;
    background-image:
        radial-gradient(circle at 18% 12%, rgba(25, 68, 51, 0.35) 0%, transparent 48%),
        radial-gradient(circle at 82% 88%, rgba(212, 175, 55, 0.10) 0%, transparent 45%) !important;
}

.dark .fi-simple-main {
    background-color: #0D1B15 !important;
    border-color: rgba(255, 255, 255, 0.10) !important;
    border-top: 3px solid #D4AF37 !important;
    box-shadow: 0 24px 60px -16px rgba(0, 0, 0, 0.65) !important;
}

.dark .fi-simple-header-heading {
    color: #F5F7F5 !important;
}

.dark .st-auth-badge {
    background: rgba(212, 175, 55, 0.12);
    border-color: rgba(212, 175, 55, 0.32);
    color: #E6C768;
}

.dark .st-auth-sub {
    color: #9BB0A4;
}

.dark .fi-simple-main .fi-input-wrp {
    background-color: #13251D !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
}

.dark .fi-simple-main .fi-input-wrp:focus-within {
    background-color: #102019 !important;
    border-color: #2F7A5D !important;
    box-shadow: 0 0 0 3px rgba(47, 122, 93, 0.25) !important;
}

.dark .st-auth-footer {
    border-top-color: rgba(255, 255, 255, 0.08);
}

.dark .st-auth-security {
    color: #8BA195;
}

.dark .st-auth-back {
    color: #6EE7B7;
}

.dark .st-auth-back:hover {
    color: #A7F3D0;
}
</style>
