(() => {
    const form = document.querySelector('[data-registration-form]');
    if (!form) return;

    const notice = document.querySelector('[data-registration-notice]');
    const locationButton = document.querySelector('[data-get-location]');
    const latitude = form.elements.latitude;
    const longitude = form.elements.longitude;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let map;
    let marker;

    const setPoint = (lat, lng) => {
        latitude.value = Number(lat).toFixed(6);
        longitude.value = Number(lng).toFixed(6);
        if (!map) return;
        if (marker) marker.setLatLng([lat, lng]);
        else marker = L.marker([lat, lng]).addTo(map);
    };

    if (window.L) {
        map = L.map(document.querySelector('[data-registration-map]')).setView([-2.1316, 106.1169], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
        map.on('click', (event) => setPoint(event.latlng.lat, event.latlng.lng));
    }

    locationButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            notice.textContent = 'Browser tidak mendukung fitur lokasi.';
            notice.hidden = false;
            return;
        }
        locationButton.disabled = true;
        navigator.geolocation.getCurrentPosition((position) => {
            setPoint(position.coords.latitude, position.coords.longitude);
            if (map) map.setView([position.coords.latitude, position.coords.longitude], 16);
            locationButton.disabled = false;
            notice.hidden = true;
        }, (error) => {
            notice.textContent = error.code === error.PERMISSION_DENIED
                ? 'Izin lokasi ditolak. Anda tetap dapat memilih titik dengan mengeklik peta.'
                : 'Lokasi tidak dapat diambil. Silakan pilih titik pada peta.';
            notice.hidden = false;
            locationButton.disabled = false;
        }, { enableHighAccuracy: true, timeout: 10000 });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(form).entries());
        try {
            const response = await fetch('api.php?action=submit_business', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrf,
                },
                body: JSON.stringify(body),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'Pengajuan tidak dapat dikirim.');
            notice.textContent = result.message;
            notice.classList.remove('is-error');
            notice.hidden = false;
            form.reset();
            if (marker && map) {
                map.removeLayer(marker);
                marker = null;
            }
        } catch (error) {
            notice.textContent = error.message;
            notice.classList.add('is-error');
            notice.hidden = false;
        }
    });
})();
