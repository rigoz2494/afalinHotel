<?php

namespace Tests\Feature;

use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Models\GalleryImage;
use App\Models\User;
use App\Services\GalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GalleryStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
    }

    private function rows($page): array
    {
        return array_map(fn ($item) => Arr::only($item, ['id', 'alt', 'active', 'remove', 'crops', 'category']), $page->viewData('studio')['items']);
    }

    public function test_publish_keeps_original_and_draft_does_not_change_live_gallery(): void
    {
        $old = GalleryImage::factory()->create();
        $page = Livewire::test(ListGalleryImages::class)->assertOk();
        $revision = $page->viewData('studio')['revision'];
        $page->set('upload', UploadedFile::fake()->image('hotel.jpg', 2100, 800))->call('addPhoto', $revision);
        $new = GalleryImage::query()->where('pending', true)->sole();
        Storage::disk('local')->assertExists($new->original_path);
        $this->assertSame(2100, getimagesize(Storage::disk('local')->path($new->original_path))[0]);
        $this->assertSame(1800, getimagesize(Storage::disk('public')->path($new->path))[0]);
        $rows = array_reverse($this->rows($page));
        $rows[0]['category'] = 'pool';
        $rows[0]['crops'] = ['desktop' => ['ratio' => 1, 'zoom' => 2, 'x' => 10, 'y' => 75]];
        $rows[1]['active'] = false;
        $page->call('saveGallery', $rows, $page->viewData('studio')['revision'], 'draft');
        $this->assertSame([$old->id], app(GalleryService::class)->listActive()->modelKeys());
        $page = Livewire::test(ListGalleryImages::class);
        $this->assertEquals($rows, $this->rows($page));
        $page->call('saveGallery', $rows, $revision, 'publish');
        $this->assertTrue($old->refresh()->is_active);
        $page->call('saveGallery', $rows, $page->viewData('studio')['revision'], 'publish');
        $this->assertSame([$new->id], app(GalleryService::class)->listActive()->modelKeys());
        $this->assertEquals($rows[0]['crops'], $new->refresh()->crops);
        $this->assertSame('pool', $new->category);
        $this->assertNull($new->draft);
    }

    public function test_reorder_and_deletion_only_take_effect_on_publish(): void
    {
        $photos = GalleryImage::factory()->count(3)->create();
        $removed = $photos[1];
        Storage::disk('public')->put($removed->path, 'preview');
        $page = Livewire::test(ListGalleryImages::class);
        $rows = array_reverse($this->rows($page));
        $rows[1]['remove'] = true;
        $rows[0]['crops'] = ['mobile' => ['x' => 80, 'y' => 30, 'zoom' => 1.5, 'ratio' => null]];
        $page->call('saveGallery', $rows, $page->viewData('studio')['revision'], 'draft');
        Storage::disk('public')->assertExists($removed->path);
        $this->assertSame($photos->modelKeys(), app(GalleryService::class)->listActive()->modelKeys());
        $page->call('saveGallery', $rows, $page->viewData('studio')['revision'], 'publish');
        Storage::disk('public')->assertMissing($removed->path);
        $this->assertSame([$photos[2]->id, $photos[0]->id], app(GalleryService::class)->listActive()->modelKeys());
        $this->assertSame(80, $photos[2]->refresh()->crops['mobile']['x']);
    }

    public function test_invalid_crop_and_discard_leave_published_photo_intact(): void
    {
        $old = GalleryImage::factory()->create();
        $page = Livewire::test(ListGalleryImages::class);
        $page->set('upload', UploadedFile::fake()->image('pool.jpg'))->call('addPhoto', $page->viewData('studio')['revision']);
        $pending = GalleryImage::query()->where('pending', true)->sole();
        $rows = $this->rows($page);
        $revision = $page->viewData('studio')['revision'];
        $rows[0]['crops'] = ['mobile' => ['x' => -1, 'y' => 50, 'zoom' => 8]];
        $page->call('saveGallery', $rows, $revision, 'publish');
        $this->assertNull($old->refresh()->crops);
        $page->call('saveGallery', $this->rows($page), $revision, 'discard');
        $this->assertSame($old->id, GalleryImage::query()->sole()->id);
        Storage::disk('local')->assertMissing($pending->original_path);
        Storage::disk('public')->assertMissing($pending->path);
    }
}
