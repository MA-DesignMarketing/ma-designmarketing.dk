<?php
declare(strict_types=1);
namespace App\Models;
final class HashtagSet extends BrandItem
{
    protected const TABLE = 'hashtag_sets';
    protected const FIELDS = ['name','hashtags','pillar_id','description','sort_order'];
}
