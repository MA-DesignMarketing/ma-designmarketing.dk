<?php declare(strict_types=1); ?>
<svg class="format-icon" width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
<?php if(in_array($post['type'],['reel','long_reel'],true)): ?><rect x="4" y="5" width="24" height="23" rx="4"/><path d="M4 12h24M10 5l4 7m4-7 4 7m-9 4 7 4-7 4z"/>
<?php elseif($post['type']==='carousel'): ?><rect x="8" y="4" width="20" height="23" rx="3"/><path d="M4 10v15a5 5 0 0 0 5 5h14"/><path d="m11 23 5-6 4 3 5-7"/>
<?php else: ?><rect x="4" y="4" width="24" height="24" rx="3"/><circle cx="12" cy="12" r="2"/><path d="m5 24 7-7 5 4 6-9 5 7"/><?php endif; ?></svg>
