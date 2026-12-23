<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Llms_2565_crawlmonitor extends PolicyFile_2565_crawlmonitor
{
    const MAX_ITEMS = 10;

    public static function key(): string
    {
        return 'llms';
    }

    public static function filename(): string
    {
        return 'llms.txt';
    }

    public static function generate(): string
    {
        global $zbp;

        $name = is_object($zbp) && isset($zbp->name) ? self::plain((string) $zbp->name) : '';
        $heading = '' !== $name ? $name : '站点';
        $description = is_object($zbp) && isset($zbp->subname) ? self::plain((string) $zbp->subname) : '';
        if ('' === $description) {
            $description = sprintf('%s 的重要页面和近期文章。', $heading);
        }

        $lines = array();
        $lines[] = '# ' . self::markdownText($heading);
        $lines[] = '';
        $lines[] = '> ' . self::markdownText($description);
        $lines[] = '';
        $lines[] = '此文件列出了本站的主要页面和近期文章，供 AI 助手和智能体使用。';
        $lines[] = '';

        $home = is_object($zbp) && isset($zbp->host) ? rtrim((string) $zbp->host, '/') . '/' : '';
        $pages = array();
        if ('' !== $home) {
            $pages[] = '- [首页](' . self::markdownUrl($home) . ')';
        }
        $categories = self::categoryItems();
        foreach ($categories as $item) {
            $pages[] = self::formatItem($item);
        }
        if (array() !== $pages) {
            $lines[] = '## 重要页面';
            $lines[] = '';
            foreach ($pages as $line) {
                $lines[] = $line;
            }
            $lines[] = '';
        }

        $posts = self::postItems();
        if (array() !== $posts) {
            $lines[] = '## 近期文章';
            $lines[] = '';
            foreach ($posts as $item) {
                $lines[] = self::formatItem($item);
            }
            $lines[] = '';
        }

        $sitemap = static::sitemapUrl();
        if ('' !== $sitemap) {
            $lines[] = '## 站点地图';
            $lines[] = '';
            $lines[] = '- [XML 站点地图](' . self::markdownUrl($sitemap) . ')';
            $lines[] = '';
        }

        return rtrim(implode("\n", $lines)) . "\n";
    }

    public static function analyze(string $content = ''): array
    {
        if ('' === $content) {
            $content = static::content();
        }

        $hasContent = '' !== trim($content);
        $title = '';
        $summary = '';
        $sections = array();
        $links = array();
        $warnings = array();

        $lines = preg_split('/\r\n|\r|\n/', $content);
        if (!is_array($lines)) {
            $lines = array();
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }
            if ('' === $title && preg_match('/^#\s+(.+?)\s*$/', $line, $match)) {
                $title = $match[1];
            }
            if ('' === $summary && preg_match('/^>\s*(.+?)\s*$/', $line, $match)) {
                $summary = $match[1];
            }
            if (preg_match('/^##\s+(.+?)\s*$/', $line, $match)) {
                $sections[] = $match[1];
            }
            if (preg_match_all('/\[([^\]]*)\]\(([^)\s]+)\)/', $line, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $links[] = array('text' => $match[1], 'url' => $match[2]);
                }
            }
        }

        if (!$hasContent) {
            $warnings[] = '没有可用的 llms.txt 内容。';
        } else {
            if ('' === $title) {
                $warnings[] = '缺少一级标题（# 标题）。';
            }
            if ('' === $summary) {
                $warnings[] = '缺少摘要引用块（> 摘要）。';
            }
            if (array() === $sections) {
                $warnings[] = '缺少二级章节标题（## 章节）。';
            }
            if (array() === $links) {
                $warnings[] = '未找到 Markdown 链接。';
            }
            if (strlen($content) > 102400) {
                $warnings[] = 'llms.txt 文件大于 100 KB，某些工具可能会截断它。';
            }
        }

        $checks = array(
            'has_title' => '' !== $title,
            'has_summary' => '' !== $summary,
            'has_sections' => array() !== $sections,
            'has_links' => array() !== $links,
        );

        return array(
            'exists' => $hasContent,
            'valid' => $hasContent && !in_array(false, $checks, true),
            'length' => strlen($content),
            'lines' => count($lines),
            'title' => $title,
            'summary' => $summary,
            'sections' => $sections,
            'links' => $links,
            'link_count' => count($links),
            'checks' => $checks,
            'warnings' => $warnings,
        );
    }

    private static function categoryItems(): array
    {
        global $zbp;

        if (!is_object($zbp) || empty($zbp->categories) || !is_array($zbp->categories)) {
            return array();
        }

        $items = array();
        foreach ($zbp->categories as $category) {
            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
            if (!is_object($category) || (int) $category->Count <= 0) {
                continue;
            }
            $title = self::plain((string) $category->Name);
            $url = trim((string) $category->Url);
            if ('' === $title || '' === $url) {
                continue;
            }
            $items[] = array('title' => $title, 'url' => $url, 'description' => '');
        }

        return $items;
    }

    private static function postItems(): array
    {
        global $zbp;

        if (!is_object($zbp) || !method_exists($zbp, 'GetArticleList')) {
            return array();
        }

        try {
            $posts = $zbp->GetArticleList(
                '*',
                array(array('=', 'log_Status', 0)),
                array('log_PostTime' => 'DESC'),
                self::MAX_ITEMS,
                null,
                false
            );
        } catch (\Throwable $e) {
            return array();
        }

        if (!is_array($posts)) {
            return array();
        }

        $items = array();
        foreach ($posts as $post) {
            if (!is_object($post)) {
                continue;
            }
            $title = self::plain((string) $post->Title);
            $url = trim((string) $post->Url);
            if ('' === $title || '' === $url) {
                continue;
            }
            $excerpt = '' !== trim((string) $post->Intro) ? (string) $post->Intro : (string) $post->Content;
            $description = self::excerpt($excerpt);
            $items[] = array('title' => $title, 'url' => $url, 'description' => $description);
        }

        return $items;
    }

    private static function formatItem(array $item): string
    {
        $line = '- [' . self::markdownText($item['title']) . '](' . self::markdownUrl($item['url']) . ')';
        if ('' !== $item['description']) {
            $line .= '：' . self::markdownText($item['description']);
        }

        return $line;
    }

    private static function excerpt(string $text): string
    {
        $text = self::plain(strip_tags($text));
        if ('' === $text) {
            return '';
        }
        if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > 120) {
            $text = mb_substr($text, 0, 120, 'UTF-8') . '…';
        }

        return $text;
    }

    private static function plain(string $text): string
    {
        $text = strip_tags($text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function markdownText(string $text): string
    {
        $text = str_replace(array('\\', '[', ']'), array('\\\\', '\\[', '\\]'), $text);

        return trim((string) preg_replace('/[\r\n\t]+/', ' ', $text));
    }

    private static function markdownUrl(string $url): string
    {
        $url = trim(str_replace(array("\r", "\n"), '', $url));

        return str_replace(array(' ', ')', '('), array('%20', '%29', '%28'), $url);
    }
}
