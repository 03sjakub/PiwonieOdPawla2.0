<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class VisitRepository extends BaseRepository
{
    public function add(string $visitor, string $page, ?string $slug, ?string $referrer, string $visitedAt): void
    {
        $this->insertQuery(
            "INSERT INTO visits (visitor, page, slug, referrer, visitedAt) VALUES (?, ?, ?, ?, ?)",
            [$visitor, $page, $slug, $referrer, $visitedAt]
        );
    }

    public function deleteOlderThan(string $date): void
    {
        $this->deleteQuery("DELETE FROM visits WHERE visitedAt < ?", [$date]);
    }

    public function currentPages(string $since): array
    {
        return $this->select(
            "SELECT v.page, s.peonyName, COUNT(*) AS visitors
             FROM visits v
             JOIN (SELECT MAX(id) AS id FROM visits WHERE visitedAt >= ? GROUP BY visitor) latest ON latest.id = v.id
             LEFT JOIN storage s ON s.slug = v.slug
             GROUP BY v.page, s.peonyName
             ORDER BY visitors DESC, v.page",
            [$since]
        );
    }

    public function days(string $since): array
    {
        return $this->select(
            "SELECT DATE(visitedAt) AS day, COUNT(DISTINCT visitor) AS visitors, COUNT(*) AS views
             FROM visits WHERE visitedAt >= ? GROUP BY DATE(visitedAt)",
            [$since]
        );
    }

    public function topProducts(string $since, int $limit): array
    {
        return $this->select(
            "SELECT s.peonyName AS name, COUNT(DISTINCT v.visitor) AS visitors
             FROM visits v JOIN storage s ON s.slug = v.slug
             WHERE v.visitedAt >= ? GROUP BY s.peonyId, s.peonyName
             ORDER BY visitors DESC, name LIMIT ?",
            [$since, $limit]
        );
    }

    public function topReferrers(string $since, int $limit): array
    {
        return $this->select(
            "SELECT referrer AS name, COUNT(DISTINCT visitor) AS visitors
             FROM visits WHERE visitedAt >= ? AND referrer IS NOT NULL
             GROUP BY referrer ORDER BY visitors DESC, name LIMIT ?",
            [$since, $limit]
        );
    }

    public function latest(int $limit): array
    {
        return $this->select(
            "SELECT v.page, s.peonyName, v.visitedAt
             FROM visits v LEFT JOIN storage s ON s.slug = v.slug
             ORDER BY v.id DESC LIMIT ?",
            [$limit]
        );
    }
}