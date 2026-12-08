<?php

/*
 * Converts the CampusSetuERP guides (Markdown) to simple, printable HTML pages for the Start Menu.
 * Usage: php md2html.php <path to vendor/autoload.php> <docs folder>
 */

require $argv[1];

use League\CommonMark\GithubFlavoredMarkdownConverter;

$dir = rtrim($argv[2], '/\\');
$converter = new GithubFlavoredMarkdownConverter(['html_input' => 'escape', 'allow_unsafe_links' => false]);
$css = 'body{font-family:"Segoe UI",Arial,sans-serif;max-width:900px;margin:24px auto;padding:0 20px;color:#222;line-height:1.55}'
    .'h1{color:#0d47a1;border-bottom:3px solid #00897b;padding-bottom:6px}h2{color:#0d47a1;margin-top:28px}h3{color:#00695c}'
    .'table{border-collapse:collapse;margin:12px 0;width:100%}th,td{border:1px solid #ccc;padding:6px 8px;text-align:left;vertical-align:top}th{background:#e8f0fe}'
    .'code{background:#f3f3f3;padding:1px 4px;border-radius:3px}pre{background:#f3f3f3;padding:10px;overflow-x:auto}'
    .'.foot{margin-top:40px;color:#777;font-size:12px;border-top:1px solid #ddd;padding-top:8px}@media print{body{margin:0}}';
$count = 0;
foreach (glob($dir.'/*.md') as $md) {
    $text = file_get_contents($md);
    $title = preg_match('/^#\s+(.+)$/m', $text, $m) ? trim($m[1]) : basename($md, '.md');
    $body = $converter->convert($text)->getContent();
    $html = "<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>".htmlspecialchars($title)."</title><style>{$css}</style></head><body>\n"
        .$body."\n<div class=\"foot\">CampusSetuERP &middot; SAISCOM &ndash; AI SaaS LAB &middot; saiscom.in</div></body></html>\n";
    file_put_contents(substr($md, 0, -3).'.html', $html);
    $count++;
}
echo "{$count} guides converted\n";
