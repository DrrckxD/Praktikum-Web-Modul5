<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    private function manga(string $title = 'Berserk'): Media
    {
        return Media::create([
            'title' => $title, 'type' => 'manga', 'genre' => 'Dark Fantasy', 'rating' => 9.4, 'chapters' => 380,
        ]);
    }

    private function creator(): User
    {
        $user = User::factory()->create();
        $user->role = User::ROLE_CREATOR;
        $user->save();

        return $user;
    }

    private function as(User $user): static
    {
        return $this->withToken(auth('api')->login($user));
    }

    public function test_register_always_creates_role_user(): void
    {
        $payload = ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'rahasia123', 'role' => 'creator'];

        $this->postJson('/api/auth/register', $payload)
            ->assertCreated()
            ->assertJsonPath('data.role', 'user')
            ->assertJsonMissingPath('data.password');

        $this->assertSame('user', User::sole()->role);
        $this->postJson('/api/auth/register', $payload)->assertJsonValidationErrors('email');
    }

    public function test_login_me_logout_invalidates_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'salah'])->assertUnauthorized();
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->json('access_token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        // Buang user yang masih tersimpan di guard, seperti pada request baru
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_protected_routes_reject_guests(): void
    {
        $media = $this->manga();

        // Tanpa header Accept pun harus 401 JSON, bukan redirect
        $this->get('/api/auth/me')->assertUnauthorized();
        $this->post('/api/creator/media')->assertUnauthorized();
        $this->deleteJson("/api/creator/media/$media->id")->assertUnauthorized();
        $this->getJson('/api/users')->assertUnauthorized();
        $this->withToken('token-palsu')->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_public_catalog(): void
    {
        $media = $this->manga();

        $this->getJson('/api/media?search=bers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/media/$media->id")->assertOk()->assertJsonMissingPath('data.users');
        $this->getJson('/api/media/999')->assertNotFound();
        $this->postJson('/api/media', [])->assertStatus(405);
    }

    public function test_role_user_cannot_use_creator_studio(): void
    {
        $media = $this->manga();
        $this->as(User::factory()->create());

        $this->getJson('/api/creator/media')->assertForbidden();
        $this->postJson('/api/creator/media', [])->assertForbidden();
        $this->getJson("/api/creator/media/$media->id")->assertForbidden();
        $this->patchJson("/api/creator/media/$media->id", ['rating' => 1])->assertForbidden();
        $this->deleteJson("/api/creator/media/$media->id")->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
    }

    public function test_creator_crud(): void
    {
        $this->as($this->creator());

        $id = $this->postJson('/api/creator/media', [
            'title' => 'Frieren', 'type' => 'anime', 'genre' => 'Fantasy', 'rating' => 9.3, 'episodes' => 28,
        ])->assertCreated()->assertJsonPath('data.thumbnail_url', null)->json('data.id');

        $this->getJson('/api/creator/media')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/creator/media/$id")->assertOk()->assertJsonPath('data.users', []);
        $this->patchJson("/api/creator/media/$id", ['rating' => 9.5])->assertOk()->assertJsonPath('data.rating', 9.5);
        $this->deleteJson("/api/creator/media/$id")->assertOk();
        $this->getJson("/api/creator/media/$id")->assertNotFound();
    }

    public function test_media_validation(): void
    {
        $this->manga();
        $this->as($this->creator());

        $this->postJson('/api/creator/media', ['title' => ''])->assertJsonValidationErrors(['title', 'type']);

        $this->postJson('/api/creator/media', [
            'title' => 'Berserk', 'type' => 'manga', 'genre' => 'x', 'rating' => 1, 'chapters' => 1,
        ])->assertJsonValidationErrors('title');

        $this->postJson('/api/creator/media', [
            'title' => 'Lain', 'type' => 'drama', 'genre' => 'x', 'rating' => 11,
        ])->assertJsonValidationErrors(['rating', 'episodes', 'runtime']);
    }

    public function test_update_keeps_own_title_and_requires_fields_when_type_changes(): void
    {
        $media = $this->manga();
        $this->as($this->creator());
        $url = "/api/creator/media/$media->id";

        $this->patchJson($url, ['title' => 'Berserk'])->assertOk();
        $this->patchJson($url, ['chapters' => null])->assertJsonValidationErrors('chapters');
        $this->patchJson($url, ['type' => 'anime'])->assertJsonValidationErrors('episodes');
        $this->patchJson($url, ['type' => 'anime', 'episodes' => 25])->assertOk();

        $this->assertNull($media->fresh()->chapters);
    }

    public function test_thumbnail_upload_replace_and_delete(): void
    {
        Storage::fake('public');
        $media = $this->manga();
        $this->as($this->creator());
        $url = "/api/creator/media/$media->id";

        $this->patchJson($url, ['thumbnail' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertJsonValidationErrors('thumbnail');
        $this->patchJson($url, ['thumbnail' => UploadedFile::fake()->create('a.png', 3000, 'image/png')])
            ->assertJsonValidationErrors('thumbnail');

        // Tanpa ekstensi GD, jadi pakai create() dengan MIME gambar (bukan image())
        $first = $this->patchJson($url, ['thumbnail' => UploadedFile::fake()->create('a.png', 10, 'image/png')])
            ->assertOk()->json('data.thumbnail_path');
        Storage::disk('public')->assertExists($first);

        $second = $this->patchJson($url, ['thumbnail' => UploadedFile::fake()->create('b.jpg', 10, 'image/jpeg')])
            ->assertOk()->json('data.thumbnail_path');
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->deleteJson($url)->assertOk();
        Storage::disk('public')->assertMissing($second);
    }

    public function test_user_collection(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $media = $this->manga();
        $url = "/api/users/$user->id/collection";
        $this->as($user);

        $this->postJson($url, ['media_id' => $media->id])->assertCreated();
        $this->postJson($url, ['media_id' => $media->id])->assertStatus(409);
        $this->postJson($url, ['media_id' => 999])->assertJsonValidationErrors('media_id');
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/users/$user->id")->assertJsonPath('data.collection.0.title', 'Berserk');
        $this->getJson("/api/users/$other->id")->assertForbidden();
        $this->getJson("/api/users/$other->id/collection")->assertForbidden();
        $this->deleteJson("$url/$media->id")->assertOk();
        $this->deleteJson("$url/$media->id")->assertNotFound();
    }
}
