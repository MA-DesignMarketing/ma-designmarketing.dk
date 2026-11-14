<?php
declare(strict_types=1);
namespace App\Models;
final class Persona extends BrandItem
{
    protected const TABLE = 'personas';
    protected const FIELDS = ['name','description','details','file_id','sort_order'];
}
