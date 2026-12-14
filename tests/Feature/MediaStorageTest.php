<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Resources\RoomUnits\Pages\EditRoomUnit;
use App\Models\GalleryImage;
use App\Models\HotelSetting;
use App\Models\MediaStore;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Models\User;
use App\Services\HotelMedia;
use App\Services\R2Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private const CONFIG = ['driver' => 'r2', 'account' => '0123456789abcdef0123456789abcdef', 'bucket' => 'hotel-test', 'public_url' => 'https://cdn.example.org', 'key' => 'example-id', 'secret' => 'example-secret'];

    public function test_admin_switch_preserves_keys_and_public_links(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $this->mock(R2Storage::class)->shouldReceive('put')->once();
        $local = HotelMedia::put('rooms/first.webp', 'local', 'image/webp');
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'storage'])
            ->set('data.media.driver', 'r2')->set('data.media', self::CONFIG)
            ->call('save')->assertHasNoErrors()->assertSet('data.media.secret', null)->assertSet('data.media.key', null);
        $this->assertStringNotContainsString('example-secret', DB::table('media_stores')->value('credentials'));
        $this->assertDatabaseCount('hotel_setting_versions', 0);
        $this->assertDatabaseCount('hotel_settings', 0);
        $cloud = HotelMedia::put('rooms/other.webp', 'cloud', 'image/webp');
        Storage::disk('public')->assertMissing($cloud);
        $this->assertStringContainsString('/storage/rooms/first.webp', HotelMedia::url($local));
        $page->set('data.media.driver', 'local')->call('save')->assertHasNoErrors();
        $this->assertFalse(MediaStore::current()->enabled);
        $this->assertSame('https://cdn.example.org/rooms/other.webp', HotelMedia::url($cloud));
        $this->assertSame('rooms/local.webp', HotelMedia::put('rooms/local.webp', 'local', 'image/webp'));
        Livewire::test(ManageHotelSettings::class, ['section' => 'storage'])->assertDontSee('example-secret')
            ->set('data.media.driver', 'r2')->call('save')->assertHasNoErrors();
        $this->assertTrue(MediaStore::current()->enabled);
        $this->assertSame('example-secret', MediaStore::current()->credentials['secret']);
        $this->get('/')->assertDontSee('example-secret')->assertDontSee('example-id');
    }

    public function test_requires_both_keys_and_valid_configuration(): void
    {
        $this->actingAs(User::factory()->create());
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'storage'])
            ->set('data.media.driver', 'r2')->set('data.media', array_replace(self::CONFIG, ['public_url' => 'http://example.org', 'account' => 'invalid']))
            ->call('save')->assertHasErrors(['data.media.account', 'data.media.public_url']);
        $page->set('data.media', array_replace(self::CONFIG, ['secret' => null]))->call('save')->assertHasErrors(['data.media.key']);
        $this->assertDatabaseCount('media_stores', 0);
    }

    public function test_gallery_keeps_private_original_and_cloud_photo_orientation(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        MediaStore::configure(self::CONFIG);
        $this->mock(R2Storage::class)->shouldReceive('put')->once();
        $page = Livewire::test(ListGalleryImages::class);
        $page->set('upload', UploadedFile::fake()->image('pool.jpg', 300, 600))->call('addPhoto', $page->viewData('studio')['revision']);
        $photo = GalleryImage::firstOrFail();
        $this->assertTrue($photo->tall);
        $this->assertGreaterThan(0, $photo->cloud_bytes);
        $this->assertStringStartsWith('https://cdn.example.org/gallery/', HotelMedia::url($photo->path));
        Storage::disk('local')->assertExists($photo->original_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_mixed_hero_uploads_keep_old_paths_and_show_new_urls_after_switch(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        MediaStore::configure(self::CONFIG);
        $this->mock(R2Storage::class)->shouldReceive('put')->once();
        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->fillForm(['hero_images' => [UploadedFile::fake()->image('hero.jpg')]])->call('save')->assertHasNoErrors();
        MediaStore::configure(['enabled' => false]);
        $path = HotelSetting::where('key', 'hero_images')->firstOrFail()->value[0];
        $this->assertStringStartsWith('r2/', $path);
        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])->assertFormSet(['hero_images' => [$path]])->call('save')->assertHasNoErrors();
        $this->get('/')->assertInertia(fn ($page) => $page->where('hotel.hero_images.0', 'https://cdn.example.org/'.HotelMedia::relative($path)));
    }

    public function test_unit_editor_preserves_cloud_video_and_local_photos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        MediaStore::configure(self::CONFIG);
        $this->mock(R2Storage::class)->shouldReceive('put')->once();
        $room = Room::factory()->create();
        $unit = RoomUnit::factory()->for($room)->create(['images' => ['rooms/example.webp']]);
        $video = UploadedFile::fake()->createWithContent('room.mp4', "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2")->mimeType('video/mp4');
        Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()])->set('data.video_path', [$video])->call('save')->assertHasNoErrors();
        MediaStore::configure(['enabled' => false]);
        Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()])->call('save')->assertHasNoErrors();
        $unit->refresh();
        $this->assertSame(['rooms/example.webp'], $unit->images);
        $this->assertStringStartsWith('https://cdn.example.org/room-unit-videos/', HotelMedia::url($unit->video_path));
    }

    public function test_cloud_failure_does_not_store_a_local_copy(): void
    {
        Storage::fake('public');
        MediaStore::configure(self::CONFIG);
        $this->mock(R2Storage::class)->shouldReceive('put')->once()->andThrow(new \RuntimeException('unavailable'));
        try {
            HotelMedia::put('rooms/test.webp', 'content', 'image/webp');
            $this->fail();
        } catch (ValidationException) {
            Storage::disk('public')->assertMissing('rooms/test.webp');
        }
    }

    public function test_cloud_video_deletion_uses_original_bucket_after_switch(): void
    {
        MediaStore::configure(self::CONFIG);
        $r2 = $this->mock(R2Storage::class);
        $r2->shouldReceive('put')->once();
        $path = HotelMedia::video(UploadedFile::fake()->createWithContent('video.mp4', 'example'));
        MediaStore::configure(array_replace(self::CONFIG, ['bucket' => 'other-bucket', 'public_url' => 'https://new.example.org']));
        $this->assertStringStartsWith('https://cdn.example.org/room-unit-videos/', HotelMedia::url($path));
        $r2->shouldReceive('delete')->once()->withArgs(fn ($store, $key) => $store->bucket === 'hotel-test' && $key === HotelMedia::relative($path));
        HotelMedia::delete($path);
    }
}
