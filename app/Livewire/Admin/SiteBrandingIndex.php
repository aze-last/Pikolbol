<?php

namespace App\Livewire\Admin;

use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class SiteBrandingIndex extends Component
{
    use WithFileUploads;

    public string $venueName = '';

    public string $heroHeadline = '';

    public string $heroSubtitle = '';

    public string $announcementBanner = '';

    public string $faqText = '';

    public string $houseRules = '';

    public string $primaryColor = '#1B7F4E';

    public string $accentColor = '#DDF227';

    public string $currentLogoPath = '';

    public string $currentHeroImagePath = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    /** @var TemporaryUploadedFile|null */
    public $heroImage = null;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(SiteSettingService $siteSettings): void
    {
        $this->authorizeAdmin();
        $this->loadFromService($siteSettings);
    }

    private function loadFromService(SiteSettingService $siteSettings): void
    {
        $all = $siteSettings->all();

        $this->venueName = $all['venue_name'];
        $this->heroHeadline = $all['hero_headline'];
        $this->heroSubtitle = $all['hero_subtitle'];
        $this->announcementBanner = $all['announcement_banner'];
        $this->faqText = $all['faq_text'];
        $this->houseRules = $all['house_rules'];
        $this->primaryColor = $all['primary_color'];
        $this->accentColor = $all['accent_color'];
        $this->currentLogoPath = $all['logo_path'];
        $this->currentHeroImagePath = $all['hero_image_path'];
    }

    public function save(SiteSettingService $siteSettings): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'venueName' => ['required', 'string', 'max:120'],
            'heroHeadline' => ['required', 'string', 'max:200'],
            'heroSubtitle' => ['nullable', 'string', 'max:400'],
            'announcementBanner' => ['nullable', 'string', 'max:500'],
            'faqText' => ['nullable', 'string', 'max:5000'],
            'houseRules' => ['nullable', 'string', 'max:5000'],
            'primaryColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accentColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'heroImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'venue_name' => trim($validated['venueName']),
            'hero_headline' => trim($validated['heroHeadline']),
            'hero_subtitle' => trim((string) ($validated['heroSubtitle'] ?? '')),
            'announcement_banner' => trim((string) ($validated['announcementBanner'] ?? '')),
            'faq_text' => trim((string) ($validated['faqText'] ?? '')),
            'house_rules' => trim((string) ($validated['houseRules'] ?? '')),
            'primary_color' => strtoupper($validated['primaryColor']),
            'accent_color' => strtoupper($validated['accentColor']),
        ];

        if ($this->logo !== null) {
            if ($this->currentLogoPath !== '' && Storage::disk('public')->exists($this->currentLogoPath)) {
                Storage::disk('public')->delete($this->currentLogoPath);
            }
            $payload['logo_path'] = $this->logo->store('branding', 'public');
            $this->logo = null;
        }

        if ($this->heroImage !== null) {
            if ($this->currentHeroImagePath !== '' && Storage::disk('public')->exists($this->currentHeroImagePath)) {
                Storage::disk('public')->delete($this->currentHeroImagePath);
            }
            $payload['hero_image_path'] = $this->heroImage->store('branding', 'public');
            $this->heroImage = null;
        }

        $siteSettings->updateMany($payload, auth()->user());
        $this->loadFromService($siteSettings);

        session()->flash('branding_saved', 'Site & branding settings saved.');
    }

    public function render(): View
    {
        return view('livewire.admin.site-branding-index');
    }
}
