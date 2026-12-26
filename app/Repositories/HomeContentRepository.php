<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class HomeContentRepository extends BaseRepository
{
    public function getAll(): array
    {
        $rows = $this->select("SELECT `name`, `content` FROM homecontent");
        $content = [];

        foreach ($rows as $row) {
            $value = json_decode($row['content'], true);
            $content[$row['name']] = is_array($value) ? $value : [];
        }

        return $content;
    }

    public function save(string $name, array $content): void
    {
        $this->updateQuery(
            "INSERT INTO homecontent (`name`, `content`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `content` = VALUES(`content`)",
            [$name, json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]
        );
    }
}