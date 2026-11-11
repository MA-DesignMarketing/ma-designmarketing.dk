<?php
declare(strict_types=1);

$color=isset($pillar['color'])&&preg_match('/^#[0-9a-fA-F]{6}$/D',$pillar['color'])?$pillar['color']:'#332620'; ?>
<svg class="pillar-dot" width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><circle cx="6" cy="6" r="5" fill="<?= e($color) ?>" stroke="#332620" stroke-width="1"/></svg>
