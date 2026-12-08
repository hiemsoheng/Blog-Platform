<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_cannot_open_create_post_page(): void
    {
        $user = User::factory()->create([
            'role' => 'reader',
        ]);

        $response = $this->actingAs($user)->get('/posts/create');

        $response->assertStatus(403);
    }

    public function test_author_can_open_create_post_page(): void
    {
        $user = User::factory()->create([
            'role' => 'author',
        ]);

        $response = $this->actingAs($user)->get('/posts/create');

        $response->assertStatus(200);
    }
    
    public function test_login_page_can_be_opened(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_admin_can_open_create_post_page(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get('/posts/create');

        $response->assertStatus(200);
    }

    public function test_post_requires_title_and_body(): void
    {
        $user = User::factory()->create([
            'role' => 'author',
        ]);

        $response = $this->actingAs($user)->post('/posts', [
            'title' => '',
            'body' => '',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['title', 'body']);
    }

    public function test_reader_can_submit_comment(): void
    {
        $user = User::factory()->create([
            'role' => 'reader',
        ]);

        $post = \App\Models\Post::create([
            'user_id' => User::factory()->create([
                'role' => 'author',
            ])->id,
            'title' => 'Test Post',
            'slug' => 'test-post',
            'body' => 'This is a test post.',
            'status' => 'published',
        ]);

        $response = $this->actingAs($user)->post(
            route('comments.store', $post),
            ['body' => 'This is my test comment.']
        );

        $response->assertRedirect(route('posts.show', $post));

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'body' => 'This is my test comment.',
            'is_approved' => false,
        ]);
    }

    public function test_admin_can_approve_comment(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $author = User::factory()->create([
            'role' => 'author',
        ]);

        $post = \App\Models\Post::create([
            'user_id' => $author->id,
            'title' => 'Test Post',
            'slug' => 'test-post',
            'body' => 'This is a test post.',
            'status' => 'published',
        ]);

        $comment = \App\Models\Comment::create([
            'post_id' => $post->id,
            'user_id' => $admin->id,
            'body' => 'This is a test comment.',
            'is_approved' => false,
        ]);

        $response = $this->actingAs($admin)->patch(
            route('admin.comments.approve', $comment)
        );

        $response->assertRedirect(route('admin.comments.index'));

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'is_approved' => true,
        ]);
    }

    public function test_reader_cannot_approve_comment(): void
    {
        $reader = User::factory()->create([
            'role' => 'reader',
        ]);

        $author = User::factory()->create([
            'role' => 'author',
        ]);

        $post = \App\Models\Post::create([
            'user_id' => $author->id,
            'title' => 'Test Post',
            'slug' => 'test-post',
            'body' => 'This is a test post.',
            'status' => 'published',
        ]);

        $comment = \App\Models\Comment::create([
            'post_id' => $post->id,
            'user_id' => $reader->id,
            'body' => 'Test comment.',
            'is_approved' => false,
        ]);

        $response = $this->actingAs($reader)->patch(
            route('admin.comments.approve', $comment)
        );

        $response->assertStatus(403);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'is_approved' => false,
        ]);
    }

    public function test_admin_can_open_categories_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/categories');

        $response->assertStatus(200);
    }

    public function test_reader_cannot_open_categories_page(): void
    {
        $reader = User::factory()->create([
            'role' => 'reader',
        ]);

        $response = $this->actingAs($reader)->get('/categories');

        $response->assertStatus(403);
    }

    public function test_admin_can_open_tags_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get('/tags');

        $response->assertStatus(200);
    }

    public function test_reader_cannot_open_tags_page(): void
    {
        $reader = User::factory()->create([
            'role' => 'reader',
        ]);

        $response = $this->actingAs($reader)->get('/tags');

        $response->assertStatus(403);
    }

    public function test_post_search_returns_json(): void
    {
        $user = User::factory()->create([
            'role' => 'reader',
        ]);

        $author = User::factory()->create([
            'role' => 'author',
        ]);

        \App\Models\Post::create([
            'user_id' => $author->id,
            'title' => 'Laravel Beginner Guide',
            'slug' => 'laravel-beginner-guide',
            'body' => 'Learn Laravel step by step.',
            'status' => 'published',
        ]);

        $response = $this->actingAs($user)->getJson(
            route('posts.search', ['search' => 'Laravel'])
        );

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'title' => 'Laravel Beginner Guide',
        ]);
    }

    public function test_guest_cannot_access_posts_page(): void
    {
        $response = $this->get('/posts');

        $response->assertRedirect('/login');
    }



    public function test_register_page_can_be_opened(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
            'role' => 'reader',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }
}
