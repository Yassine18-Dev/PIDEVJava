<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * DataDragonService — Récupère les champions LoL et agents Valorant
 * IDENTIQUE au service Java
 */
class DataDragonService
{
    private const VERSION_URL    = 'https://ddragon.leagueoflegends.com/api/versions.json';
    private const CHAMPIONS_URL  = 'https://ddragon.leagueoflegends.com/cdn/%s/data/en_US/champion.json';
    private const CHAMPION_IMG   = 'https://ddragon.leagueoflegends.com/cdn/%s/img/champion/%s.png';
    private const AGENTS_URL     = 'https://valorant-api.com/v1/agents?isPlayableCharacter=true';

    public function __construct(
        private HttpClientInterface $http,
        private CacheInterface $cache
    ) {}

    /**
     * Récupère tous les champions LoL avec leurs portraits
     */
    public function fetchAllChampions(): array
    {
        return $this->cache->get('datadragon.champions', function (ItemInterface $item) {
            $item->expiresAfter(86400); // 24h

            try {
                $version = $this->fetchLatestVersion();
                $resp = $this->http->request('GET', sprintf(self::CHAMPIONS_URL, $version), ['timeout' => 30]);
                $data = $resp->toArray()['data'] ?? [];

                $list = [];
                foreach ($data as $id => $champ) {
                    $list[] = [
                        'id'        => $id,
                        'name'      => $champ['name'],
                        'title'     => $champ['title'],
                        'blurb'     => $champ['blurb'],
                        'tags'      => $champ['tags'] ?? [],
                        'role'      => $champ['tags'][0] ?? 'Unknown',
                        'imageUrl'  => sprintf(self::CHAMPION_IMG, $version, $id),
                    ];
                }
                usort($list, fn($a, $b) => strcmp($a['name'], $b['name']));
                return $list;
            } catch (\Throwable $e) {
                return $this->getOfflineChampionsFallback();
            }
        });
    }

    /**
     * Récupère tous les agents Valorant
     */
    public function fetchAllAgents(): array
    {
        return $this->cache->get('datadragon.agents', function (ItemInterface $item) {
            $item->expiresAfter(86400);

            try {
                $resp = $this->http->request('GET', self::AGENTS_URL, ['timeout' => 30]);
                $data = $resp->toArray()['data'] ?? [];

                $list = [];
                foreach ($data as $agent) {
                    $list[] = [
                        'id'       => $agent['uuid'],
                        'name'     => $agent['displayName'],
                        'title'    => $agent['developerName'] ?? '',
                        'blurb'    => $agent['description'] ?? '',
                        'tags'     => isset($agent['role']) ? [$agent['role']['displayName']] : [],
                        'role'     => $agent['role']['displayName'] ?? 'Unknown',
                        'imageUrl' => $agent['displayIcon'] ?? '',
                    ];
                }
                usort($list, fn($a, $b) => strcmp($a['name'], $b['name']));
                return $list;
            } catch (\Throwable $e) {
                return $this->getOfflineAgentsFallback();
            }
        });
    }

    public function fetchByGame(string $game): array
    {
        $game = strtolower($game);
        if (in_array($game, ['lol', 'league of legends'])) return $this->fetchAllChampions();
        if ($game === 'valorant') return $this->fetchAllAgents();
        return [];
    }

    public function getRoles(string $game): array
    {
        $game = strtolower($game);
        if ($game === 'lol') return ['All', 'Fighter', 'Mage', 'Assassin', 'Tank', 'Marksman', 'Support'];
        if ($game === 'valorant') return ['All', 'Duelist', 'Sentinel', 'Initiator', 'Controller'];
        return ['All'];
    }

    private function fetchLatestVersion(): string
    {
        try {
            $resp = $this->http->request('GET', self::VERSION_URL, ['timeout' => 10]);
            $versions = $resp->toArray();
            return $versions[0] ?? '14.20.1';
        } catch (\Throwable $e) {
            return '14.20.1';
        }
    }

    /**
     * Fallback : 20 champions populaires si l'API est down
     */
    private function getOfflineChampionsFallback(): array
    {
        $v = '14.20.1';
        $champions = [
            ['Aatrox', 'the Darkin Blade', ['Fighter', 'Tank']],
            ['Ahri', 'the Nine-Tailed Fox', ['Mage', 'Assassin']],
            ['Akali', 'the Rogue Assassin', ['Assassin']],
            ['Ashe', 'the Frost Archer', ['Marksman', 'Support']],
            ['Caitlyn', 'the Sheriff of Piltover', ['Marksman']],
            ['Darius', 'the Hand of Noxus', ['Fighter', 'Tank']],
            ['Ezreal', 'the Prodigal Explorer', ['Marksman', 'Mage']],
            ['Garen', 'The Might of Demacia', ['Fighter', 'Tank']],
            ['Jinx', 'the Loose Cannon', ['Marksman']],
            ['Lux', 'the Lady of Luminosity', ['Mage', 'Support']],
            ['Riven', 'the Exile', ['Fighter', 'Assassin']],
            ['Thresh', 'the Chain Warden', ['Support', 'Fighter']],
            ['Vayne', 'the Night Hunter', ['Marksman', 'Assassin']],
            ['Yasuo', 'the Unforgiven', ['Fighter', 'Assassin']],
            ['Yone', 'the Unforgotten', ['Assassin', 'Fighter']],
            ['Zed', 'the Master of Shadows', ['Assassin']],
        ];

        $list = [];
        foreach ($champions as [$name, $title, $tags]) {
            $list[] = [
                'id' => $name,
                'name' => $name,
                'title' => $title,
                'blurb' => '',
                'tags' => $tags,
                'role' => $tags[0],
                'imageUrl' => sprintf(self::CHAMPION_IMG, $v, $name),
            ];
        }
        return $list;
    }

    private function getOfflineAgentsFallback(): array
    {
        $agents = [
            ['Jett', 'Duelist'], ['Phoenix', 'Duelist'], ['Reyna', 'Duelist'],
            ['Sage', 'Sentinel'], ['Cypher', 'Sentinel'], ['Sova', 'Initiator'],
            ['Brimstone', 'Controller'], ['Omen', 'Controller'], ['Viper', 'Controller']
        ];
        $list = [];
        foreach ($agents as [$name, $role]) {
            $list[] = [
                'id' => $name,
                'name' => $name,
                'title' => 'Valorant Agent',
                'blurb' => '',
                'tags' => [$role],
                'role' => $role,
                'imageUrl' => "https://api.dicebear.com/7.x/bottts/png?seed={$name}",
            ];
        }
        return $list;
    }
}
