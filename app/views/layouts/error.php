<?php
$page_title = 'Error - Karaoke Web App';
include __DIR__ . '/header.php';
?>

<div class="text-center">
    <h1 class="display-1">Oops!</h1>
    <h2>500 - Internal Server Error</h2>
    <p class="lead">
        <?php echo htmlspecialchars($error_message); ?>
    </p>
    <a href="index.php" class="btn btn-primary">Go to Homepage</a>
</div>

<?php include __DIR__ . '/footer.php'; ?>
