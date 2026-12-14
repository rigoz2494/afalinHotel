<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Models\HotelSetting;
use App\Models\User;
use App\Support\SiteTexts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class SiteTextsTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_languages_are_editable_in_single_language_mode_and_defaults_can_be_restored(): void
    {
        $this->actingAs(User::factory()->create());
        HotelSetting::create(['key' => 'locale_mode', 'value' => 'ru_only']);
        $page = Livewire::test(ManageHotelSettings::class, ['section' => 'texts'])
            ->set('data.site_texts.poolHighlight.ru', 'Открытый бассейн')
            ->set('data.site_texts.poolHighlight.en', 'Outdoor pool')
            ->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('hotel.site_texts.poolHighlight.ru', 'Открытый бассейн')
            ->where('hotel.site_texts.poolHighlight.en', 'Outdoor pool')
            ->missing('hotel.site_texts.pool'));
        $page->set('data.site_texts.poolHighlight.ru', SiteTexts::catalog()['poolHighlight']['ru'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['poolHighlight' => ['en' => 'Outdoor pool']], HotelSetting::where('key', 'site_texts')->firstOrFail()->value);
    }

    public function test_dynamic_placeholders_cannot_be_lost(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(ManageHotelSettings::class, ['section' => 'texts'])
            ->set('data.site_texts.seaDistance.ru', 'До моря метров')
            ->call('save')->assertHasErrors(['data.site_texts'])
            ->assertNotDispatched('hotel-settings-saved');
        $this->assertDatabaseMissing('hotel_settings', ['key' => 'site_texts']);
    }

    public function test_a_promotion_can_be_hidden_in_just_one_language(): void
    {
        $this->actingAs(User::factory()->create());
        HotelSetting::create(['key' => 'locale_mode', 'value' => 'ru_only']);
        Livewire::test(ManageHotelSettings::class, ['section' => 'homepage'])
            ->set('data.promo_banner.ru', null)->set('data.promo_banner.en', 'English offer')
            ->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hotel.promo_banner.ru', null)->where('hotel.promo_banner.en','English offer'));
    }
}
