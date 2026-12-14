<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Http\Controllers\DropboxConnectController;
use App\Models\MediaStore;
use App\Models\User;
use App\Services\DropboxStorage;
use App\Services\HotelMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class DropboxStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    private function simulate(int $free = 500000000): void
    {
        Http::fake([
            DropboxStorage::TOKEN => Http::response(['access_token' => 'mock-access', 'refresh_token' => 'mock-refresh', 'account_id' => 'mock-account', 'scope' => DropboxStorage::SCOPES]),
            '*/users/get_space_usage' => Http::response(['used' => 2000000000 - $free, 'allocation' => ['allocated' => 2000000000]]),
            '*/files/get_metadata' => Http::sequence()->push(['error' => ['path' => ['.tag' => 'not_found']]], 409)->whenEmpty(Http::response(['.tag' => 'folder'])),
            '*/files/create_folder_v2' => Http::response(['metadata' => ['name' => 'афалина']]),
            '*/files/upload' => Http::response(['size' => 3]),
            '*/files/download' => Http::response('abc', 206, ['Content-Range' => 'bytes 0-2/9', 'Content-Length' => '3']),
            '*/files/delete_v2' => Http::response([]),
        ]);
    }

    private function connect(): void
    {
        $url = DropboxConnectController::begin('examplekey', 'афалина');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame('offline', $query['token_access_type']);
        $this->get(route('dropbox.callback', ['state' => $query['state'], 'code' => 'test-code']))->assertRedirect()->assertSessionHas('dropbox_ready');
    }

    public function test_manager_connects_and_saves_then_can_return_to_local_without_breaking_media(): void
    {
        $this->simulate();
        $this->connect();
        $this->assertFalse(MediaStore::current()->enabled);
        $this->assertStringNotContainsString('mock-refresh', DB::table('media_stores')->value('credentials'));
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'storage'])->assertDontSee('mock-refresh')
            ->set('data.media.driver', 'dropbox')->call('checkDropbox')->assertHasNoErrors()
            ->call('save')->assertHasNoErrors();
        $this->assertTrue(MediaStore::current()->enabled);
        $file = HotelMedia::put('room-unit-videos/sample.mp4', 'abc', 'video/mp4');
        $this->assertStringStartsWith('dropbox/', $file);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/upload') && $req->body() === 'abc' && json_decode($req->header('Dropbox-API-Arg')[0], true)['path'] === '/афалина/room-unit-videos/sample.mp4');
        $page->set('data.media.driver', 'local')->call('save')->assertHasNoErrors();
        $this->assertFalse(MediaStore::current()->enabled);
        $this->get(HotelMedia::url($file), ['Range' => 'bytes=0-2'])->assertStatus(206)->assertStreamedContent('abc');
        HotelMedia::delete($file);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/delete_v2'));
    }

    public function test_storage_form_requires_valid_folder_and_redirects_to_dropbox(): void
    {
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'storage'])->set('data.media.driver', 'dropbox')
            ->set('data.media.app_key', 'examplekey')->set('data.media.folder', '../bad')
            ->call('connectDropbox')->assertHasErrors(['data.media.folder']);
        $page->set('data.media.folder', 'афалина')->call('connectDropbox')->assertHasNoErrors()->assertRedirect();
        Http::assertNothingSent();
    }

    public function test_wrong_state_is_rejected_before_exchange(): void
    {
        DropboxConnectController::begin('examplekey', 'афалина');
        $this->get(route('dropbox.callback', ['state' => 'wrong', 'code' => 'test-code']))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_low_space_blocks_upload(): void
    {
        $this->simulate(100000000);
        $this->connect();
        MediaStore::configure(array_replace(MediaStore::formValues(), ['driver' => 'dropbox']));
        try {
            HotelMedia::put('rooms/sample.webp', 'abc', 'image/webp');
            $this->fail();
        } catch (ValidationException) {
            Http::assertNotSent(fn ($req) => str_ends_with($req->url(),'/upload'));
        }
    }
}
