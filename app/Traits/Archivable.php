<?php

namespace App\Traits;

use App\Scopes\ArchivedScope;

trait Archivable
{
    /**
     * Boot the Archivable trait for the model.
     */
    public static function bootArchivable(): void
    {
        static::addGlobalScope(new ArchivedScope);
    }

    /**
     * Archive the model record.
     */
    public function archive(): bool
    {
        $this->is_archived = true;
        $this->archived_at = now();
        return $this->save();
    }

    /**
     * Restore the archived model record.
     */
    public function restoreFromArchive(): bool
    {
        $this->is_archived = false;
        $this->archived_at = null;
        return $this->save();
    }
}
