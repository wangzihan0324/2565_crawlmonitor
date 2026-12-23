<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_hero_title = isset($wcm_hero_title) ? (string) $wcm_hero_title : '';
?>
<section class="wcm-zb-hero">
    <h2 class="wcm-zb-hero-title"><?php echo wcm_zb_ui_e($wcm_hero_title); ?></h2>
    <?php include __DIR__ . '/period-switch.php'; ?>
</section>
