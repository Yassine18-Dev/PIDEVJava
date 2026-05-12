<?php

namespace App\Service;

use App\Entity\Player;
use App\Entity\Team;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * DiscordNotificationService
 * 
 * Envoie des notifications Discord via Webhook (POST JSON avec embed).
 * IDENTIQUE au service Java DiscordNotificationService.
 */
class DiscordNotificationService
{
    public function __construct(private HttpClientInterface $http)
    {
    }

    /**
     * Notif : un joueur a rejoint l'équipe
     */
    public function notifyPlayerJoined(Team $team, Player $player): bool
    {
        $webhookUrl = $team->getDiscordWebhookUrl();
        if (!$webhookUrl) return false;

        $payload = [
            'embeds' => [[
                'title'       => '🎉 NOUVEAU JOUEUR DANS L\'ÉQUIPE',
                'description' => sprintf(
                    '**%s** vient de rejoindre **%s** !',
                    $player->getUsername() ?? 'Un joueur',
                    $team->getName()
                ),
                'color' => 0x1fb3d2,
                'fields' => [
                    ['name' => '🎮 Pseudo',  'value' => $player->getUsername() ?? '-', 'inline' => true],
                    ['name' => '🏆 Rank',    'value' => $player->getRank() ?? 'Unranked', 'inline' => true],
                    ['name' => '⚡ LP',      'value' => (string) ($player->getLeaguePoints() ?? 0), 'inline' => true],
                    ['name' => '👥 Roster',  'value' => $team->getCurrentPlayers() . '/' . $team->getMaxPlayers(), 'inline' => true],
                    ['name' => '💪 Power',   'value' => (string) $team->getPowerScore(), 'inline' => true],
                    ['name' => '🎯 Jeu',     'value' => strtoupper($team->getGame()), 'inline' => true],
                ],
                'footer' => ['text' => 'ArenaMind • Esport Team Manager'],
                'timestamp' => date('c'),
            ]]
        ];

        return $this->send($webhookUrl, $payload);
    }

    /**
     * Notif : un joueur a quitté l'équipe
     */
    public function notifyPlayerLeft(Team $team, Player $player): bool
    {
        $webhookUrl = $team->getDiscordWebhookUrl();
        if (!$webhookUrl) return false;

        $payload = [
            'embeds' => [[
                'title'       => '🚪 DÉPART DE JOUEUR',
                'description' => sprintf(
                    '**%s** a quitté **%s**',
                    $player->getUsername() ?? 'Un joueur',
                    $team->getName()
                ),
                'color' => 0xed4245,
                'fields' => [
                    ['name' => '👥 Roster actuel', 'value' => $team->getCurrentPlayers() . '/' . $team->getMaxPlayers(), 'inline' => true],
                ],
                'footer' => ['text' => 'ArenaMind • Esport Team Manager'],
                'timestamp' => date('c'),
            ]]
        ];

        return $this->send($webhookUrl, $payload);
    }

    /**
     * Test webhook
     */
    public function testWebhook(string $webhookUrl): bool
    {
        $payload = [
            'embeds' => [[
                'title'       => '✅ Test Webhook ArenaMind',
                'description' => 'Le webhook est correctement configuré ! 🎉',
                'color'       => 0x3ba55d,
                'timestamp'   => date('c'),
            ]]
        ];

        return $this->send($webhookUrl, $payload);
    }

    /**
     * Envoi HTTP POST asynchrone (best-effort)
     */
    private function send(string $url, array $payload): bool
    {
        try {
            $response = $this->http->request('POST', $url, [
                'json'    => $payload,
                'timeout' => 5,
            ]);
            $status = $response->getStatusCode();
            return $status >= 200 && $status < 300;
        } catch (\Throwable $e) {
            // Best-effort : on log mais on ne casse pas l'app
            error_log('Discord webhook failed: ' . $e->getMessage());
            return false;
        }
    }
}
