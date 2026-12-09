<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Site', ENT_QUOTES) ?></title>
</head>
<body>
    <h1><?= htmlspecialchars($title ?? '', ENT_QUOTES) ?></h1>
    <p><?= htmlspecialchars($message ?? '', ENT_QUOTES) ?></p>
</body>
</html>