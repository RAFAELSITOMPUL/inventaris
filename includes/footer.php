</div><!-- /.page-content -->
</div><!-- /#main-wrap -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- JsBarcode -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<script>
/* ═══════════════════════════════════════════
   SIDEBAR LOGIC
═══════════════════════════════════════════ */
const SB_MINI_KEY = 'sb_mini';
const isMobile = () => window.innerWidth < 992;

function applyMini(mini) {
  document.body.classList.toggle('sb-mini', mini);
  const icon = document.getElementById('toggleIcon');
  if (icon) icon.className = mini ? 'bi bi-layout-sidebar-reverse' : 'bi bi-list';
}

function handleToggle() {
  if (isMobile()) {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('sb-overlay');
    const open = sb.classList.toggle('mobile-open');
    ov.classList.toggle('show', open);
  } else {
    const mini = !document.body.classList.contains('sb-mini');
    localStorage.setItem(SB_MINI_KEY, mini ? '1' : '0');
    applyMini(mini);
  }
}

function closeSidebar() {
  document.getElementById('sidebar').classList.remove('mobile-open');
  document.getElementById('sb-overlay').classList.remove('show');
}

function toggleMini() {
  if (isMobile()) return;
  const mini = !document.body.classList.contains('sb-mini');
  localStorage.setItem(SB_MINI_KEY, mini ? '1' : '0');
  applyMini(mini);
}

function toggleGroup(id) {
  if (document.body.classList.contains('sb-mini')) return;
  const el = document.getElementById(id);
  if (el) el.classList.toggle('open');
}

// Restore state on load
(function() {
  if (!isMobile() && localStorage.getItem(SB_MINI_KEY) === '1') {
    applyMini(true);
  }
})();

// Close overlay on resize
window.addEventListener('resize', () => {
  if (!isMobile()) closeSidebar();
});

/* ═══════════════════════════════════════════
   GLOBAL HELPERS
═══════════════════════════════════════════ */
$(document).ready(function () {
  // DataTable auto-init
  if ($('.datatable').length) {
    $('.datatable').DataTable({
      language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' },
      pageLength: 25,
      responsive: true,
      columnDefs: [{ orderable: false, targets: -1 }]
    });
  }
  // Select2 global (luar modal)
  if ($('.select2').length) {
    $('.select2').select2({ theme: 'bootstrap-5' });
  }
});

function konfirmasiHapus(url, callback) {
  Swal.fire({
    title: 'Konfirmasi Hapus',
    text: 'Data yang dihapus tidak dapat dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Ya, Hapus!',
    cancelButtonText: 'Batal',
    borderRadius: '12px'
  }).then(r => {
    if (r.isConfirmed) {
      if (url) window.location.href = url;
      if (callback) callback();
    }
  });
}

function showToast(msg, type = 'success') {
  const colors = { success: '#22c55e', error: '#ef4444', warning: '#f59e0b', info: '#6366f1' };
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon: type,
    title: msg,
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    customClass: { popup: 'colored-toast' }
  });
}
</script>

<?php if (isset($flashMessage)): ?>
<script>showToast('<?= addslashes($flashMessage['msg']) ?>', '<?= $flashMessage['type'] ?? 'success' ?>');</script>
<?php endif; ?>

</body>
</html>
