<?php

namespace App\Service;

/**
 * AvatarService — Génère des avatars gaming via DiceBear
 * IDENTIQUE au service Java AvatarService
 */
class AvatarService
{
    private const BASE_URL = 'https://api.dicebear.com/7.x';
    private const STYLES = [
        'adventurer', 'avataaars', 'bottts', 'fun-emoji',
        'lorelei', 'micah', 'miniavs', 'personas', 'pixel-art'
    ];

    /**
     * Génère un avatar aléatoire
     */
    public function generateRandomAvatarUrl(): string
    {
        $style = self::STYLES[array_rand(self::STYLES)];
        $seed = bin2hex(random_bytes(8));
        return sprintf('%s/%s/png?seed=%s&size=200', self::BASE_URL, $style, $seed);
    }

    /**
     * Génère un avatar déterministe basé sur un username
     */
    public function generateFromUsername(string $username): string
    {
        $style = 'avataaars';
        $seed = urlencode(strtolower($username));
        return sprintf('%s/%s/png?seed=%s&size=200', self::BASE_URL, $style, $seed);
    }

    /**
     * Liste des styles disponibles
     */
    public function getStyles(): array
    {
        return self::STYLES;
    }
}
