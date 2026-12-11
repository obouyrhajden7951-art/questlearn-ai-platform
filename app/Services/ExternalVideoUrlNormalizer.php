<?php

namespace App\Services;

/**
 * Normalise et valide les URLs de vidéos externes (YouTube/Vimeo).
 *
 * Politique fermée : seuls les domaines de config/pedagogie.php
 * (videos_externes.domaines_autorises) sont acceptés, en HTTPS uniquement.
 * Le résultat est toujours une URL d'intégration (embed), jamais l'URL
 * d'origine ni une URL arbitraire. Aucun appel réseau n'est effectué.
 */
class ExternalVideoUrlNormalizer
{
    /**
     * Retourne l'URL d'intégration normalisée, ou null si l'URL est refusée.
     */
    public function normalize(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));
        if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        $path = (string) ($parts['path'] ?? '');

        $allowed = array_map(
            fn (string $domain): string => strtolower(ltrim($domain, 'www.')),
            (array) config('pedagogie.videos_externes.domaines_autorises', [])
        );

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) && in_array($host, $allowed, true)) {
            $videoId = $this->youtubeId($path, $parts['query'] ?? '');

            return $videoId !== null
                ? 'https://www.youtube-nocookie.com/embed/'.$videoId
                : null;
        }

        if ($host === 'youtu.be' && in_array($host, $allowed, true)) {
            $videoId = trim($path, '/');
            if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
                return 'https://www.youtube-nocookie.com/embed/'.$videoId;
            }

            return null;
        }

        if (($host === 'player.vimeo.com' || $host === 'vimeo.com') && in_array($host, $allowed, true)) {
            if (preg_match('#^/(?:video/)?(\d+)/?$#', $path, $matches)) {
                return 'https://player.vimeo.com/video/'.$matches[1];
            }

            return null;
        }

        return null;
    }

    private function youtubeId(string $path, string $query): ?string
    {
        if (preg_match('#^/(?:embed|shorts)/([A-Za-z0-9_-]{6,20})/?$#', $path, $matches)) {
            return $matches[1];
        }

        if ($path === '/watch') {
            parse_str($query, $params);
            $videoId = $params['v'] ?? null;
            if (is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
                return $videoId;
            }
        }

        return null;
    }
}
