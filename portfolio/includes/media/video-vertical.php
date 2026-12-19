<?php
declare(strict_types=1);

$item = $block['items'][0];
$item['src'] = $item['poster'];
render_figure($item, 'media-video-vertical');
