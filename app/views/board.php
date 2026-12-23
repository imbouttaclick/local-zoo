<?php
$h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$currentUser = \App\Auth\AuthService::user();
$boards = $boards ?? [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($board?->title ?? 'Trello Board') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 1120px; margin: 2rem auto; padding: 0 1rem; color: #1c1c1c; background: #f4f5f7; }
        h1 { font-size: 1.5rem; margin-bottom: 0.4rem; }
        .auth-bar { margin-bottom: 0.8rem; font-size: 0.9rem; }
        .status-bar { font-size: 0.85rem; color: #555; margin-bottom: 1rem; }
        .flash { background: #dbeafe; border: 1px solid #93c5fd; color: #1e3a8a; padding: 0.6rem 0.9rem; border-radius: 6px; margin-bottom: 1rem; }
        .ok { color: #0a7a2f; font-weight: 600; }
        .fail { color: #b00020; font-weight: 600; }
        .boards-bar { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; margin-bottom: 1rem; }
        .board-tab { padding: 0.35rem 0.7rem; border-radius: 6px; background: #e2e8f0; color: #1e293b; text-decoration: none; font-size: 0.85rem; }
        .board-tab.active { background: #2563eb; color: #fff; font-weight: 600; }
        .inline-form { display: inline-flex; gap: 0.35rem; align-items: center; }
        .inline-form input { padding: 0.35rem 0.5rem; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem; }
        .inline-form button, .btn { padding: 0.35rem 0.65rem; border: 0; border-radius: 4px; background: #2563eb; color: #fff; cursor: pointer; font-size: 0.82rem; }
        .btn-danger { background: #dc2626; }
        .board { display: flex; gap: 1rem; align-items: start; overflow-x: auto; padding-bottom: 1rem; }
        .column { background: #ebecf0; border-radius: 8px; padding: 0.8rem; min-width: 280px; width: 280px; flex-shrink: 0; }
        .column h2 { font-size: 1rem; margin: 0 0 0.8rem; display: flex; justify-content: space-between; align-items: center; }
        .card { background: #fff; border-radius: 6px; padding: 0.7rem; margin-bottom: 0.6rem; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .card-title { font-weight: 600; margin-bottom: 0.3rem; }
        .card-desc { font-size: 0.85rem; color: #555; margin-bottom: 0.5rem; }
        .move-form { display: flex; gap: 0.3rem; margin-top: 0.4rem; }
        .move-form select, .move-form button { font-size: 0.8rem; padding: 0.25rem 0.4rem; }
        .add-form { display: flex; flex-direction: column; gap: 0.4rem; margin-top: 0.8rem; border-top: 1px solid #d5d7dc; padding-top: 0.7rem; }
        .add-form input, .add-form textarea { padding: 0.45rem; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; }
        .add-form button { padding: 0.45rem; border: 0; border-radius: 4px; background: #2563eb; color: #fff; cursor: pointer; font-weight: 500; }
    </style>
</head>
<body>
    <h1><?= $h($board?->title ?? 'Мои доски Trello') ?></h1>

    <div class="auth-bar">
        <?php if ($currentUser !== null): ?>
            Вы вошли как: <b><?= $h($currentUser->name) ?></b> (<?= $h($currentUser->email) ?>)
            <form method="post" action="/logout" style="display:inline; margin-left: 0.5rem;">
                <button type="submit" style="padding: 0.2rem 0.6rem; cursor: pointer;">Выйти</button>
            </form>
        <?php else: ?>
            Вы не авторизованы: <a href="/login">Войти</a> | <a href="/register">Регистрация</a>
        <?php endif; ?>
    </div>

    <div class="status-bar">
        PHP <?= $h(PHP_VERSION) ?> | БД:
        <span class="<?= $dbError === null ? 'ok' : 'fail' ?>">
            <?= $dbError === null ? 'PostgreSQL' : 'Ошибка: ' . $h($dbError) ?>
        </span>
        | Сессия в БД: <code><?= $h((string) $sessionId) ?></code> (просмотров в сессии: <b><?= (int) $pageViews ?></b>)
    </div>

    <?php if (!empty($flashMessage)): ?>
        <div class="flash"><?= $h((string) $flashMessage) ?></div>
    <?php endif; ?>

    <div class="boards-bar">
        <?php foreach ($boards as $b): ?>
            <a class="board-tab <?= $board !== null && $b->id === $board->id ? 'active' : '' ?>" href="/?board_id=<?= (int) $b->id ?>">
                <?= $h($b->title) ?>
            </a>
        <?php endforeach; ?>

        <form class="inline-form" method="post" action="/boards/create">
            <input type="text" name="title" placeholder="Новая доска" maxlength="150" required>
            <input type="hidden" name="with_default_columns" value="1">
            <button type="submit">+ Создать доску</button>
        </form>

        <?php if ($board !== null): ?>
            <form class="inline-form" method="post" action="/boards/<?= (int) $board->id ?>/delete">
                <button type="submit" class="btn btn-danger">Удалить доску</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($dbError === null && $board !== null): ?>
        <div class="board">
            <?php foreach ($columns as $column): ?>
                <div class="column">
                    <h2>
                        <span><?= $h($column->title) ?> (<?= $column->cards->count() ?>)</span>
                        <form method="post" action="/columns/<?= (int) $column->id ?>/delete" style="display:inline;">
                            <input type="hidden" name="board_id" value="<?= (int) $board->id ?>">
                            <button type="submit" class="btn btn-danger" title="Удалить колонку">✕</button>
                        </form>
                    </h2>

                    <?php foreach ($column->cards as $card): ?>
                        <div class="card">
                            <div class="card-title"><?= $h($card->title) ?></div>
                            <?php if ($card->description): ?>
                                <div class="card-desc"><?= $h($card->description) ?></div>
                            <?php endif; ?>

                            <form class="move-form" method="post" action="/cards/<?= (int) $card->id ?>/move">
                                <input type="hidden" name="board_id" value="<?= (int) $board->id ?>">
                                <select name="target_column_id">
                                    <?php foreach ($columns as $targetCol): ?>
                                        <option value="<?= (int) $targetCol->id ?>" <?= $targetCol->id === $column->id ? 'selected' : '' ?>>
                                            <?= $h($targetCol->title) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Перенести</button>
                            </form>

                            <form class="move-form" method="post" action="/cards/<?= (int) $card->id ?>/delete">
                                <input type="hidden" name="board_id" value="<?= (int) $board->id ?>">
                                <button type="submit" class="btn btn-danger">Удалить</button>
                            </form>
                        </div>
                    <?php endforeach; ?>

                    <form class="add-form" method="post" action="/cards/create">
                        <input type="hidden" name="board_id" value="<?= (int) $board->id ?>">
                        <input type="hidden" name="column_id" value="<?= (int) $column->id ?>">
                        <input type="text" name="title" placeholder="Название карточки" maxlength="200">
                        <textarea name="description" rows="2" placeholder="Описание (необязательно)"></textarea>
                        <button type="submit">+ Добавить карточку</button>
                    </form>
                </div>
            <?php endforeach; ?>

            <div class="column">
                <form class="add-form" style="margin-top:0; border-top:0; padding-top:0;" method="post" action="/columns/create">
                    <input type="hidden" name="board_id" value="<?= (int) $board->id ?>">
                    <input type="text" name="title" placeholder="Название новой колонки" maxlength="120" required>
                    <button type="submit">+ Добавить колонку</button>
                </form>
            </div>
        </div>
    <?php elseif ($dbError === null): ?>
        <p>У вас пока нет досок. Создайте первую доску выше.</p>
    <?php endif; ?>
</body>
</html>
