// Interaksi global UI: sidebar mobile drawer, modal konfirmasi, auto-dismiss alert, export CSV
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar toggle
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');

    const closeSidebar = () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    };

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
    });
    backdrop?.addEventListener('click', closeSidebar);

    // 2. Auto-dismiss alert sukses setelah 5 detik
    document.querySelectorAll('.alert-modern[data-autohide="true"]').forEach(el => {
        setTimeout(() => {
            if (window.bootstrap?.Alert) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 5000);
    });

    // 3. Modal konfirmasi global untuk tombol/form dengan class .js-confirm-form
    const modalEl = document.getElementById('confirmActionModal');
    if (modalEl && window.bootstrap?.Modal) {
        const modal = new bootstrap.Modal(modalEl);
        const titleEl = modalEl.querySelector('#confirmModalTitle');
        const msgEl = modalEl.querySelector('#confirmModalMsg');
        const iconEl = modalEl.querySelector('#confirmModalIcon');
        const submitBtn = modalEl.querySelector('#confirmModalSubmit');
        let pendingForm = null;

        document.addEventListener('submit', (ev) => {
            const form = ev.target.closest('.js-confirm-form');
            if (!form) return;
            if (form.dataset.confirmed === '1') return;
            ev.preventDefault();
            pendingForm = form;

            const tone = form.dataset.tone || 'danger';
            titleEl.textContent = form.dataset.title || 'Konfirmasi Aksi';
            msgEl.textContent = form.dataset.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';

            submitBtn.className = 'btn ' + (tone === 'success' ? 'btn-success' : 'btn-danger');
            submitBtn.textContent = form.dataset.btnText || (tone === 'success' ? 'Ya, Lanjutkan' : 'Ya, Hapus');
            iconEl.className = 'bi ' + (tone === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger') + ' fs-2';

            modal.show();
        });

        submitBtn.addEventListener('click', () => {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            modal.hide();
            pendingForm.submit();
        });
    }
});

// Ekspor tabel HTML ke file CSV (untuk halaman Laporan & Daftar Data)
function exportTableCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tr'));
    const csv = rows.map(row => {
        const cols = Array.from(row.querySelectorAll('th, td'))
            .filter(cell => !cell.classList.contains('no-export'));
        return cols.map(cell => {
            const txt = cell.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
            return `"${txt}"`;
        }).join(',');
    }).join('\r\n');

    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'export.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
}
