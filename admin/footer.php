  </div><!-- /admin-main -->

  <div class="admin-footer">
    &copy; <?= date('Y') ?> Pegatron Japan &nbsp;|&nbsp;
    <?= h(APP_NAME) ?> v<?= APP_VERSION ?> &nbsp;|&nbsp;
    管理パネル
  </div>
</div><!-- /admin-content -->
</div><!-- /admin-layout -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ja.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
<script>
(function () {
  flatpickr.localize(flatpickr.l10ns.ja);

  document.querySelectorAll('input[type="date"]').forEach(function (el) {
    flatpickr(el, {
      locale: 'ja',
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'Y年m月d日',
      disableMobile: true
    });
  });

  document.querySelectorAll('input[type="month"]').forEach(function (el) {
    flatpickr(el, {
      locale: 'ja',
      disableMobile: true,
      plugins: [new monthSelectPlugin({ shorthand: false, dateFormat: 'Y-m', altFormat: 'Y年m月' })]
    });
  });
})();
</script>
<script>
// Sidebar toggle
(function () {
  var toggle = document.getElementById('sidebarToggle');
  var layout = document.querySelector('.admin-layout');
  if (!toggle || !layout) return;

  if (localStorage.getItem('sidebar-collapsed') === '1') {
    layout.classList.add('sidebar-collapsed');
  }

  toggle.addEventListener('click', function () {
    layout.classList.toggle('sidebar-collapsed');
    localStorage.setItem(
      'sidebar-collapsed',
      layout.classList.contains('sidebar-collapsed') ? '1' : '0'
    );
  });
})();

// Collapsible cards
(function () {
  document.querySelectorAll('.collapse-btn').forEach(function (btn) {
    var targetId = btn.dataset.target;
    var body = document.getElementById(targetId);
    if (!body) return;

    var key = 'card-collapsed-' + targetId;

    // Restore saved state (no transition on load)
    if (localStorage.getItem(key) === '1') {
      body.classList.add('is-collapsed');
      btn.classList.add('is-collapsed');
    }

    btn.addEventListener('click', function () {
      body.classList.toggle('is-collapsed');
      btn.classList.toggle('is-collapsed');
      localStorage.setItem(key, body.classList.contains('is-collapsed') ? '1' : '0');
    });
  });
})();
</script>
<script>
// Recent history すべて見る / 閉じる toggle (row-based, default 5 rows)
(function () {
  var btn = document.getElementById('recentToggle');
  if (!btn) return;
  var tbody = document.getElementById('recentTbody');
  if (!tbody) return;

  var LIMIT = 5;
  var expanded = false;

  function applyState() {
    var rows = tbody.querySelectorAll('tr');
    rows.forEach(function (row, i) {
      row.style.display = (expanded || i < LIMIT) ? '' : 'none';
    });
    if (rows.length <= LIMIT) {
      btn.style.display = 'none';
      return;
    }
    btn.style.display = '';
    btn.textContent = expanded ? '閉じる' : 'すべて見る';
  }

  applyState();

  btn.addEventListener('click', function () {
    expanded = !expanded;
    applyState();
  });
})();
</script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
