  </div><!-- /container -->
</main>

<footer class="site-footer">
  <p>&copy; <?= date('Y') ?> Pegatron Japan &nbsp;|&nbsp; <?= h(APP_NAME) ?> v<?= APP_VERSION ?></p>
</footer>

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
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
