<section class="stepper">
    <?php
    $steps = [
        1 => 'Service Requirements',
        2 => 'Payment Information',
        3 => 'Review & Confirmation'
    ];

    foreach ($steps as $step => $label):
        if ($step < $currentStep) $state = 'completed';
        elseif ($step == $currentStep) $state = 'current';
        else $state = 'pending';
    ?>
        <section class="step <?= $state ?>">
            <?php if ($state === 'completed'): ?>
                <a href="../steps/step<?= $step ?>.php">
                <?php endif; ?>

                <section class="circle" data-step="<?= $step ?>"></section>
                <span><?= $label ?></span>

                <?php if ($state === 'completed'): ?>
                </a>
            <?php endif; ?>
        </section>

        <?php if ($step < count($steps)): ?>
            <section class="connector <?= ($step < $currentStep ? 'green' : 'gray') ?>"></section>
        <?php endif; ?>
    <?php endforeach; ?>
</section>