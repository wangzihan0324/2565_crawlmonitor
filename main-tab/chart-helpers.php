<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

function wcm_zb_chart_type_color($type)
{
    $colors = array(
        'search'       => '#6366f1',
        'ai_training'  => '#8b5cf6',
        'ai_search'    => '#06b6d4',
        'ai_assistant' => '#f59e0b',
        'seo_tool'     => '#ec4899',
        'social'       => '#14b8a6',
        'monitoring'   => '#f97316',
        'security'     => '#ef4444',
        'feed'         => '#0ea5e9',
        'other'        => '#94a3b8',
        'unknown'      => '#64748b',
    );

    return isset($colors[$type]) ? $colors[$type] : '#94a3b8';
}

function wcm_zb_chart_status_color($code)
{
    $code = (int) $code;
    if ($code >= 200 && $code < 300) {
        return '#10b981';
    }
    if ($code >= 300 && $code < 400) {
        return '#0ea5e9';
    }
    if ($code >= 400 && $code < 500) {
        return '#f59e0b';
    }
    if ($code >= 500 && $code < 600) {
        return '#ef4444';
    }

    return '#94a3b8';
}

function wcm_zb_chart_decimal($value, $decimals = 1)
{
    return number_format((float) $value, $decimals);
}

function wcm_zb_chart_trend_datasets(array $trend, array $series)
{
    $datasets = array();

    foreach ($series as $key => $label) {
        $values = isset($trend[$key]) && is_array($trend[$key]) ? array_values($trend[$key]) : array();
        $color = wcm_zb_chart_type_color($key);

        $datasets[] = array(
            'label'            => $label,
            'data'             => $values,
            'backgroundColor'  => $color,
            'borderColor'      => $color,
            'borderWidth'      => 0,
            'borderRadius'     => 5,
            'borderSkipped'    => false,
            'stack'            => 'traffic',
            'order'            => 2,
            'maxBarThickness'  => 28,
        );
    }

    if (isset($trend['blocked']) && is_array($trend['blocked']) && array_sum($trend['blocked']) > 0) {
        $datasets[] = array(
            'type'             => 'line',
            'label'            => '已屏蔽 (403)',
            'data'             => array_values($trend['blocked']),
            'borderColor'      => '#e11d48',
            'backgroundColor'  => '#e11d48',
            'borderWidth'      => 2,
            'borderDash'       => array(6, 4),
            'pointRadius'      => 0,
            'pointHoverRadius' => 3,
            'fill'             => false,
            'tension'          => 0.35,
            'order'            => 0,
        );
    }

    return $datasets;
}

function wcm_zb_chart_trend_has_data(array $trend, array $keys)
{
    foreach ($keys as $key) {
        if (isset($trend[$key]) && is_array($trend[$key]) && array_sum($trend[$key]) > 0) {
            return true;
        }
    }

    return false;
}

function wcm_zb_chart_render(array $args)
{
    $id = isset($args['id']) ? (string) $args['id'] : '';
    if ('' === $id) {
        return;
    }

    $title = isset($args['title']) ? (string) $args['title'] : '';
    $desc = isset($args['desc']) ? (string) $args['desc'] : '';
    $hasData = !empty($args['has_data']);
    $payload = isset($args['payload']) && is_array($args['payload']) ? $args['payload'] : array();

    echo '<section class="wcm-zb-card wcm-zb-chart-panel">';
    echo '<div class="wcm-zb-card-head"><div><h3 class="wcm-zb-card-title">' . wcm_zb_ui_e($title) . '</h3>';
    if ('' !== $desc) {
        echo '<p class="wcm-zb-card-sub">' . wcm_zb_ui_e($desc) . '</p>';
    }
    echo '</div></div>';

    echo '<div class="wcm-zb-card-body">';
    if (!$hasData) {
        echo '<div class="wcm-zb-empty"><p>该时间段没有数据。</p></div>';
    } else {
        $json = json_encode(
            $payload,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if (!is_string($json) || '' === $json) {
            $json = '{}';
        }
        echo '<div class="wcm-zb-chart-box"><canvas id="wcm-chart-' . wcm_zb_ui_e($id) . '" role="img" aria-label="'
            . wcm_zb_ui_e($title) . '"></canvas></div>';
        echo '<script type="application/json" id="wcm-chart-data-' . wcm_zb_ui_e($id)
            . '" data-wcm-chart="wcm-chart-' . wcm_zb_ui_e($id) . '">' . $json . '</script>';
    }
    echo '</div></section>';
}
