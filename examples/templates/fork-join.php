<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Fork-Join', ENT_QUOTES) ?></title>
</head>
<body>
    <h1><?= htmlspecialchars($title ?? '', ENT_QUOTES) ?></h1>
    <p><?= htmlspecialchars($message ?? '', ENT_QUOTES) ?></p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
        <tr>
            <th>Ключ</th>
            <th>Состояние</th>
            <th>Значение / ошибка</th>
            <th>Длительность</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows ?? [] as $row): ?>
            <tr>
                <td><?= htmlspecialchars((string) $row['key'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars((string) $row['state'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars((string) $row['value'], ENT_QUOTES) ?></td>
                <td><?= htmlspecialchars((string) $row['duration'], ENT_QUOTES) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>Сумма успешных сегментов: <strong><?= (int) ($total ?? 0) ?></strong></p>
    <p>Результатов в репозитории: <strong><?= (int) ($repositoryCount ?? 0) ?></strong></p>

    <?php if (!empty($hasFailures)): ?>
        <div class="failures">
            <h2>Ошибки шага</h2>
            <ul>
                <?php foreach ($failures ?? [] as $path => $error): ?>
                    <li>
                        <code><?= htmlspecialchars((string) $path, ENT_QUOTES) ?></code>:
                        <?= htmlspecialchars($error->getMessage(), ENT_QUOTES) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <p><a href="/">На главную</a></p>
</body>
</html>
