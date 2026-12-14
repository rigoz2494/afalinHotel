<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HotelPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_is_private_temporary_and_does_not_publish(): void
    {
        $this->actingAs($owner = User::factory()->create());
        HotelSetting::create(['key' => 'seasonal_theme', 'value' => 'winter']);
        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->set('data.seasonal_theme', 'spring')->call('previewSettings')
            ->assertDispatched('hotel-preview-ready', function ($event, $payload) use (&$url) {
                $url = $payload['url'];

                return true;
            });
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('hotel.settings_preview', true)->where('hotel.seasonal_theme', 'spring'));
        $this->get('/')->assertInertia(fn ($page) => $page->missing('hotel.settings_preview')->where('hotel.seasonal_theme', 'winter'));
        $this->assertDatabaseCount('hotel_setting_versions', 0);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->travel(16)->minutes();
        $this->actingAs($owner)->get($url)->assertForbidden();
    }

    public function test_version_restores_only_its_section_and_can_be_undone(): void
    {
        $this->actingAs(User::factory()->create());
        HotelSetting::create(['key' => 'locale_mode', 'value' => 'multilingual']);
        $stale = Livewire::test(ManageHotelSettings::class, ['section' => 'appearance']);
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'appearance']);
        $page->set('data.seasonal_theme', 'spring')->call('save')->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('hotel_setting_versions', 1);
        $stale->set('data.seasonal_theme', 'winter')->call('save')->assertHasErrors(['publication']);
        $id = DB::table('hotel_setting_versions')->value('id');
        Livewire::test(ManageHotelSettings::class, ['section' => 'general'])->call('restoreVersion', $id)->assertStatus(404);
        $page->call('restoreVersion', $id)->assertRedirect();
        $this->assertDatabaseMissing('hotel_settings', ['key' => 'seasonal_theme']);
        $this->assertDatabaseHas('hotel_settings', ['key' => 'locale_mode']);
        $undo = DB::table('hotel_setting_versions')->where('restored_from', $id)->value('id');
        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])->call('restoreVersion', $undo)->assertRedirect();
        $this->assertSame('spring', HotelSetting::where('key', 'seasonal_theme')->firstOrFail()->value);
    }

    public function test_preview_does_not_store_hero_uploads(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->fillForm(['hero_images' => [UploadedFile::fake()->image('test.jpg')]])
            ->call('previewSettings')->assertDispatched('hotel-preview-ready', function ($event, $payload) use (&$url) {
                $url = $payload['url'];

                return true;
            });
        $this->get($url)->assertInertia(fn ($page) => $page->has('hotel.hero_images', 1));
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $page->call('save')->assertHasNoErrors();
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_account_and_notifications_are_excluded(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['account', 'notifications'] as $section) {
            Livewire::test(ManageHotelSettings::class, ['section' => $section])->call('previewSettings')->assertStatus(404);
        }
    }
}
