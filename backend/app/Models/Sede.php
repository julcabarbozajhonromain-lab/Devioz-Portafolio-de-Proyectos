<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Catálogo administrable de sedes activas. */
final class Sede extends Model
{
    protected static string $table = 'sedes';

    public static function activeNames(): array
    {
        return array_map(
            static fn(array $row): string => (string)$row['name'],
            Database::getInstance()->fetchAll('SELECT `name` FROM `sedes` WHERE `active` = 1 ORDER BY `name` ASC')
        );
    }

    public static function isActiveName(string $name): bool
    {
        if ($name === '') return false;
        return (bool)Database::getInstance()->fetchColumn(
            'SELECT 1 FROM `sedes` WHERE `name` = :name AND `active` = 1 LIMIT 1',
            ['name' => $name]
        );
    }
}
