<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use DateTimeImmutable;
use DateTimeZone;

final class ContentPeriod
{
    public static function month(string $value): array
    {
        $zone = new DateTimeZone((string) Config::get('timezone', 'Europe/Copenhagen'));
        if (!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $value) || (int) substr($value, 0, 4) < 1000 || (int) substr($value, 0, 4) > 9998) {
            throw new \DomainException('Vælg en gyldig måned i formatet ÅÅÅÅ-MM.');
        }
        $start = new DateTimeImmutable($value . '-01 00:00:00', $zone);
        $end = $start->modify('+1 month');
        $utc = new DateTimeZone('UTC');
        return ['key' => $value, 'start' => $start, 'end' => $end, 'utc_start' => $start->setTimezone($utc)->format('Y-m-d H:i:s'), 'utc_end' => $end->setTimezone($utc)->format('Y-m-d H:i:s'), 'previous' => $start->modify('-1 month')->format('Y-m'), 'next' => $end->format('Y-m'), 'label' => danish_month($start->format('Y-m-d'))];
    }

    public static function localInput(?string $utc): string
    {
        return $utc === null ? '' : (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone((string) Config::get('timezone', 'Europe/Copenhagen')))->format('Y-m-d\TH:i');
    }

    public static function utcInput(string $local): ?string
    {
        if ($local === '') {
            return null;
        }
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $local) || (int) substr($local, 0, 4)<1000 || (int) substr($local, 0, 4)>9998) {
            throw new \DomainException('Vælg en gyldig udgivelsesdato og tid.');
        }
        $zone = new DateTimeZone((string) Config::get('timezone', 'Europe/Copenhagen'));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $local, $zone);
        if (!$date || $date->format('Y-m-d\TH:i') !== $local) {
            throw new \DomainException('Tidspunktet findes ikke. Kontrollér dato og sommertid.');
        }
        // Et gentaget klokkeslæt ved vintertid skal afklares, ikke vælges tilfældigt.
        $stamp = $date->getTimestamp();
        foreach ([-3600, 3600] as $offset) {
            if ($date->setTimestamp($stamp + $offset)->format('Y-m-d\TH:i') === $local) {
                throw new \DomainException('Dette klokkeslæt forekommer to gange ved vintertid. Vælg et tidspunkt uden for den gentagne time.');
            }
        }
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
