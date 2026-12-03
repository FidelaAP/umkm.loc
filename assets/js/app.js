(() => {
    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarClose = document.querySelector('[data-sidebar-close]');
    const setSidebarOpen = (isOpen) => {
        if (!sidebar || !sidebarToggle) return;
        sidebar.classList.toggle('is-open', isOpen);
        sidebarClose.classList.toggle('is-open', isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    };
    if (sidebar && sidebarToggle && sidebarClose) {
        sidebarToggle.addEventListener('click', () => {
            setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
        });
        sidebarClose.addEventListener('click', () => setSidebarOpen(false));
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setSidebarOpen(false)));
    }

    const explorer = document.querySelector('[data-map-explorer]');
    if (!explorer) return;

    const search = explorer.querySelector('[data-search]');
    const categoryFilter = explorer.querySelector('[data-category-filter]');
    const list = explorer.querySelector('[data-business-list]');
    const resultCount = explorer.querySelector('[data-result-count]');
    const resultTotal = explorer.querySelector('[data-result-total]');
    const mapElement = explorer.querySelector('[data-map]');
    let map;
    let markers = new Map();
    let markerCluster;
    let debounce;
    let requestId = 0;
    let nearestLocation = null;
    const center = [-2.1316, 106.1169];
    const categoryButtons = explorer.querySelector('[data-category-buttons]');
    const nearestButton = explorer.querySelector('[data-nearest]');

    const message = (text, isError = false) => {
        if (resultCount) {
            resultCount.textContent = text;
            resultCount.classList.toggle('is-error', isError);
        }
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[character]);

    const coordinateText = (value) => {
        const number = Number(value);
        return Number.isFinite(number) ? number.toFixed(6) : '—';
    };

    const whatsappUrl = (contact, businessName) => {
        let phone = String(contact || '').replace(/\D/g, '');
        if (phone.startsWith('08')) phone = `628${phone.slice(2)}`;
        if (!phone || phone.length < 10) return '';
        return `https://wa.me/${phone}?text=${encodeURIComponent(`Halo, saya ingin bertanya tentang ${businessName}.`)}`;
    };

    const verificationLabel = (status) => status === 'Terverifikasi'
        ? '<span class="verification-badge verified">Terverifikasi Lapangan</span>'
        : '<span class="verification-badge pending">Menunggu Verifikasi</span>';

    const distanceLabel = (business) => Number.isFinite(Number(business.distance_meters))
        ? `${(Number(business.distance_meters) / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} km dari lokasi Anda`
        : '';

    const popupContent = (business) => {
        const popup = document.createElement('div');
        popup.className = 'map-popup';
        const title = document.createElement('strong');
        title.textContent = business.nama_usaha;
        const category = document.createElement('span');
        category.textContent = business.nama_kategori;
        const owner = document.createElement('span');
        owner.textContent = `Pemilik: ${business.nama_pemilik}`;
        const coordinates = document.createElement('small');
        coordinates.textContent = `${coordinateText(business.latitude)}, ${coordinateText(business.longitude)}`;
        const priceHours = document.createElement('span');
        priceHours.textContent = `${business.rentang_harga || 'Harga belum dicantumkan'} · ${business.jam_buka || 'Jam belum dicantumkan'}`;
        const status = document.createElement('span');
        status.className = `verification-badge ${business.status_verifikasi === 'Terverifikasi' ? 'verified' : 'pending'}`;
        status.textContent = business.status_verifikasi === 'Terverifikasi' ? 'Terverifikasi Lapangan' : 'Menunggu Verifikasi';
        popup.append(title, category, owner, priceHours, status, coordinates);
        const distance = distanceLabel(business);
        if (distance) {
            const distanceNode = document.createElement('small');
            distanceNode.textContent = distance;
            popup.append(distanceNode);
        }
        const url = whatsappUrl(business.kontak, business.nama_usaha);
        if (url) {
            const contact = document.createElement('a');
            contact.href = url;
            contact.target = '_blank';
            contact.rel = 'noopener noreferrer';
            contact.textContent = 'Chat WhatsApp';
            popup.append(contact);
        }
        return popup;
    };

    const cardMarkup = (business) => `
        <article class="business-card" data-business-id="${Number(business.id_umkm)}">
            <div class="business-card-top"><span class="category-pill">${escapeHtml(business.nama_kategori)}</span>${verificationLabel(business.status_verifikasi)}</div>
            <h3>${escapeHtml(business.nama_usaha)}</h3>
            <p class="business-owner"><span aria-hidden="true">♧</span> ${escapeHtml(business.nama_pemilik)}</p>
            ${business.alamat ? `<p class="business-address">${escapeHtml(business.alamat)}</p>` : ''}
            <p class="business-details">${escapeHtml(business.rentang_harga || 'Harga belum dicantumkan')} · ${escapeHtml(business.jam_buka || 'Jam belum dicantumkan')}</p>
            ${distanceLabel(business) ? `<p class="business-distance">${escapeHtml(distanceLabel(business))}</p>` : ''}
            <div class="business-card-bottom"><span>${coordinateText(business.latitude)}, ${coordinateText(business.longitude)}</span><button type="button" class="locate-button" data-locate="${Number(business.id_umkm)}" aria-label="Tampilkan ${escapeHtml(business.nama_usaha)} pada peta">Lihat di peta ↗</button></div>
            ${whatsappUrl(business.kontak, business.nama_usaha) ? `<a class="whatsapp-link" href="${escapeHtml(whatsappUrl(business.kontak, business.nama_usaha))}" target="_blank" rel="noopener noreferrer">Chat WhatsApp ↗</a>` : ''}
        </article>`;

    const loadCategories = async () => {
        const response = await fetch('api.php?action=categories', { headers: { Accept: 'application/json' } });
        const categories = await response.json();
        if (!response.ok) throw new Error(categories.error || 'Kategori tidak dapat dimuat.');
        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.label;
            categoryFilter.append(option);
        });
        if (categoryButtons) {
            categoryButtons.innerHTML = [
                '<button type="button" class="category-filter-chip is-active" data-category-chip="" aria-pressed="true">Semua</button>',
                ...categories.map((category) => `<button type="button" class="category-filter-chip" data-category-chip="${Number(category.id)}" aria-pressed="false">${escapeHtml(category.label)}</button>`),
            ].join('');
        }
    };

    const renderMap = (businesses) => {
        if (!mapElement) return;
        if (!window.L) {
            mapElement.innerHTML = '<div class="map-error">Peta tidak dapat dimuat. Pastikan koneksi internet tersedia.</div>';
            return;
        }
        if (!map) {
            map = L.map(mapElement, { scrollWheelZoom: false }).setView(center, 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);
        }
        if (markerCluster) {
            markerCluster.clearLayers();
            map.removeLayer(markerCluster);
        }
        markers = new Map();
        markerCluster = window.L.markerClusterGroup
            ? L.markerClusterGroup({ chunkedLoading: true, showCoverageOnHover: false })
            : null;
        const bounds = [];
        businesses.forEach((business) => {
            const latitude = Number(business.latitude);
            const longitude = Number(business.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
            const marker = L.marker([latitude, longitude]).bindPopup(popupContent(business));
            if (markerCluster) markerCluster.addLayer(marker);
            else marker.addTo(map);
            markers.set(Number(business.id_umkm), marker);
            bounds.push([latitude, longitude]);
        });
        if (markerCluster) map.addLayer(markerCluster);
        if (bounds.length > 1) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
        else if (bounds.length === 1) map.setView(bounds[0], 15);
        else map.setView(center, 13);
        window.setTimeout(() => map.invalidateSize(), 50);
    };

    const refresh = async () => {
        const thisRequest = ++requestId;
        message('Memuat lokasi…');
        const params = new URLSearchParams();
        if (search.value.trim()) params.set('search', search.value.trim());
        if (categoryFilter.value) params.set('category', categoryFilter.value);
        const action = nearestLocation ? 'nearest' : 'businesses';
        if (nearestLocation) {
            params.set('latitude', String(nearestLocation.latitude));
            params.set('longitude', String(nearestLocation.longitude));
        }
        try {
            const response = await fetch(`api.php?action=${action}&${params.toString()}`, { headers: { Accept: 'application/json' } });
            const businesses = await response.json();
            if (!response.ok) throw new Error(businesses.error || 'Daftar UMKM tidak dapat dimuat.');
            if (thisRequest !== requestId) return;
            list.innerHTML = businesses.length
                ? businesses.map(cardMarkup).join('')
                : '<div class="empty-state"><span>⌖</span><strong>Belum ada usaha yang cocok.</strong><p>Coba ubah kata pencarian atau filter kategori.</p></div>';
            const countLabel = `${businesses.length} ${businesses.length === 1 ? 'usaha ditemukan' : 'usaha ditemukan'}`;
            message(countLabel);
            if (resultTotal) resultTotal.textContent = String(businesses.length);
            renderMap(businesses);
        } catch (error) {
            if (thisRequest !== requestId) return;
            list.innerHTML = `<div class="empty-state error-state">${escapeHtml(error.message)}</div>`;
            message('Gagal memuat data', true);
            if (resultTotal) resultTotal.textContent = '—';
        }
    };

    search.addEventListener('input', () => {
        window.clearTimeout(debounce);
        debounce = window.setTimeout(refresh, 250);
    });
    categoryFilter.addEventListener('change', () => {
        if (categoryButtons) {
            categoryButtons.querySelectorAll('[data-category-chip]').forEach((chip) => {
                const active = chip.dataset.categoryChip === categoryFilter.value;
                chip.classList.toggle('is-active', active);
                chip.setAttribute('aria-pressed', String(active));
            });
        }
        refresh();
    });
    if (categoryButtons) {
        categoryButtons.addEventListener('click', (event) => {
            const button = event.target.closest('[data-category-chip]');
            if (!button) return;
            categoryFilter.value = button.dataset.categoryChip;
            categoryButtons.querySelectorAll('[data-category-chip]').forEach((chip) => {
                const active = chip === button;
                chip.classList.toggle('is-active', active);
                chip.setAttribute('aria-pressed', String(active));
            });
            refresh();
        });
    }
    if (nearestButton) {
        nearestButton.addEventListener('click', () => {
            if (nearestLocation) {
                nearestLocation = null;
                nearestButton.textContent = '⌖ Cari kuliner terdekat';
                refresh();
                return;
            }
            if (!navigator.geolocation) {
                message('Browser tidak mendukung lokasi GPS', true);
                return;
            }
            nearestButton.disabled = true;
            nearestButton.textContent = 'Mengambil lokasi…';
            navigator.geolocation.getCurrentPosition((position) => {
                nearestLocation = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                };
                nearestButton.disabled = false;
                nearestButton.textContent = 'Urutkan biasa';
                refresh();
            }, (error) => {
                nearestButton.disabled = false;
                nearestButton.textContent = '⌖ Cari kuliner terdekat';
                message(error.code === error.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk mencari kuliner terdekat.'
                    : 'Lokasi Anda tidak dapat diperoleh. Coba lagi.', true);
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
        });
    }
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-locate]');
        if (!button || !map) return;
        const marker = markers.get(Number(button.dataset.locate));
        if (marker) {
            map.setView(marker.getLatLng(), 16);
            marker.openPopup();
        }
    });

    loadCategories().then(refresh).catch((error) => {
        list.innerHTML = `<div class="empty-state error-state">${escapeHtml(error.message)}</div>`;
        message('Gagal memuat kategori', true);
    });
})();
