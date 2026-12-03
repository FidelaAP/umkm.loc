</main>
<footer class="site-footer">
    <div class="footer-inner">
        <p>Merawat rasa lokal, satu titik di peta.</p>
        <span>© <?= date('Y') ?> · Pemetaan UMKM Kuliner Pangkalpinang</span>
    </div>
</footer>
</div>
</div>
<?php if (!empty($useMap)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" defer></script>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
<?php if (!empty($registrationPage)): ?>
    <script src="assets/js/register.js" defer></script>
<?php endif; ?>
<?php if (!empty($adminPage)): ?>
    <script src="assets/js/admin.js" defer></script>
<?php endif; ?>
</body>
</html>
