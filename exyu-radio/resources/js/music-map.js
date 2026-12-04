// Music map (Leaflet). Loaded on demand: Leaflet and the tile layer are fetched only after the visitor clicks "Show map".
export default function musicMap(points, tileUrl, attribution) {
    return {
        shown: false,
        async show() {
            this.shown = true;
            const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            await this.$nextTick();
            const map = L.map(this.$refs.map, { scrollWheelZoom: false });
            if (tileUrl) {
                L.tileLayer(tileUrl, { maxZoom: 18, attribution: attribution ? attribution.replace(/[<>]/g, '') : '' }).addTo(map);
            }
            const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const accent = getComputedStyle(document.documentElement).getPropertyValue('--c-accent').trim() || '#e8743b';
            const bounds = [];
            points.forEach((p) => {
                const links = (list) => list.map((x) => `<a href="${esc(x.url)}">${esc(x.name)}</a>`).join(', ');
                let html = `<strong>${esc(p.name)}</strong>`;
                if (p.artists.length) html += `<br>${links(p.artists)}`;
                if (p.festivals.length) html += `<br><em>${links(p.festivals)}</em>`;
                L.circleMarker([p.lat, p.lng], { radius: 6 + Math.min(10, p.artists.length + p.festivals.length), color: accent, weight: 2, fillOpacity: 0.55 })
                    .bindPopup(html).addTo(map);
                bounds.push([p.lat, p.lng]);
            });
            if (bounds.length === 1) map.setView(bounds[0], 8);
            else map.fitBounds(bounds, { padding: [30, 30] });
        },
    };
}
