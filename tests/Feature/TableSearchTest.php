<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enroll;
use App\Models\Post;
use App\Models\User;
use App\Support\Access;
use App\Support\TableSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TableSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Access::seed();
    }

    private function lnd(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Access::LND_ADMIN);

        return $user->fresh();
    }

    private function makePost(string $title, string $type = 'post'): Post
    {
        return Post::create(['user_id' => User::factory()->create()->id, 'title' => $title, 'slug' => str($title)->slug()->toString(), 'post_content' => 'x', 'type' => $type, 'status' => 1]);
    }

    public function test_every_word_must_match_and_wildcards_are_literal(): void
    {
        $this->makePost('Excel pivot tables');
        $this->makePost('Excel charts');
        $this->makePost('Leadership 100% basics');

        $titles = fn (string $q) => TableSearch::apply(Post::query(), $q, ['title'])->pluck('title')->all();

        $this->assertSame(['Excel pivot tables'], $titles('excel pivot'));
        $this->assertCount(2, $titles('excel'));
        $this->assertSame([], $titles('nothing here'));
        $this->assertSame(['Leadership 100% basics'], $titles('100%'));
        $this->assertCount(3, $titles(''));
        $this->assertSame([], $titles('%'.'zzz'));   // a lone percent sign is not "match everything"
    }

    public function test_a_relation_column_is_searched_with_the_relation(): void
    {
        $course = Course::factory()->create(['title' => 'Safety basics']);
        $other = Course::factory()->create(['title' => 'Other']);
        Enroll::create(['user_id' => User::factory()->create(['name' => 'Rima Khan'])->id, 'course_id' => $course->id, 'status' => 'pending', 'enrolled_at' => now()]);
        Enroll::create(['user_id' => User::factory()->create(['name' => 'Sabbir'])->id, 'course_id' => $other->id, 'status' => 'pending', 'enrolled_at' => now()]);

        $this->assertSame(1, TableSearch::apply(Enroll::query(), 'rima', ['student.name', 'course.title'])->count());
        $this->assertSame(1, TableSearch::apply(Enroll::query(), 'safety', ['student.name', 'course.title'])->count());
        $this->assertSame(1, TableSearch::apply(Enroll::query(), 'rima safety', ['student.name', 'course.title'])->count());   // words may match different columns
        $this->assertSame(0, TableSearch::apply(Enroll::query(), 'rima other', ['student.name', 'course.title'])->count());
    }

    public function test_a_list_built_in_code_is_searched_and_paged_on_the_server(): void
    {
        $rows = collect(range(1, 60))->map(fn ($i) => ['name' => "Person $i"]);
        $request = Request::create('/x', 'GET', ['q' => 'person 5', 'page' => 1]);

        $found = TableSearch::collection($rows, $request, fn ($r) => $r['name']);
        $this->assertSame(15, $found->total());   // every word is a substring: 5, 15, 25, 35, 45 and 50 to 59

        $page2 = TableSearch::collection($rows, Request::create('/x', 'GET', ['page' => 2]), fn ($r) => $r['name']);
        $this->assertCount(25, $page2->items());
        $this->assertSame('Person 26', $page2->items()[0]['name']);

        $named = TableSearch::collection($rows, Request::create('/x', 'GET', ['pq' => 'person 60', 'pp' => 1]), fn ($r) => $r['name'], 25, 'pq', 'pp');
        $this->assertSame(1, $named->total());
        $this->assertStringContainsString('pp=', $named->url(2).'pp=');
    }

    public function test_posts_are_searched_on_the_server_and_the_box_keeps_its_text(): void
    {
        $this->makePost('Quarterly results');
        $this->makePost('Holiday notice');

        $res = $this->actingAs($this->lnd())->get(route('posts', ['q' => 'quarterly']))->assertOk();
        $res->assertSee('Quarterly results')->assertDontSee('Holiday notice')->assertSee('value="quarterly"', false)->assertSee('data-live-table', false);
    }

    public function test_enrolment_requests_can_be_searched_by_person_or_course(): void
    {
        $course = Course::factory()->create(['title' => 'Negotiation skills']);
        Enroll::create(['user_id' => User::factory()->create(['name' => 'Tania Rahman', 'email' => 'tania@example.com'])->id, 'course_id' => $course->id, 'status' => 'pending', 'enrolled_at' => now()]);
        Enroll::create(['user_id' => User::factory()->create(['name' => 'Karim Uddin', 'email' => 'karim@example.com'])->id, 'course_id' => Course::factory()->create(['title' => 'Fire safety'])->id, 'status' => 'pending', 'enrolled_at' => now()]);
        $lnd = $this->lnd();

        $this->actingAs($lnd)->get(route('enrollment_requests', ['q' => 'negotiation']))->assertSee('tania@example.com')->assertDontSee('karim@example.com');
        $this->actingAs($lnd)->get(route('enrollment_requests', ['q' => 'karim']))->assertSee('karim@example.com')->assertDontSee('tania@example.com');
        $this->actingAs($lnd)->get(route('enrollment_requests', ['q' => 'nobody']))->assertOk()->assertSee('0');
    }

    public function test_long_lists_are_paged(): void
    {
        foreach (range(1, 45) as $i) {
            $this->makePost("Story $i");
        }
        $lnd = $this->lnd();

        $this->actingAs($lnd)->get(route('posts'))->assertOk()->assertSee('Story 45')->assertDontSee('Story 1<', false)->assertSee('page=2', false);
        $this->actingAs($lnd)->get(route('posts', ['page' => 3]))->assertOk()->assertSee('Story 1<', false);
    }
}
