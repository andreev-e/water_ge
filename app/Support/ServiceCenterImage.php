<?php

namespace App\Support;

use App\Models\ServiceCenter;

/**
 * Фото сервисного центра — вид района или его главная достопримечательность.
 * Файлы лежат в public/images/service-centers, автор и лицензия — в config/service_center_images.php:
 * свободные лицензии требуют показывать автора рядом с фото.
 */
class ServiceCenterImage
{
    public const BASE_URL = 'https://water.andreev-e.ru';

    /** Слаги центров, у которых нет своего фото или которые названы иначе, чем файл. */
    private const ALIASES = [
        'akhmeti' => 'akhmeta',
        'kelvachauri' => 'khelvachauri',
        'terjoli' => 'terjola',
        'tsnor' => 'tsnori',
        'stepantsminda' => 'kazbegi',
        'signakhi' => 'signakhi',
        'tbilisi-gardabani' => 'tbilisi',
        'abasha-i-senaki' => 'abasha',
        'senaki-i-abasha' => 'abasha',
        'akhalkalaki-ninotsminda' => 'akhalkalaki',
        'shuakhevi-keda' => 'shuakhevi',
    ];

    /**
     * @return array{key: string, path: string, url: string, thumb_url: string, absolute_url: string, author: string, license: string, license_url: string, source: string}|null
     */
    public static function forSlug(?string $slug): ?array
    {
        if (! $slug) {
            return null;
        }

        $images = config('service_center_images', []);
        // Дубли названий получают слаг с числом: dmanisi-2, kvareli-3.
        $key = self::ALIASES[$slug] ?? preg_replace('/-\d+$/', '', $slug);
        $key = self::ALIASES[$key] ?? $key;

        if (! isset($images[$key]) || ! is_file(public_path("images/service-centers/{$key}.jpg"))) {
            return null;
        }

        $url = "/images/service-centers/{$key}.jpg";

        return ['key' => $key, 'path' => public_path($url), 'url' => $url, 'thumb_url' => "/images/service-centers/thumb/{$key}.jpg", 'absolute_url' => self::BASE_URL . $url] + $images[$key];
    }

    public static function for(?ServiceCenter $serviceCenter): ?array
    {
        return self::forSlug($serviceCenter?->slug);
    }

    /** Подпись «Фото: автор, лицензия» для Telegram (HTML), коротко, со ссылками. */
    public static function telegramCredit(array $image): string
    {
        $author = '<a href="' . e($image['source']) . '">' . e($image['author']) . '</a>';
        $license = $image['license_url']
            ? '<a href="' . e($image['license_url']) . '">' . e($image['license']) . '</a>'
            : e($image['license']);

        return '📷 ' . $author . ', ' . $license;
    }
}
