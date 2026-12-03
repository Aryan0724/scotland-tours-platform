<style>
/* ==========================================================================
   Scotland Tours Executive Admin Console - Modern Luxury Theme
   ========================================================================== */

/* Font & Base Polish */
body, .fi-body {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
    letter-spacing: -0.01em;
}

/* Logo Sizing Safeguards Everywhere (Sidebar, Topbar, Login Page) */
.fi-logo {
    display: flex !important;
    align-items: center !important;
    max-height: 42px !important;
    overflow: hidden !important;
}

.fi-logo svg,
.fi-simple-header .fi-logo svg,
.fi-sidebar-header .fi-logo svg,
.fi-topbar .fi-logo svg {
    max-width: 24px !important;
    max-height: 24px !important;
    width: 20px !important;
    height: 20px !important;
    display: block !important;
}

.fi-simple-header {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    margin-bottom: 20px !important;
}

.fi-simple-header .fi-logo {
    justify-content: center !important;
    margin: 0 auto 12px auto !important;
}

/* Sidebar Refinements */
.fi-sidebar {
    background-color: #FAFCFB !important;
    border-right: 1px solid #E6EEE9 !important;
    box-shadow: 2px 0 16px rgba(18, 38, 28, 0.02) !important;
}

.fi-sidebar-header {
    border-bottom: 1px solid #EBF1ED !important;
    padding-block: 14px !important;
    background: #FAFCFB !important;
}

.fi-sidebar-group-label {
    font-size: 0.68rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.12em !important;
    text-transform: uppercase !important;
    color: #6A7C73 !important;
    padding-inline: 12px !important;
}

.fi-sidebar-item {
    margin-block: 2px !important;
}

.fi-sidebar-item-btn {
    border-radius: 9px !important;
    transition: all 0.18s cubic-bezier(0.2, 0.8, 0.2, 1) !important;
    font-weight: 500 !important;
    font-size: 0.86rem !important;
    padding-inline: 12px !important;
    padding-block: 7px !important;
}

.fi-sidebar-item-btn:hover {
    background-color: #EEF4F0 !important;
    color: #1E4A3B !important;
    transform: translateX(2px) !important;
}

.fi-sidebar-item-active .fi-sidebar-item-btn,
.fi-sidebar-item-btn.fi-active {
    background: linear-gradient(135deg, #1E4A3B 0%, #163A2E 100%) !important;
    color: #FFFFFF !important;
    font-weight: 600 !important;
    box-shadow: 0 3px 10px rgba(30, 74, 59, 0.22) !important;
}

.fi-sidebar-item-active .fi-sidebar-item-btn svg,
.fi-sidebar-item-btn.fi-active svg {
    color: #FFFFFF !important;
}

.fi-sidebar-item-badge {
    border-radius: 10px !important;
    font-size: 0.66rem !important;
    font-weight: 700 !important;
    padding: 1px 7px !important;
    letter-spacing: 0.02em !important;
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
    background-color: #0E1A14 !important;
    border-right-color: rgba(255, 255, 255, 0.08) !important;
}

.dark .fi-sidebar-header {
    background-color: #0E1A14 !important;
    border-bottom-color: rgba(255, 255, 255, 0.08) !important;
}

.dark .fi-sidebar-item-btn:hover {
    background-color: rgba(255, 255, 255, 0.06) !important;
    color: #FFFFFF !important;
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
</style>
