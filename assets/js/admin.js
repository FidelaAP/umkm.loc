(() => {
    const admin = document.querySelector('[data-admin]');
    if (!admin) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const alertBox = admin.querySelector('[data-admin-alert]');
    const state = { businesses: [], categories: [], owners: [], dashboard: null, map: null, markers: new Map(), picker: null, pickerMarker: null };
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[character]);
    const coordinate = (value) => Number(value).toFixed(6);

    const notify = (text, isError = false) => {
        alertBox.textContent = text;
        alertBox.hidden = false;
        alertBox.classList.toggle('is-error', isError);
        window.clearTimeout(notify.timeout);
        notify.timeout = window.setTimeout(() => { alertBox.hidden = true; }, 5000);
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf } : {}), ...options.headers },
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Permintaan gagal.');
        return data;
    };

    const addOptions = (select, options, selected = '') => {
        const firstOption = select.querySelector('option');
        select.replaceChildren(firstOption);
        options.forEach((item) => {
            const option = document.createElement('option');
            option.value = item.id_kategori ?? item.id_pemilik ?? item.id;
            option.textContent = item.nama_kategori ?? item.nama_lengkap ?? item.label;
            option.selected = String(option.value) === String(selected);
            select.append(option);
        });
    };

    const renderStats = () => {
        Object.entries(state.dashboard.stats).forEach(([key, value]) => {
            const node = admin.querySelector(`[data-stat="${key}"]`);
            if (node) node.textContent = Number(value).toLocaleString('id-ID');
        });
        const max = Math.max(1, ...state.dashboard.categories.map((item) => Number(item.total)));
        admin.querySelector('[data-category-chart]').innerHTML = state.dashboard.categories.length
            ? state.dashboard.categories.map((item) => {
                const width = Math.max(3, (Number(item.total) / max) * 100);
                return `<div class="chart-row"><div class="chart-label"><span>${escapeHtml(item.nama_kategori)}</span><strong>${Number(item.total)}</strong></div><div class="chart-track"><span style="width:${width}%"></span></div></div>`;
            }).join('')
            : '<div class="empty-state">Belum ada kategori.</div>';
    };

    const renderRecent = () => {
        const rows = admin.querySelector('[data-recent-rows]');
        rows.innerHTML = state.dashboard.recent.length
            ? state.dashboard.recent.map((item) => `<tr><td><strong>${escapeHtml(item.nama_usaha)}</strong></td><td>${escapeHtml(item.nama_kategori)}</td><td>${escapeHtml(item.nama_pemilik)}</td><td>${coordinate(item.latitude)}, ${coordinate(item.longitude)}</td><td>${escapeHtml(item.status_verifikasi)}</td><td><div class="row-actions">${item.status_verifikasi === 'Menunggu' ? `<button class="table-action" data-verify-business="${Number(item.id_umkm)}" type="button">Verifikasi</button>` : ''}<button class="table-action" data-edit-business="${Number(item.id_umkm)}" type="button">Edit</button></div></td></tr>`).join('')
            : '<tr><td colspan="6" class="empty-cell">Belum ada data UMKM.</td></tr>';
    };

    const renderBusinesses = () => {
        const query = admin.querySelector('[data-admin-search]').value.trim().toLocaleLowerCase('id');
        const category = admin.querySelector('[data-admin-filter]').value;
        const status = admin.querySelector('[data-admin-status-filter]').value;
        const filtered = state.businesses.filter((item) => {
            const text = `${item.nama_usaha} ${item.nama_kategori} ${item.nama_pemilik}`.toLocaleLowerCase('id');
            return (!query || text.includes(query))
                && (!category || String(item.id_kategori) === category)
                && (!status || item.status_verifikasi === status);
        });
        const rows = admin.querySelector('[data-business-rows]');
        rows.innerHTML = filtered.length
            ? filtered.map((item) => `<tr><td><strong>${escapeHtml(item.nama_usaha)}</strong>${item.alamat ? `<small>${escapeHtml(item.alamat)}</small>` : ''}</td><td>${escapeHtml(item.nama_kategori)}<small>${escapeHtml(item.nama_pemilik)}</small></td><td>${coordinate(item.latitude)}, ${coordinate(item.longitude)}</td><td>${escapeHtml(item.status_verifikasi)}</td><td><div class="row-actions">${item.status_verifikasi === 'Menunggu' ? `<button type="button" class="table-action" data-verify-business="${Number(item.id_umkm)}">Verifikasi</button>` : ''}<button type="button" class="table-action" data-detail-business="${Number(item.id_umkm)}">Detail</button><button type="button" class="table-action" data-edit-business="${Number(item.id_umkm)}">Edit</button><button type="button" class="table-action danger" data-delete-business="${Number(item.id_umkm)}">Hapus</button></div></td></tr>`).join('')
            : '<tr><td colspan="5" class="empty-cell">Tidak ada UMKM yang cocok.</td></tr>';
    };

    const renderEntities = () => {
        admin.querySelector('[data-category-rows]').innerHTML = state.categories.length
            ? state.categories.map((item) => `<div class="simple-list-row"><span>${escapeHtml(item.label)}</span><span><button type="button" class="table-action" data-edit-category="${Number(item.id)}">Edit</button><button type="button" class="table-action danger" data-delete-category="${Number(item.id)}">Hapus</button></span></div>`).join('')
            : '<p class="empty-cell">Belum ada kategori.</p>';
        admin.querySelector('[data-owner-rows]').innerHTML = state.owners.length
            ? state.owners.map((item) => `<div class="simple-list-row"><span><strong>${escapeHtml(item.nama_lengkap)}</strong>${item.kontak ? `<small>${escapeHtml(item.kontak)}</small>` : ''}</span><span><button type="button" class="table-action" data-edit-owner="${Number(item.id_pemilik)}">Edit</button><button type="button" class="table-action danger" data-delete-owner="${Number(item.id_pemilik)}">Hapus</button></span></div>`).join('')
            : '<p class="empty-cell">Belum ada pemilik.</p>';
    };

    const renderAdminMap = () => {
        if (!window.L) return;
        const target = document.querySelector('[data-admin-map]');
        if (!target) return;
        if (!state.map) {
            state.map = L.map(target, { scrollWheelZoom: false }).setView([-2.1316, 106.1169], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(state.map);
        }
        state.markers.forEach((marker) => marker.remove());
        state.markers.clear();
        const bounds = [];
        state.businesses.forEach((item) => {
            const point = [Number(item.latitude), Number(item.longitude)];
            if (!point.every(Number.isFinite)) return;
            const popup = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = item.nama_usaha;
            const meta = document.createElement('p');
            meta.textContent = `${item.nama_kategori} · ${item.nama_pemilik}`;
            popup.append(name, meta);
            const marker = L.marker(point).addTo(state.map).bindPopup(popup);
            state.markers.set(Number(item.id_umkm), marker);
            bounds.push(point);
        });
        if (bounds.length > 1) state.map.fitBounds(bounds, { padding: [20, 20], maxZoom: 15 });
        else if (bounds.length === 1) state.map.setView(bounds[0], 15);
        window.setTimeout(() => state.map.invalidateSize(), 60);
    };

    const renderPickerMap = () => {
        if (!window.L) return;
        const target = document.querySelector('[data-picker-map]');
        if (!target) return;
        state.picker = L.map(target).setView([-2.1316, 106.1169], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(state.picker);
        state.picker.on('click', (event) => {
            const form = admin.querySelector('[data-admin-form="business"]');
            form.elements.latitude.value = event.latlng.lat.toFixed(6);
            form.elements.longitude.value = event.latlng.lng.toFixed(6);
            if (state.pickerMarker) state.pickerMarker.setLatLng(event.latlng);
            else state.pickerMarker = L.marker(event.latlng).addTo(state.picker);
        });
        window.setTimeout(() => state.picker.invalidateSize(), 60);
    };

    const refresh = async () => {
        try {
            state.dashboard = await request('api.php?action=dashboard');
            state.businesses = state.dashboard.businesses;
            state.categories = await request('api.php?action=categories');
            state.owners = state.dashboard.owners;
            renderStats();
            renderRecent();
            renderBusinesses();
            renderEntities();
            addOptions(admin.querySelector('[data-admin-form="business"] [name="id_kategori"]'), state.categories);
            addOptions(admin.querySelector('[data-admin-form="business"] [name="id_pemilik"]'), state.owners);
            addOptions(admin.querySelector('[data-admin-filter]'), state.categories);
            renderAdminMap();
        } catch (error) {
            notify(error.message, true);
        }
    };

    const resetBusinessForm = () => {
        const form = admin.querySelector('[data-admin-form="business"]');
        form.reset();
        form.elements.id.value = '';
        admin.querySelector('[data-business-form-title]').textContent = 'Tambah usaha baru';
        admin.querySelector('[data-cancel-business]').hidden = true;
        if (state.pickerMarker) {
            state.picker.removeLayer(state.pickerMarker);
            state.pickerMarker = null;
        }
    };

    const editBusiness = (id) => {
        const item = state.businesses.find((business) => Number(business.id_umkm) === Number(id));
        if (!item) return;
        const form = admin.querySelector('[data-admin-form="business"]');
        form.elements.id.value = item.id_umkm;
        form.elements.nama_usaha.value = item.nama_usaha;
        form.elements.id_kategori.value = item.id_kategori;
        form.elements.id_pemilik.value = item.id_pemilik;
        form.elements.alamat.value = item.alamat ?? '';
        form.elements.deskripsi.value = item.deskripsi ?? '';
        form.elements.rentang_harga.value = item.rentang_harga ?? '';
        form.elements.jam_buka.value = item.jam_buka ?? '';
        form.elements.latitude.value = coordinate(item.latitude);
        form.elements.longitude.value = coordinate(item.longitude);
        admin.querySelector('[data-business-form-title]').textContent = `Edit: ${item.nama_usaha}`;
        admin.querySelector('[data-cancel-business]').hidden = false;
        if (state.picker) {
            const point = [Number(item.latitude), Number(item.longitude)];
            state.picker.setView(point, 16);
            if (state.pickerMarker) state.pickerMarker.setLatLng(point);
            else state.pickerMarker = L.marker(point).addTo(state.picker);
        }
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const saveEntity = async (form, endpoint, fields) => {
        const body = {};
        fields.forEach((field) => { body[field] = form.elements[field].value; });
        try {
            const result = await request(`api.php?action=${endpoint}`, { method: 'POST', body: JSON.stringify(body) });
            notify(result.message);
            form.reset();
            form.elements.id.value = '';
            await refresh();
        } catch (error) {
            notify(error.message, true);
        }
    };

    admin.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-admin-form]');
        if (!form) return;
        event.preventDefault();
        const type = form.dataset.adminForm;
        const fields = {
            business: ['id', 'nama_usaha', 'id_kategori', 'id_pemilik', 'alamat', 'deskripsi', 'rentang_harga', 'jam_buka', 'latitude', 'longitude'],
            category: ['id', 'nama_kategori'],
            owner: ['id', 'nama_lengkap', 'kontak'],
        }[type];
        saveEntity(form, type === 'business' ? 'save_business' : `save_${type}`, fields);
    });

    admin.addEventListener('reset', (event) => {
        const form = event.target.closest('[data-admin-form]');
        if (!form) return;
        window.setTimeout(() => {
            form.elements.id.value = '';
            if (form.dataset.adminForm === 'business') {
                admin.querySelector('[data-business-form-title]').textContent = 'Tambah usaha baru';
                admin.querySelector('[data-cancel-business]').hidden = true;
                if (state.pickerMarker) {
                    state.picker.removeLayer(state.pickerMarker);
                    state.pickerMarker = null;
                }
            }
            if (form.dataset.adminForm === 'category') admin.querySelector('[data-cancel-category]').hidden = true;
            if (form.dataset.adminForm === 'owner') admin.querySelector('[data-cancel-owner]').hidden = true;
        }, 0);
    });

    admin.addEventListener('click', async (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.hasAttribute('data-cancel-business')) resetBusinessForm();
        if (button.dataset.editBusiness) editBusiness(button.dataset.editBusiness);
        if (button.dataset.editCategory) {
            const item = state.categories.find((category) => Number(category.id) === Number(button.dataset.editCategory));
            const form = admin.querySelector('[data-admin-form="category"]');
            form.elements.id.value = item.id;
            form.elements.nama_kategori.value = item.label;
            admin.querySelector('[data-cancel-category]').hidden = false;
            form.elements.nama_kategori.focus();
        }
        if (button.dataset.editOwner) {
            const item = state.owners.find((owner) => Number(owner.id_pemilik) === Number(button.dataset.editOwner));
            const form = admin.querySelector('[data-admin-form="owner"]');
            form.elements.id.value = item.id_pemilik;
            form.elements.nama_lengkap.value = item.nama_lengkap;
            form.elements.kontak.value = item.kontak ?? '';
            admin.querySelector('[data-cancel-owner]').hidden = false;
            form.elements.nama_lengkap.focus();
        }
        if (button.dataset.detailBusiness) {
            const item = state.businesses.find((business) => Number(business.id_umkm) === Number(button.dataset.detailBusiness));
            if (item) {
                const dialog = admin.querySelector('[data-details-dialog]');
                dialog.querySelector('[data-details-content]').innerHTML = `<span class="eyebrow">DETAIL USAHA</span><h2>${escapeHtml(item.nama_usaha)}</h2><p><strong>Kategori</strong><br>${escapeHtml(item.nama_kategori)}</p><p><strong>Pemilik</strong><br>${escapeHtml(item.nama_pemilik)}${item.kontak ? ` · ${escapeHtml(item.kontak)}` : ''}</p><p><strong>Harga dan jam buka</strong><br>${escapeHtml(item.rentang_harga || 'Belum dicantumkan')} · ${escapeHtml(item.jam_buka || 'Belum dicantumkan')}</p><p><strong>Status</strong><br>${escapeHtml(item.status_verifikasi)}</p><p><strong>Alamat</strong><br>${escapeHtml(item.alamat || 'Belum diisi')}</p><p><strong>Koordinat</strong><br>${coordinate(item.latitude)}, ${coordinate(item.longitude)}</p><p>${escapeHtml(item.deskripsi || '')}</p>`;
                dialog.showModal();
            }
        }
        if (button.dataset.verifyBusiness) {
            try {
                const result = await request('api.php?action=verify_business', {
                    method: 'POST',
                    body: JSON.stringify({ id: button.dataset.verifyBusiness }),
                });
                notify(result.message);
                await refresh();
            } catch (error) {
                notify(error.message, true);
            }
        }
        const deletion = [
            ['deleteBusiness', 'delete_business', 'UMKM'],
            ['deleteCategory', 'delete_category', 'kategori'],
            ['deleteOwner', 'delete_owner', 'pemilik'],
        ].find(([key]) => button.dataset[key]);
        if (deletion) {
            const [key, action, label] = deletion;
            const id = button.dataset[key];
            if (!window.confirm(`Hapus data ${label} ini? Data yang masih digunakan oleh UMKM tidak dapat dihapus.`)) return;
            try {
                const result = await request(`api.php?action=${action}`, { method: 'POST', body: JSON.stringify({ id }) });
                notify(result.message);
                await refresh();
            } catch (error) {
                notify(error.message, true);
            }
        }
    });

    admin.querySelector('[data-admin-search]').addEventListener('input', renderBusinesses);
    admin.querySelector('[data-admin-filter]').addEventListener('change', renderBusinesses);
    admin.querySelector('[data-admin-status-filter]').addEventListener('change', renderBusinesses);
    admin.querySelectorAll('[data-stat-action]').forEach((card) => {
        card.addEventListener('click', () => {
            const action = card.dataset.statAction;
            if (!['businesses', 'verified', 'pending'].includes(action)) return;
            admin.querySelector('[data-admin-search]').value = '';
            admin.querySelector('[data-admin-filter]').value = '';
            admin.querySelector('[data-admin-status-filter]').value = {
                verified: 'Terverifikasi',
                pending: 'Menunggu',
            }[action] ?? '';
            renderBusinesses();
        });
    });
    admin.querySelector('[data-details-dialog] button').addEventListener('click', () => admin.querySelector('[data-details-dialog]').close());
    renderPickerMap();
    refresh();
})();
