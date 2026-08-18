<?php

namespace App\Support;

use App\Models\Workspace;

class WorkspaceContext
{
    protected static ?int $id = null;

    public static function set(?int $id): void
    {
        self::$id = $id;
    }

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function current(): ?Workspace
    {
        if (! self::$id) {
            return null;
        }

        return Workspace::query()->find(self::$id);
    }

    public static function forget(): void
    {
        self::$id = null;
    }

    public static function isSet(): bool
    {
        return self::$id !== null;
    }
}
