<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return rtrim((string) App\Core\Config::get('base_url'), '/') . '/' . ltrim($path, '/');
}

function kr(float|int $amount): string
{
    return number_format($amount, 0, ',', '.') . ' kr.';
}

function danish_date(?string $value): string
{
    if ($value === null || $value === '') {
        return 'Ikke angivet';
    }
    $date = new DateTimeImmutable($value);
    $months = [1 => 'januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december'];
    return $date->format('j') . '. ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(App\Core\Csrf::token()) . '">';
}

function decimal_number(float|int|string $amount): string
{
    return rtrim(rtrim(number_format((float) $amount, 2, ',', '.'), '0'), ',');
}

function danish_month(string $value): string
{
    return preg_replace('/^1\. /', '', danish_date(substr($value, 0, 7) . '-01')) ?? '';
}

function local_datetime(?string $value): string
{
    if ($value === null) {
        return 'Ikke angivet';
    }
    $date = (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone((string) App\Core\Config::get('timezone', 'Europe/Copenhagen')));
    return danish_date($date->format('Y-m-d')) . ' kl. ' . $date->format('H:i');
}

function money_number(float|int|string $amount): string
{
    return number_format((float) $amount, (float) $amount === floor((float) $amount) ? 0 : 2, ',', '.');
}

function byte_size(int $bytes): string
{
    if ($bytes >= 1048576) { return decimal_number($bytes / 1048576) . ' MB'; }
    if ($bytes >= 1024) { return decimal_number($bytes / 1024) . ' KB'; }
    return $bytes . ' bytes';
}

function linked_text(string $text): string
{
    $escaped = e($text);
    return preg_replace_callback('~https?://[^\s<>]+~iu', static function(array $match): string {
        $candidate = $match[0];
        // Afslut ved escaped citationstegn/HTML og tegnsætning efter et link.
        $parts = preg_split('/(&quot;|&#0*39;|&lt;|&gt;)/i', $candidate, 2, PREG_SPLIT_DELIM_CAPTURE);
        $url = rtrim($parts[0], '.,;:!?)');
        $suffix = substr($candidate, strlen($url));
        $raw = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        $parsed = parse_url($raw);
        if (!filter_var($raw, FILTER_VALIDATE_URL) || !in_array(strtolower($parsed['scheme']??''), ['http','https'], true) || empty($parsed['host'])) { return $candidate; }
        return '<a href="'.e($raw).'" target="_blank" rel="noopener noreferrer nofollow">'.$url.'</a>'.$suffix;
    }, $escaped) ?? $escaped;
}

function grid_date(?string $utc): string
{
    if(!$utc){return '';}
    $day=(new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone((string)App\Core\Config::get('timezone','Europe/Copenhagen')));
    $months=[1=>'jan',2=>'feb',3=>'mar',4=>'apr',5=>'maj',6=>'jun',7=>'jul',8=>'aug',9=>'sep',10=>'okt',11=>'nov',12=>'dec'];
    return $day->format('j').'. '.$months[(int)$day->format('n')];
}
