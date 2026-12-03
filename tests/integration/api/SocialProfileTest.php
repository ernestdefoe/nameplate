<?php

namespace ErnestDefoe\Nameplate\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\Test;

/**
 * FoF Social Profile's links in the panel: the two settings reach the forum
 * only with FoF enabled, the links follow FoF's own permission, and a page of
 * twenty posts costs no more queries than a page of one.
 */
class SocialProfileTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    private const LINKS = '[{"title":"GitHub","url":"https://github.com/example","icon":"fab fa-github"}]';

    /** Seeded per test, after the extensions: FoF's migration adds the social_buttons column. */
    private function seed(): void
    {
        $users = [];
        $posts = [];
        foreach (range(2, 21) as $id) {
            $users[] = ['id' => $id, 'username' => "user$id", 'email' => "user$id@machine.local", 'is_email_confirmed' => 1, 'social_buttons' => self::LINKS];
            // Discussion 1 has one post; discussion 2 has twenty, each by a different member.
            $posts[] = ['id' => $id, 'discussion_id' => 2, 'number' => $id - 1, 'created_at' => Carbon::now(), 'user_id' => $id, 'type' => 'comment', 'content' => '<t><p>Post</p></t>'];
        }
        $posts[] = ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'created_at' => Carbon::now(), 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>Post</p></t>'];

        $this->prepareDatabase([
            User::class => $users,
            Discussion::class => [
                ['id' => 1, 'title' => 'One', 'created_at' => Carbon::now(), 'user_id' => 2, 'first_post_id' => 1, 'comment_count' => 1],
                ['id' => 2, 'title' => 'Twenty', 'created_at' => Carbon::now(), 'user_id' => 2, 'first_post_id' => 2, 'comment_count' => 20],
            ],
            Post::class => $posts,
            'group_permission' => [
                ['permission' => 'fof-socialprofile.view', 'group_id' => 3],
            ],
        ]);
    }

    private function forum(): array
    {
        return json_decode((string) $this->send($this->request('GET', '/api'))->getBody(), true)['data']['attributes'];
    }

    /** The authors of a discussion's posts, as a page of the discussion loads them. */
    private function authors(int $discussion, ?int $actor): array
    {
        $response = $this->send(
            $this->request('GET', '/api/posts', $actor ? ['authenticatedAs' => $actor] : [])
                ->withQueryParams(['filter' => ['discussion' => (string) $discussion], 'include' => 'user'])
        );
        $this->assertSame(200, $response->getStatusCode());

        return array_values(array_filter(json_decode((string) $response->getBody(), true)['included'], fn ($i) => $i['type'] === 'users'));
    }

    #[Test]
    public function without_fof_social_profile_the_settings_stay_out_of_the_forum()
    {
        $this->extension('ernestdefoe-nameplate');

        $forum = $this->forum();

        $this->assertArrayNotHasKey('nameplateSocial', $forum);
        $this->assertArrayNotHasKey('nameplateSocialMax', $forum);
    }

    #[Test]
    public function with_fof_social_profile_the_forum_carries_the_defaults()
    {
        $this->extension('fof-socialprofile', 'ernestdefoe-nameplate');
        $this->seed();

        $forum = $this->forum();
        $this->assertTrue($forum['nameplateSocial']);
        $this->assertSame(5, $forum['nameplateSocialMax']);
    }

    #[Test]
    public function the_forum_follows_the_settings()
    {
        $this->extension('fof-socialprofile', 'ernestdefoe-nameplate');
        $this->setting('ernestdefoe-nameplate.show_social', '0');
        $this->setting('ernestdefoe-nameplate.social_max', '3');

        $forum = $this->forum();
        $this->assertFalse($forum['nameplateSocial']);
        $this->assertSame(3, $forum['nameplateSocialMax']);
    }

    #[Test]
    public function the_cap_stays_between_1_and_20()
    {
        $this->extension('fof-socialprofile', 'ernestdefoe-nameplate');
        $this->setting('ernestdefoe-nameplate.social_max', '500');

        $this->assertSame(20, $this->forum()['nameplateSocialMax']);
    }

    #[Test]
    public function the_links_follow_fof_social_profiles_own_permission()
    {
        $this->extension('fof-socialprofile', 'ernestdefoe-nameplate');
        $this->seed();

        // A member (group 3) may view them; a guest may not.
        foreach ($this->authors(1, 3) as $user) {
            $this->assertSame(self::LINKS, $user['attributes']['socialButtons']);
        }
        foreach ($this->authors(1, null) as $user) {
            $this->assertArrayNotHasKey('socialButtons', $user['attributes']);
        }
    }

    #[Test]
    public function twenty_authors_cost_no_more_queries_than_one()
    {
        $this->extension('fof-socialprofile', 'ernestdefoe-nameplate');
        $this->seed();

        $count = function (int $discussion): int {
            $this->authors($discussion, 3); // warm the boot-time queries
            $db = $this->app()->getContainer()->make(ConnectionInterface::class);
            $db->flushQueryLog();
            $db->enableQueryLog();
            $authors = $this->authors($discussion, 3);
            $db->disableQueryLog();
            $this->assertCount($discussion === 1 ? 1 : 20, $authors);

            return count($db->getQueryLog());
        };

        $this->assertSame($count(1), $count(2));
    }
}
