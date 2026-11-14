<?php
declare(strict_types=1);
namespace App\Models;

final class BrandBookItem extends BrandItem
{
    private string $kind;
    public const DEFINITIONS = [
        'colors'=>['brand_colors',['name','color','sort_order']],
        'fonts'=>['brand_fonts',['name','description','google_family','sort_order']],
        'moodboard'=>['moodboard_images',['name','file_id','sort_order']],
        'competitors'=>['competitors',['name','description','strengths','weaknesses','url','featured','sort_order']],
        'materials'=>['brand_materials',['name','description','url','file_id','sort_order']],
    ];
    public function __construct(string $kind)
    {
        if(!isset(self::DEFINITIONS[$kind])){throw new \InvalidArgumentException('Ukendt brandliste.');}
        $this->kind=$kind;
    }
    protected function table(): string { return self::DEFINITIONS[$this->kind][0]; }
    protected function fields(): array { return self::DEFINITIONS[$this->kind][1]; }
}
