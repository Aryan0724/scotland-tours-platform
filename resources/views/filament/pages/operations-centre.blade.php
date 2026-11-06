<x-filament-panels::page>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        .ops { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; }
        @media (max-width: 1024px) { .ops { grid-template-columns: 1fr; } }
        .ops-map { height: calc(100vh - 220px); min-height: 420px; border-radius: 12px; border: 1px solid rgb(0 0 0 / .1); z-index: 0; }
        .ops-list { height: calc(100vh - 220px); min-height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; }
        .ops-card { border: 1px solid rgb(0 0 0 / .1); border-radius: 10px; padding: 10px 12px; background: white; cursor: pointer; }
        .dark .ops-card { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .1); }
        .ops-card:hover { border-color: rgb(0 0 0 / .3); }
        .ops-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; vertical-align: middle; }
        .ops-small { font-size: 12px; opacity: .75; }
        .ops-legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 13px; margin-bottom: 10px; align-items: center; }
        .ops-pin { width: 18px; height: 18px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 0 1px rgb(0 0 0 / .35); }
    </style>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
    <script>
        function operationsCentre(initial, echo) {
            return {
                drivers: initial,
                markers: {},
                map: null,
                live: false,
                updatedAt: new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
                labels: { on_job: 'On a job', next_job: 'Job coming up', available: 'Free', break: 'On a break', offline: 'Off duty', no_signal: 'No signal', no_app: 'Not using the app' },
                colours: { on_job: '#d97706', next_job: '#2563eb', available: '#16a34a', break: '#7c3aed', offline: '#6b7280', no_signal: '#dc2626', no_app: '#cbd5e1' },
                order: ['on_job', 'next_job', 'available', 'break', 'no_signal', 'offline', 'no_app'],

                start() {
                    this.map = L.map(this.$refs.map).setView([56.49, -4.2], 7); // Scotland
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    }).addTo(this.map);
                    this.drawAll(true);
                    setInterval(() => this.reload(), 20000);
                    setInterval(() => { this.drivers = [...this.drivers]; }, 15000); // refresh "seen x ago"
                    this.connect();
                },

                async reload() {
                    this.drivers = await this.$wire.snapshot();
                    this.drawAll(false);
                    this.stamp();
                },

                connect() {
                    if (!echo.enabled || typeof Echo === 'undefined') return;
                    const secure = location.protocol === 'https:';
                    const port = echo.port || (location.port ? Number(location.port) : (secure ? 443 : 80));
                    window.OpsEcho = new Echo({
                        broadcaster: 'reverb',
                        key: echo.key,
                        wsHost: echo.host || location.hostname,
                        wsPort: port,
                        wssPort: port,
                        forceTLS: secure,
                        enabledTransports: ['ws', 'wss'],
                        authEndpoint: '/broadcasting/auth',
                        auth: { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content } },
                    });
                    window.OpsEcho.connector.pusher.connection.bind('state_change', (s) => { this.live = s.current === 'connected'; });
                    window.OpsEcho.private('operations').listen('.driver.updated', (e) => this.apply(e));
                },

                apply(e) {
                    const d = this.drivers.find((x) => x.driver_id === e.driver_id);
                    if (!d) { this.reload(); return; }
                    Object.assign(d, { availability: e.availability, state: e.state, position: e.position, job: e.job, job_url: e.job ? `${location.origin}/admin/bookings/${e.job.id}` : null });
                    this.drivers = [...this.drivers];
                    this.draw(d);
                    this.stamp();
                },

                drawAll(fit) {
                    const seen = new Set();
                    this.drivers.forEach((d) => { this.draw(d); seen.add(d.driver_id); });
                    Object.keys(this.markers).forEach((id) => { if (!seen.has(Number(id))) { this.markers[id].remove(); delete this.markers[id]; } });
                    const points = this.drivers.filter((d) => d.position).map((d) => [d.position.lat, d.position.lng]);
                    if (fit && points.length) this.map.fitBounds(points, { padding: [40, 40], maxZoom: 13 });
                },

                draw(d) {
                    if (!d.position) { if (this.markers[d.driver_id]) { this.markers[d.driver_id].remove(); delete this.markers[d.driver_id]; } return; }
                    const icon = L.divIcon({ className: '', iconSize: [18, 18], html: `<div class="ops-pin" style="background:${this.colours[d.state]}"></div>` });
                    const popup = `<strong>${this.esc(d.name)}</strong><br>${this.esc(this.labels[d.state])}`
                        + (d.job ? `<br>${this.esc(d.job.reference)} · ${this.esc(d.job.status_label)}<br>${this.esc(d.job.pickup)}${d.job.dropoff ? ' → ' + this.esc(d.job.dropoff) : ''}` : '')
                        + `<br><small>Seen ${this.ago(d.position.at)}</small>`;
                    const m = this.markers[d.driver_id];
                    if (m) { m.setLatLng([d.position.lat, d.position.lng]).setIcon(icon).setPopupContent(popup); }
                    else { this.markers[d.driver_id] = L.marker([d.position.lat, d.position.lng], { icon, title: d.name }).bindPopup(popup).addTo(this.map); }
                },

                focus(d) {
                    if (!d.position) return;
                    this.map.setView([d.position.lat, d.position.lng], 14);
                    this.markers[d.driver_id]?.openPopup();
                },

                sorted() { return [...this.drivers].sort((a, b) => this.order.indexOf(a.state) - this.order.indexOf(b.state) || a.name.localeCompare(b.name)); },
                count(state) { return this.drivers.filter((d) => d.state === state).length; },
                stamp() { this.updatedAt = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); },
                ago(iso) {
                    const s = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000));
                    if (s < 60) return `${s}s ago`;
                    if (s < 3600) return `${Math.round(s / 60)} min ago`;
                    return `${Math.round(s / 3600)} h ago`;
                },
                esc(v) { return String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); },
            };
        }
    </script>

    <div
        wire:ignore
        x-data="operationsCentre(@js($this->snapshot()), @js($this->echoConfig()))"
        x-init="start()"
    >
        <div class="ops-legend">
            <template x-for="(label, key) in labels" :key="key">
                <span><span class="ops-dot" :style="`background:${colours[key]}`"></span><span x-text="label"></span> (<span x-text="count(key)"></span>)</span>
            </template>
            <span class="ops-small" style="margin-left:auto">
                <span x-text="live ? 'Live' : 'Updating every 20 seconds'"></span> · last update <span x-text="updatedAt"></span>
            </span>
        </div>

        <div class="ops">
            <div x-ref="map" class="ops-map"></div>
            <div class="ops-list">
                <template x-for="d in sorted()" :key="d.driver_id">
                    <div class="ops-card" @click="focus(d)">
                        <div style="display:flex;justify-content:space-between;gap:8px">
                            <strong><span class="ops-dot" :style="`background:${colours[d.state]}`"></span><span x-text="d.name"></span></strong>
                            <span class="ops-small" x-text="labels[d.state]"></span>
                        </div>
                        <div class="ops-small" x-text="[d.vehicle, d.phone].filter(Boolean).join(' · ')"></div>
                        <template x-if="d.job">
                            <div style="margin-top:6px;font-size:13px">
                                <a :href="d.job_url" @click.stop class="text-primary-600" style="font-weight:600" x-text="d.job.reference"></a>
                                <span x-text="' · ' + d.job.status_label + ' · ' + d.job.pickup_at"></span>
                                <div class="ops-small" x-text="d.job.pickup + (d.job.dropoff ? ' → ' + d.job.dropoff : '')"></div>
                            </div>
                        </template>
                        <div class="ops-small" style="margin-top:4px">
                            <span x-text="d.position ? 'Seen ' + ago(d.position.at) : 'No position yet'"></span>
                            <span x-show="d.position && d.position.speed_mph !== null" x-text="' · ' + (d.position ? d.position.speed_mph : '') + ' mph'"></span>
                            <span x-text="' · ' + d.jobs_today + ' jobs today'"></span>
                            · <a :href="d.url" @click.stop class="text-primary-600">Driver</a>
                        </div>
                    </div>
                </template>
                <p class="ops-small" x-show="drivers.length === 0">No active drivers.</p>
            </div>
        </div>
    </div>

</x-filament-panels::page>
