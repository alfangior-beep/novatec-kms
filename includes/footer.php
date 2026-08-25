<footer class="app-footer">
    <div class="footer-left">
        <span>
            &copy; <?= date('Y') ?>
            <?= htmlspecialchars(COMPANY_NAME) ?>.
            All rights reserved.
        </span>
    </div>

    <div class="footer-right">
        <a href="https://wa.me/<?= WHATSAPP_NUMBER ?>" target="_blank" rel="noopener noreferrer">
            <i class="bi bi-whatsapp"></i>
            WhatsApp
        </a>

        <a href="mailto:<?= htmlspecialchars(CONTACT_EMAIL) ?>">
            <i class="bi bi-envelope"></i>
            Email
        </a>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>

<?php if (!empty($page_js)): ?>
<?php foreach ($page_js as $js): ?>
<script src="<?= BASE_URL ?>/assets/js/<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>

</body>

</html>