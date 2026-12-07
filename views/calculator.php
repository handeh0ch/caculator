<h1>Экономика бизнеса</h1>
<p class="intro">Оцените прибыль, маржинальность и минимальный объём продаж.</p>
<div class="layout">
    <section class="panel" aria-labelledby="parameters">
        <h2 class="section-title" id="parameters">Параметры бизнеса</h2>
        <form action="index.php" method="get" novalidate>
            <?php if ($id !== null): ?>
                <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>
            <div class="fields">
                <?php foreach ([
                    'price' => 'Средний чек, ₽',
                    'cost' => 'Себестоимость, ₽/заказ',
                    'cac' => 'Привлечение клиента (CAC), ₽',
                    'fixed' => 'Постоянные расходы, ₽/мес.',
                ] as $field => $label): ?>
                    <div class="field">
                        <label for="<?= $field ?>"><?= $label ?></label>
                        <div class="field-control">
                            <input id="<?= $field ?>" name="<?= $field ?>" inputmode="decimal"
                                value="<?= e($form[$field]) ?>"<?= isset($errors[$field])
                                    ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '' ?>>
                            <?php if (isset($errors[$field])): ?>
                                <span class="field-error" id="<?= $field ?>-error"><?= e($errors[$field]) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="volume">
                <div class="field">
                    <label for="sales">Продажи в месяц, шт.</label>
                    <input id="sales" name="sales" inputmode="numeric" value="<?= e($form['sales']) ?>"
                        <?= isset($errors['sales']) ? 'aria-invalid="true" aria-describedby="sales-error"' : '' ?>>
                </div>
                <?php if (isset($errors['sales'])): ?>
                    <span class="field-error" id="sales-error"><?= e($errors['sales']) ?></span>
                <?php endif; ?>
                <div id="sales-slider" hidden>
                    <input id="sales-range" type="range" min="0" max="500" step="5"
                        value="<?= min(500, $values['sales'] ?? 0) ?>" aria-label="Объём продаж от 0 до 500">
                    <div class="ticks" aria-hidden="true"><span>0</span><span>250</span><span>500</span></div>
                </div>
            </div>
            <button class="btn primary wide" type="submit">Рассчитать</button>
            <div class="rule"></div>
            <div class="save">
                <label class="small" for="scenario-name">Название сценария</label>
                <input id="scenario-name" name="name" placeholder="Например, базовый сценарий"
                    value="<?= e($form['name']) ?>"<?= isset($nameError)
                        ? ' aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                <?php if (isset($nameError)): ?>
                    <span class="field-error" id="name-error"><?= e($nameError) ?></span>
                <?php endif; ?>
                <button class="btn" type="submit" formmethod="post" formaction="scenarios.php"
                    name="csrf" value="<?= e($token) ?>"><?= $id === null ? 'Сохранить сценарий' : 'Сохранить изменения' ?></button>
                <?php if ($id !== null): ?>
                    <button class="btn" type="submit" formmethod="post" formaction="scenarios.php?action=copy"
                        name="csrf" value="<?= e($token) ?>">Сохранить как новый</button>
                    <a class="btn" href="scenarios.php">Отменить редактирование</a>
                <?php endif; ?>
            </div>
        </form>
        <?php if (isset($saveError)): ?>
            <p class="msg error" role="alert"><?= e($saveError) ?></p>
        <?php endif; ?>
    </section>
    <?php if ($result === null): ?>
        <section class="panel" aria-labelledby="check-inputs">
            <h2 id="check-inputs">Проверьте параметры</h2>
            <p class="intro">Исправьте ошибки в форме, чтобы получить актуальные результаты.</p>
        </section>
    <?php else: ?>
        <?php require __DIR__ . '/results.php'; ?>
    <?php endif; ?>
</div>
<p class="model">Модель предполагает один заказ на привлечённого клиента и постоянные цену и затраты.
    Налоги, возвраты, повторные покупки и изменение себестоимости за пределами модели.</p>
