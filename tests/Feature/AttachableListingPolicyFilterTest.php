<?php

namespace Tests\Feature;

use App\Models\Podcast;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttachableListingPolicyFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachable_listing_is_filtered_by_the_parent_policys_attach_ability(): void
    {
        $user = User::factory()->create();

        $podcast = Podcast::create(['title' => 'The Tech Show', 'category' => 'tech']);
        $techTag = Tag::create(['name' => 'PHP', 'category' => 'tech']);
        $musicTag = Tag::create(['name' => 'Jazz', 'category' => 'music']);

        $response = $this->actingAs($user)->getJson(
            "/nova-api/podcasts/{$podcast->id}/attachable/tags"
            . '?component=belongs-to-many-field&viaRelationship=tags&first=false&search='
        )->assertSuccessful();

        $offeredIds = collect($response->json('resources'))->pluck('value')->map(fn ($v) => (int) $v)->all();

        $this->assertContains($techTag->id, $offeredIds, 'Tag allowed by PodcastPolicy::attachTag must be offered');

        $this->assertNotContains(
            $musicTag->id,
            $offeredIds,
            'Tag forbidden by PodcastPolicy::attachTag must not be offered in the attach select. '
            . 'Nova 4 filtered each candidate through the parent policy (PodcastPolicy::attachTag); '
            . 'Nova 5 consults TagPolicy::attachPodcast instead, which does not exist, so nothing is filtered — '
            . 'while the attach POST still enforces PodcastPolicy::attachTag and rejects the offered option with 401.'
        );
    }
}
