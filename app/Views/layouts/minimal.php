<?php /** @var string $content @var string $pageTitle @var array $flash */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($pageTitle) ?> · AI Logo Generator</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="minimal-shell">
<main class="minimal-main">
    <?php echo $content; ?>
</main>
</body>
</html>
