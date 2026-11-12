<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Request;
use App\Models\Post;

final class CalendarFilters
{
    public const STATUS_VALUES = ['ide'=>'idea','i_gang'=>'in_progress','til_godkendelse'=>'awaiting_approval','oensker_aendring'=>'changes_requested','godkendt'=>'approved','planlagt'=>'scheduled','udgivet'=>'published'];
    public const STATUS_LABELS = ['ide'=>'Idé','i_gang'=>'I gang','til_godkendelse'=>'Til godkendelse','oensker_aendring'=>'Ønsker ændring','godkendt'=>'Godkendt','planlagt'=>'Planlagt','udgivet'=>'Udgivet'];

    public function __construct(public readonly array $customers, public readonly array $formats, public readonly array $statuses) {}

    public static function fromRequest(Request $request, array $customers): self
    {
        $read = static function(string $key, array $allowed) use ($request): array {
            $raw=$request->query($key);
            if($raw===''||$raw==='all'){return [];}
            $values=array_values(array_unique(explode(',',$raw)));
            if(strlen($raw)>500||array_diff($values,$allowed)){throw new \DomainException('Vælg filtre fra listen.');}
            return $values;
        };
        return new self(array_map('strval',$customers),$read('format',array_keys(Post::TYPES)),$read('status',array_keys(self::STATUS_VALUES)));
    }

    public function matches(array $post, string $except=''): bool
    {
        return ($except==='kunder'||!$this->customers||in_array((string)$post['company_id'],$this->customers,true))
            && ($except==='format'||!$this->formats||in_array($post['type'],$this->formats,true))
            && ($except==='status'||!$this->statuses||in_array($post['status'],array_map(static fn(string $key):string=>self::STATUS_VALUES[$key],$this->statuses),true));
    }

    public function query(): array
    {
        return ['kunder'=>implode(',',$this->customers),'format'=>implode(',',$this->formats),'status'=>implode(',',$this->statuses)];
    }

    public function toggle(string $group, string $value): string
    {
        $current=explode(',',$this->query()[$group]);
        $current=array_values(array_filter($current,static fn(string $v):bool=>$v!==''));
        if($value==='all'){return '';}
        return implode(',',in_array($value,$current,true)?array_values(array_diff($current,[$value])):array_merge($current,[$value]));
    }

    public function counts(array $posts, array $customerIds): array
    {
        $result=['kunder'=>array_fill_keys(array_merge(['all'],array_map('strval',$customerIds)),0),'format'=>array_fill_keys(array_merge(['all'],array_keys(Post::TYPES)),0),'status'=>array_fill_keys(array_merge(['all'],array_keys(self::STATUS_VALUES)),0)];
        $statusKeys=array_flip(self::STATUS_VALUES);
        foreach($posts as $post){
            foreach(['kunder'=>(string)$post['company_id'],'format'=>$post['type'],'status'=>$statusKeys[$post['status']]] as $group=>$value){
                if($this->matches($post,$group)){$result[$group]['all']++;$result[$group][$value]++;}
            }
        }
        return $result;
    }
}
