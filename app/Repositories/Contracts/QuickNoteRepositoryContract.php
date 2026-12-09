<?php

namespace App\Repositories\Contracts;

interface QuickNoteRepositoryContract extends BaseRepositoryContract
{
    // Add any model-specific methods here
    
    public function markAsCompleted(int $noteId): bool;
    public function unmarkAsCompleted(int $noteId): bool;
    public function markAsPin(int $noteId): bool;
    public function unmarkAsPin(int $noteId): bool;
}