    </main>
    <footer class="admin-footer">&copy; <?= date('Y') ?> LEAFORA Admin</footer>
  </div>
</div>

<?php if (!empty($useCharts)): ?>
<!-- Chart.js (charts from live database data) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="assets/admin.js"></script>
</body>
</html>
