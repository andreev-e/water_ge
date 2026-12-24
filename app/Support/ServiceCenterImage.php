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
     * Все фото центра: первое — главное (превью, og:image), остальные для слайдера.
     *
     * @return array<int, array{key: string, url: string, thumb_url: string, absolute_url: string, author: string, license: string, license_url: string, source: string}>
     */
    public static function allForSlug(?string $slug): array
    {
        if (! $slug) {
            return [];
        }

        $images = config('service_center_images', []);
        // Дубли названий получают слаг с числом: dmanisi-2, kvareli-3.
        $key = self::ALIASES[$slug] ?? preg_replace('/-\d+$/', '', $slug);
        $key = self::ALIASES[$key] ?? $key;

        $credits = $images[$key] ?? [];
        // Одно фото записано в конфиге без вложенного списка и без имени файла: оно равно ключу.
        if (isset($credits['author'])) {
            $credits = [['file' => $key] + $credits];
        }

        $result = [];
        foreach ($credits as $credit) {
            $file = $credit['file'];
            if (! is_file(public_path("images/service-centers/{$file}.jpg"))) {
                continue;
            }

            $url = "/images/service-centers/{$file}.jpg";
            $result[] = [
                'key' => $file,
                'url' => $url,
                'thumb_url' => "/images/service-centers/thumb/{$key}.jpg",
                'absolute_url' => self::BASE_URL . $url,
                'author' => $credit['author'],
                'license' => $credit['license'],
                'license_url' => $credit['license_url'],
                'source' => $credit['source'],
            ];
        }

        return $result;
    }

    /** @return array<int, array<string, string>> */
    public static function allFor(?ServiceCenter $serviceCenter): array
    {
        return self::allForSlug($serviceCenter?->slug);
    }

    /** Главное фото центра. */
    public static function forSlug(?string $slug): ?array
    {
        return self::allForSlug($slug)[0] ?? null;
    }

    /**
     * Фото для Telegram-уведомления: у разных отключений — разные виды района,
     * но у одного отключения всегда одно и то же (повтор отправки не меняет фото).
     */
    public static function for(?ServiceCenter $serviceCenter, int $seed = 0): ?array
    {
        $all = self::allFor($serviceCenter);

        return $all === [] ? null : $all[$seed % count($all)];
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
