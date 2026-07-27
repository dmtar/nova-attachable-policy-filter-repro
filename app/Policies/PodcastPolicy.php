<?php

namespace App\Policies;

use App\Models\Podcast;
use App\Models\Tag;
use App\Models\User;

class PodcastPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Podcast $podcast): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Podcast $podcast): bool
    {
        return true;
    }

    public function attachAnyTag(User $user, Podcast $podcast): bool
    {
        return true;
    }

    public function attachTag(User $user, Podcast $podcast, Tag $tag): bool
    {
        return $podcast->category === $tag->category;
    }

    public function detachTag(User $user, Podcast $podcast, Tag $tag): bool
    {
        return true;
    }
}
