        </main>
        <footer class="app-footer d-print-none d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>Sistem Informasi Inventaris Laboratorium Komputer &bull; <strong>Basis Data KTI620111</strong></div>
            <div class="text-muted">PHP &amp; MySQL CRUD Workspace</div>
        </footer>
    </div>
</div>

<!-- Modal Konfirmasi Global -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-body text-center p-4">
                <div class="mb-3"><i id="confirmModalIcon" class="bi bi-exclamation-triangle-fill text-danger fs-2"></i></div>
                <h6 class="fw-bold mb-2" id="confirmModalTitle">Konfirmasi Aksi</h6>
                <p class="text-muted small mb-4" id="confirmModalMsg">Apakah Anda yakin?</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger px-3" id="confirmModalSubmit">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
