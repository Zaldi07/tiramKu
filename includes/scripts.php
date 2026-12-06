<script>
  window.TIRAMKU_ROLE = <?= json_encode($_SESSION['role'] ?? 'petani') ?>;
  window.TIRAMKU_TENANT = <?= (int) ($_SESSION['id_tenant'] ?? 0) ?>;
</script>
<script src="../assets/js/utils.js?v=<?= filemtime(__DIR__ . '/../assets/js/utils.js') ?>"></script>
<script src="../assets/js/sidebar.js?v=<?= filemtime(__DIR__ . '/../assets/js/sidebar.js') ?>"></script>
</body>
</html>
