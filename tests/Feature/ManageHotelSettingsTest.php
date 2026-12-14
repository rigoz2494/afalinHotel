<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManageHotelSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_highlights_are_published_only_with_configured_details(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->set('data.highlights.distance', 150)
            ->set('data.highlights.wifi', true)
            ->set('data.highlights.pool', false)
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['pool' => false, 'parking' => true, 'wifi' => true, 'distance' => 150], HotelSetting::highlights(HotelSetting::query()->where('key', 'highlights')->firstOrFail()->value));
    }

    public function test_invalid_settings_do_not_reset_the_unsaved_indicator(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->set('data.seasonal_theme', 'invalid')
            ->call('save')
            ->assertHasFormErrors(['seasonal_theme'])
            ->assertNotDispatched('hotel-settings-saved');
    }

    public function test_general_settings_save_leaves_other_sections_intact(): void
    {
        $this->actingAs(User::factory()->create());
        HotelSetting::query()->create(['key' => 'hero_images', 'value' => ['hero.webp']]);

        $this->get(ManageHotelSettings::getUrl(['section' => 'general'], panel: 'admin'))
            ->assertOk();

        Livewire::test(ManageHotelSettings::class)
            ->set('data.hero_images', ['unrelated.webp'])
            ->fillForm(['locale_mode' => 'multilingual'])
            ->call('save')
            ->assertDispatched('hotel-settings-saved')
            ->assertHasNoFormErrors();

        $this->assertSame(['hero.webp'], HotelSetting::query()->where('key', 'hero_images')->firstOrFail()->value);
    }

    public function test_uploaded_hero_images_are_stored_and_shown_back_in_the_form(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->fillForm([
                'hotel_name.en' => 'Test Hotel',
                'hotel_name.ru' => 'Тестовый отель',
                'hero_images' => [
                    UploadedFile::fake()->image('one.jpg'),
                    UploadedFile::fake()->image('two.jpg'),
                ],
            ]);
        $key = array_key_first($page->get('data.hero_images'));
        $page->assertSee(__('Adjust panorama'))
            ->set("heroCrops.$key.desktop", ['x' => 20, 'y' => 75, 'zoom' => 2])
            ->call('save')
            ->assertHasNoFormErrors();

        $storedPaths = HotelSetting::query()->where('key', 'hero_images')->firstOrFail()->value;

        $this->assertCount(2, $storedPaths);
        $crops = HotelSetting::query()->where('key', 'hero_crops')->firstOrFail()->value;
        $this->assertCount(1, $crops);
        $this->assertEquals(75, $crops[hash('sha256', $storedPaths[0])]['desktop']['y']);

        foreach ($storedPaths as $path) {
            Storage::disk('public')->assertExists($path);
        }

        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->assertFormSet(['hero_images' => $storedPaths]);
    }

    public function test_uploads_replace_the_previous_hero_images(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $remoteUrl = 'https://images.example.com/lobby.jpg';
        HotelSetting::query()->create(['key' => 'hero_images', 'value' => [$remoteUrl]]);

        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->fillForm([
                'hotel_name.en' => 'Test Hotel',
                'hotel_name.ru' => 'Тестовый отель',
                'hero_images' => [UploadedFile::fake()->image('new.jpg')],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $storedImages = HotelSetting::query()->where('key', 'hero_images')->firstOrFail()->value;

        $this->assertCount(1, $storedImages);
        $this->assertNotContains($remoteUrl, $storedImages);
        Storage::disk('public')->assertExists($storedImages[0]);
    }
}
