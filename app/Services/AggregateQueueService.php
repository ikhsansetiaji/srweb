<?php

namespace App\Services;

use Config\Database;

class AggregateQueueService
{
    public static function isEnabled(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (!is_string($value)) {
            return false;
        }

        return in_array(strtolower(trim($value)), ['1', 't', 'true', 'yes', 'on'], true);
    }

    public static function isQualifiedRequestCount(int $requestCount): bool
    {
        return $requestCount >= 3;
    }

    public static function isAggregatePreferred(int $totalNominal, int $nextRequestNominal): bool
    {
        return $totalNominal > $nextRequestNominal;
    }

    /**
     * Sort aggregated candidates deterministically.
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<string, mixed>|null
     */
    public static function pickTopCandidate(array $candidates): ?array
    {
        if (empty($candidates)) {
            return null;
        }

        self::sortAggregates($candidates);

        return $candidates[0];
    }

    /**
     * Sort aggregates by total nominal and then by the existing queue tie-breakers.
     *
     * @param array<int, array<string, mixed>> $aggregates
     */
    public static function sortAggregates(array &$aggregates): void
    {
        usort($aggregates, static function (array $left, array $right): int {
            $leftTotal = (int) ($left['total_nominal'] ?? 0);
            $rightTotal = (int) ($right['total_nominal'] ?? 0);
            if ($leftTotal !== $rightTotal) {
                return $rightTotal <=> $leftTotal;
            }

            $leftReached = strtotime((string) ($left['reached_at'] ?? '')) ?: 0;
            $rightReached = strtotime((string) ($right['reached_at'] ?? '')) ?: 0;
            if ($leftReached !== $rightReached) {
                return $leftReached <=> $rightReached;
            }

            $leftCount = (int) ($left['request_count'] ?? 0);
            $rightCount = (int) ($right['request_count'] ?? 0);
            if ($leftCount !== $rightCount) {
                return $rightCount <=> $leftCount;
            }

            $leftFirst = strtotime((string) ($left['first_requested_at'] ?? '')) ?: 0;
            $rightFirst = strtotime((string) ($right['first_requested_at'] ?? '')) ?: 0;
            if ($leftFirst !== $rightFirst) {
                return $leftFirst <=> $rightFirst;
            }

            return strcmp((string) ($left['track_key'] ?? ''), (string) ($right['track_key'] ?? ''));
        });
    }

    /**
     * Get requests still waiting, grouped by database song ID like the request records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getWaitingSongAggregates(int $cafeId): array
    {
        $db = Database::connect();
        $aggregates = $db->query(
            <<<SQL
SELECT
    sr.song_id AS track_key,
    MIN(s.id) AS song_id,
    MIN(s.title) AS title,
    MIN(s.artist) AS artist,
    MIN(s.duration) AS duration,
    MIN(s.thumbnail) AS thumbnail,
    COUNT(*) AS request_count,
    SUM(sr.nominal) AS total_nominal,
    MAX(sr.requested_at) AS reached_at,
    MIN(sr.requested_at) AS first_requested_at
FROM song_requests sr
INNER JOIN songs s
    ON s.id = sr.song_id
WHERE sr.cafe_id = ?
  AND sr.status = 'waiting'
GROUP BY sr.song_id
SQL,
            [$cafeId]
        )->getResultArray();

        self::sortAggregates($aggregates);

        return $aggregates;
    }

    /**
     * Get next request from aggregated songs.
     * Songs with at least three waiting requests qualify when their total exceeds
     * the strongest individual request; the aggregate is recalculated on every turn.
     */
    public function getNextSong(int $cafeId): ?array
    {
        $db = Database::connect();

        $qualifiedSongs = $db->query(
            <<<SQL
WITH waiting_requests AS (
    SELECT
        sr.id,
        sr.cafe_id,
        sr.song_id,
        sr.requested_at,
        sr.nominal AS amount,
        s.title,
        s.artist,
        s.duration,
        s.thumbnail,
        s.spotify_url,
        s.preview_url
    FROM song_requests sr
    INNER JOIN songs s
        ON s.id = sr.song_id
    WHERE sr.cafe_id = ?
      AND sr.status = 'waiting'
),
song_stats AS (
    SELECT
        song_id AS track_key,
        song_id,
        MIN(title) AS title,
        MIN(artist) AS artist,
        MIN(duration) AS duration,
        MIN(thumbnail) AS thumbnail,
        MIN(spotify_url) AS spotify_url,
        MIN(preview_url) AS preview_url,
        COUNT(*) AS request_count,
        SUM(amount) AS total_nominal,
        MAX(requested_at) AS reached_at,
        MIN(requested_at) AS first_requested_at
    FROM waiting_requests
    GROUP BY song_id
    HAVING COUNT(*) >= 3
)
SELECT *
FROM song_stats
SQL,
            [$cafeId]
        )->getResultArray();

        $qualifiedSong = self::pickTopCandidate($qualifiedSongs);

        if (empty($qualifiedSong) || empty($qualifiedSong['track_key'])) {
            return null;
        }

        $nextRequest = $db->table('song_requests')
            ->select('nominal')
            ->where('cafe_id', $cafeId)
            ->where('queue_type', 'priority')
            ->where('status', 'waiting')
            ->orderBy('nominal', 'DESC')
            ->orderBy('requested_at', 'ASC')
            ->get()
            ->getRowArray();

        if (!$nextRequest) {
            $nextRequest = $db->table('song_requests')
                ->select('nominal')
                ->where('cafe_id', $cafeId)
                ->where('queue_type', 'fifo')
                ->where('status', 'waiting')
                ->orderBy('requested_at', 'ASC')
                ->get()
                ->getRowArray();
        }

        if (
            $nextRequest
            && !self::isAggregatePreferred(
                (int) $qualifiedSong['total_nominal'],
                (int) $nextRequest['nominal']
            )
        ) {
            return null;
        }

        $request = $db->query(
            <<<SQL
SELECT sr.*, s.title, s.artist, s.duration, s.thumbnail, s.spotify_url, s.preview_url, s.api_song_id
FROM song_requests sr
INNER JOIN songs s
    ON s.id = sr.song_id
WHERE sr.cafe_id = ?
  AND sr.status = 'waiting'
  AND sr.song_id = ?
ORDER BY sr.requested_at ASC, sr.id ASC
LIMIT 1
SQL,
            [$cafeId, (int) $qualifiedSong['song_id']]
        )->getRowArray();

        return $request ?: null;
    }
}
