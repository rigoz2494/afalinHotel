<?php

namespace Tests\Feature;

use App\Filament\Resources\RoomUnits\Pages\EditRoomUnit;
use App\Http\Resources\RoomUnitResource;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RoomUnitResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_crop_is_removed_when_switching_to_category_photos(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('room-units/one.webp', 'preview');
        $this->actingAs(User::factory()->create());
        $room = Room::factory()->create(['images' => ['rooms/default.webp'],
            'image_crops' => [hash('sha256', 'rooms/default.webp') => ['mobile' => ['x' => 60, 'y' => 50, 'zoom' => 2]]]]);
        $unit = RoomUnit::factory()->for($room)->create(['images' => ['room-units/one.webp']]);
        $page = Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()]);
        $key = array_key_first($page->get('data.images'));
        $page->set("data.image_crops.$key.mobile", ['x' => 22, 'y' => 50, 'zoom' => 1.3])
            ->call('save')->assertHasNoErrors();
        $this->assertSame(22, RoomUnitResource::make($unit->refresh())->resolve()['image_crops'][0]['mobile']['x']);
        Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()])
            ->set('data.images', [])->call('save')->assertHasNoErrors();
        $this->assertEmpty($unit->refresh()->image_crops);
        $this->assertSame(60, RoomUnitResource::make($unit)->resolve()['image_crops'][0]['mobile']['x']);
    }

    public function test_a_unit_with_no_photos_of_its_own_falls_back_to_its_room_types_photos(): void
    {
        $room = Room::factory()->create(['images' => ['rooms/room-type-photo.webp']]);
        $unit = RoomUnit::factory()->for($room)->create(['images' => []]);
        $unit->setRelation('room', $room);

        $resolved = RoomUnitResource::make($unit)->resolve();

        $this->assertSame([url('storage/rooms/room-type-photo.webp')], $resolved['images']);
        $this->assertNull($resolved['video_url']);
    }

    public function test_a_unit_with_its_own_photos_uses_them_instead_of_the_room_types(): void
    {
        $room = Room::factory()->create(['images' => ['rooms/room-type-photo.webp']]);
        $unit = RoomUnit::factory()->for($room)->create(['images' => ['rooms/own-photo.webp']]);
        $unit->setRelation('room', $room);

        $resolved = RoomUnitResource::make($unit)->resolve();

        $this->assertSame([url('storage/rooms/own-photo.webp')], $resolved['images']);
    }

    public function test_admin_can_add_and_remove_a_video_without_changing_the_photos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $room = Room::factory()->create(['images' => ['rooms/room-type-photo.webp']]);
        $unit = RoomUnit::factory()->for($room)->create(['images' => []]);
        $video = UploadedFile::fake()->createWithContent('room.mp4', "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2")->mimeType('video/mp4');

        Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()])
            ->set('data.video_path', [$video])
            ->call('save')
            ->assertHasNoErrors();

        $unit->refresh()->setRelation('room', $room);
        $this->assertNotNull($unit->video_path);
        $uploadedPath = $unit->video_path;
        Storage::disk('public')->assertExists($unit->video_path);
        $resolved = RoomUnitResource::make($unit)->resolve();
        $this->assertSame([url('storage/rooms/room-type-photo.webp')], $resolved['images']);
        $this->assertSame(url(Storage::disk('public')->url($unit->video_path)), $resolved['video_url']);

        Livewire::test(EditRoomUnit::class, ['record' => $unit->getRouteKey()])
            ->set('data.video_path', [])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($unit->refresh()->video_path);
        Storage::disk('public')->assertMissing($uploadedPath);
    }
}
