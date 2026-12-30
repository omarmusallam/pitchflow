<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

class WorkspaceService
{
    public function createDefaultForUser(User $user): Workspace
    {
        // Leave room for the suffixes in columns of 255 characters.
        $workspaceName = Str::limit($user->name, 200, '')."'s Workspace";

        $baseSlug = Str::limit(Str::slug($user->name), 200, '');
        $baseSlug = ltrim($baseSlug.'-workspace', '-');
        $slug = $baseSlug;
        $counter = 1;

        while (Workspace::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return Workspace::create([
            'owner_id' => $user->id,
            'name' => $workspaceName,
            'slug' => $slug,
        ]);
    }
}
