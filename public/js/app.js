(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

    // 1. Confirm dialogs on destructive/important actions
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm') || 'Bạn chắc chắn muốn thực hiện thao tác này?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // 2. Print trigger
    document.querySelectorAll('.js-print-btn').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // 3. Room gallery thumbnail switcher
    const mainImage = document.getElementById('mainRoomImage');
    document.querySelectorAll('.js-thumb-img').forEach((img) => {
        img.addEventListener('click', () => {
            if (mainImage) {
                mainImage.src = img.src;
            }
        });
    });

    // 4. Client-side validation feedback (Bootstrap needs-validation)
    document.querySelectorAll('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // 5. Progressive fetch+JSON: Appointment status action
    document.querySelectorAll('.js-ajax-appointment-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                return;
            }
            const formData = new FormData(form);
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const data = await res.json();
                if (res.ok && data.status === 'success') {
                    window.location.reload();
                } else {
                    window.alert(data.message || 'Không thể cập nhật lịch hẹn.');
                }
            } catch (err) {
                form.submit();
            }
        });
    });

    // 6. Progressive fetch+JSON: Book appointment on room detail page
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', async (e) => {
            if (!bookingForm.checkValidity()) return;
            e.preventDefault();
            const feedback = document.getElementById('bookingFeedback');
            const formData = new FormData(bookingForm);
            try {
                const res = await fetch(bookingForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const data = await res.json();
                if (feedback) {
                    feedback.className = 'alert mt-3 ' + (res.ok && data.status === 'success' ? 'alert-success' : 'alert-danger');
                    feedback.textContent = data.message || 'Đã xử lý yêu cầu.';
                    feedback.classList.remove('d-none');
                }
                if (res.ok && data.status === 'success') {
                    bookingForm.reset();
                }
            } catch (err) {
                bookingForm.submit();
            }
        });
    }

    // 7. Live invoice calculator on monthly billing table
    function recalcInvoiceRow(row) {
        const rent = Number(row.getAttribute('data-rent') || 0);
        const elecPrice = Number(row.getAttribute('data-elec-price') || 0);
        const waterPrice = Number(row.getAttribute('data-water-price') || 0);
        const waterType = row.getAttribute('data-water-type') || 'theo_khoi';
        const occupants = Number(row.getAttribute('data-occupants') || 1);
        const service = Number(row.getAttribute('data-service') || 0);

        const eOld = Number((row.querySelector('.js-e-old') || {}).value || 0);
        const eNew = Number((row.querySelector('.js-e-new') || {}).value || 0);
        const eUse = Math.max(0, eNew - eOld);
        const eAmt = eUse * elecPrice;

        let wAmt = 0;
        let wText = '';
        if (waterType === 'theo_nguoi') {
            wAmt = occupants * waterPrice;
            wText = occupants + ' người';
        } else {
            const wOld = Number((row.querySelector('.js-w-old') || {}).value || 0);
            const wNew = Number((row.querySelector('.js-w-new') || {}).value || 0);
            const wUse = Math.max(0, wNew - wOld);
            wAmt = wUse * waterPrice;
            wText = wUse + ' m³';
        }

        const other = Math.max(0, Number((row.querySelector('.js-other-fee') || {}).value || 0));
        const total = rent + eAmt + wAmt + service + other;

        const outE = row.querySelector('.js-e-out');
        const outW = row.querySelector('.js-w-out');
        const outTotal = row.querySelector('.js-total-out');
        if (outE) outE.textContent = eUse + ' kWh (' + eAmt.toLocaleString('vi-VN') + ' đ)';
        if (outW) outW.textContent = wText + ' (' + wAmt.toLocaleString('vi-VN') + ' đ)';
        if (outTotal) outTotal.textContent = total.toLocaleString('vi-VN') + ' đ';
    }

    document.querySelectorAll('.js-invoice-row').forEach((row) => {
        recalcInvoiceRow(row);
        row.querySelectorAll('input').forEach((inp) => {
            inp.addEventListener('input', () => recalcInvoiceRow(row));
        });
    });

    // 8. Chart.js Revenue Trend (CSP-safe via data-chart JSON attribute)
    const revCanvas = document.getElementById('revenueChart');
    if (revCanvas && typeof window.Chart !== 'undefined') {
        try {
            const chartJson = JSON.parse(revCanvas.getAttribute('data-chart') || '{}');
            const labels = chartJson.labels || [];
            new window.Chart(revCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels.length ? labels : ['Chưa có dữ liệu'],
                    datasets: [
                        {
                            label: 'Đã thu (VNĐ)',
                            data: labels.length ? chartJson.paid : [0],
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            borderRadius: 6,
                        },
                        {
                            label: 'Chưa thu (VNĐ)',
                            data: labels.length ? chartJson.unpaid : [0],
                            backgroundColor: 'rgba(245, 158, 11, 0.85)',
                            borderRadius: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                        },
                    },
                },
            });
        } catch (err) {
            // Ignore malformed chart payload
        }
    }

    // 9. Leaflet Map (CSP-safe via data-motels / data-room JSON attributes)
    const mapEl = document.getElementById('motelMap');
    if (mapEl && typeof window.L !== 'undefined') {
        try {
            const motels = JSON.parse(mapEl.getAttribute('data-motels') || '[]');
            const centerLat = Number(mapEl.getAttribute('data-center-lat') || 16.0609);
            const centerLng = Number(mapEl.getAttribute('data-center-lng') || 108.1583);
            const map = window.L.map(mapEl).setView([centerLat, centerLng], 13);

            window.L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri &amp; OpenStreetMap contributors',
            }).addTo(map);

            const bounds = [];
            motels.forEach((m) => {
                if (!m.lat || !m.lng) return;
                bounds.push([m.lat, m.lng]);
                const marker = window.L.marker([m.lat, m.lng]).addTo(map);
                const popupNode = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = m.name || '';
                const line1 = document.createElement('div');
                line1.textContent = (m.address || '') + ' (' + (m.distance || 0) + ' km tới trường)';
                const line2 = document.createElement('div');
                line2.textContent = 'Phòng trống: ' + (m.vacant || 0) + ' · Từ ' + (m.min_price || '');
                popupNode.appendChild(title);
                popupNode.appendChild(line1);
                popupNode.appendChild(line2);
                if (m.url) {
                    const link = document.createElement('a');
                    link.href = m.url;
                    link.textContent = 'Xem phòng khu này';
                    popupNode.appendChild(link);
                }
                marker.bindPopup(popupNode);
            });
            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        } catch (err) {
            // Ignore map errors
        }
    }
})();
