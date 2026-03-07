<?php
/**
 * Footer Template
 */
if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$currentUser = getCurrentUser();
?>

<?php if ($currentUser): ?>
    </div><!-- /.container -->
</main><!-- /.main-content -->
<?php else: ?>
</div><!-- /.auth-wrapper -->
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php if (isset($extraJs)): ?>
    <?php foreach ((array)$extraJs as $js): ?>
        <script src="<?= BASE_URL ?>/assets/js/<?= $js ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>

