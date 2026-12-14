<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHotelSettings;
use App\Models\HotelSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class SeasonalThemeTest extends TestCase
{
    public function test_preview_does_not_change_the_published_theme(): void
    {
        $url = URL::temporarySignedRoute('home', now()->addMinutes(15), ['preview_theme' => 'winter']);

        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('hotel.seasonal_theme', 'summer'));

        $this->actingAs(User::factory()->create());
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('hotel.seasonal_theme', 'winter'));
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hotel.seasonal_theme', 'summer'));
    }

    use RefreshDatabase;

    public function test_calendar_uses_hotel_time_and_keeps_the_automatic_choice(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->set('data.seasonal_theme', 'auto')->call('save')->assertHasNoFormErrors();
        foreach (['2026-02-28 20:59' => 'winter', '2026-02-28 21:00' => 'spring', '2026-06-01' => 'summer', '2026-09-01' => 'autumn', '2026-12-01' => 'winter'] as $date => $expected) {
            $this->travelTo(Carbon::parse($date, 'UTC'));
            $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hotel.seasonal_theme', $expected));
        }
        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])->assertSet('data.seasonal_theme', 'auto')->assertSeeHtml('data-season="winter"');
    }

    public function test_preloader_cards_follow_unsaved_season_selection(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->assertSeeHtml('data-season="summer"')
            ->assertSeeHtml('data-style="sea"')
            ->assertSeeHtml('data-style="premium"')
            ->assertSeeHtml('data-style="signature"')
            ->set('data.preloader_style', 'premium')
            ->set('data.seasonal_theme', 'spring')
            ->assertSeeHtml('data-season="spring"')
            ->assertSet('data.preloader_style', 'premium');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('hotel.seasonal_theme', 'summer')
            ->where('hotel.preloader_style', 'sea'));
    }

    public function test_preloader_can_be_previewed_and_saved_independently_of_the_season(): void
    {
        $url = URL::temporarySignedRoute('home', now()->addMinutes(15), ['preview_theme' => 'spring', 'preview_preloader' => 'signature']);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('hotel.preloader_style', 'sea')->missing('hotel.preloader_preview'));
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('hotel.preloader_style', 'signature')
            ->where('hotel.seasonal_theme', 'spring')->where('hotel.preloader_preview', true));
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hotel.preloader_style', 'sea'));

        foreach (['premium', 'signature', 'sea'] as $style) {
            Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
                ->fillForm(['seasonal_theme' => 'winter', 'preloader_style' => $style])
                ->call('save')->assertHasNoFormErrors();
            $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hotel.preloader_style', $style)
                ->where('hotel.seasonal_theme', 'winter')->missing('hotel.preloader_preview'));
        }
    }

    public function test_invalid_preloader_style_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->fillForm(['preloader_style' => 'unknown'])->call('save')->assertHasFormErrors(['preloader_style']);
    }

    public function test_the_saved_theme_reaches_the_public_site(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHotelSettings::class, ['section' => 'appearance'])
            ->fillForm(['seasonal_theme' => 'spring'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Landing')
            ->where('hotel.seasonal_theme', 'spring'));
    }

    public function test_the_site_uses_summer_without_a_valid_saved_theme(): void
    {
        foreach ([null, 'unknown'] as $value) {
            HotelSetting::query()->updateOrCreate(['key' => 'seasonal_theme'], ['value' => $value]);

            $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Landing')
                ->where('hotel.seasonal_theme', 'summer'));
        }
    }
}
