<?php

namespace App\Livewire\Admin;

use App\Models\PageSection;
use App\Services\MediaImageService;
use App\Services\SiteSettingService;
use App\Support\ColorContrast;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class SiteBrandingIndex extends Component
{
    use WithFileUploads;

    public string $venueName = '';

    public string $productName = '';

    public string $primaryColor = '#0B192C';

    public string $accentColor = '#D6F23A';

    public string $phone = '';

    public string $address = '';

    public string $socialInstagram = '';

    public string $socialFacebook = '';

    public string $socialX = '';

    public string $footerText = '';

    public string $logoAlt = '';

    public string $currentLogoPath = '';

    public string $currentFaviconPath = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    /** @var TemporaryUploadedFile|null */
    public $favicon = null;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
        Gate::authorize('manage', PageSection::class);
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
        $this->productName = $all['product_name'] ?? 'Pikolbol';
        $this->primaryColor = $all['primary_color'];
        $this->accentColor = $all['accent_color'];
        $this->phone = $all['phone'];
        $this->address = $all['address'];
        $this->socialInstagram = $all['social_instagram'];
        $this->socialFacebook = $all['social_facebook'];
        $this->socialX = $all['social_x'];
        $this->footerText = $all['footer_text'];
        $this->logoAlt = $all['logo_alt'];
        $this->currentLogoPath = $all['logo_path'];
        $this->currentFaviconPath = $all['favicon_path'];
    }

    public function resetColorsToDefault(SiteSettingService $siteSettings): void
    {
        $this->authorizeAdmin();

        $defaults = SiteSettingService::defaults();
        $this->primaryColor = $defaults['primary_color'];
        $this->accentColor = $defaults['accent_color'];

        $siteSettings->updateMany([
            'primary_color' => $this->primaryColor,
            'accent_color' => $this->accentColor,
        ], auth()->user());

        $this->resetValidation(['primaryColor', 'accentColor']);
        $this->dispatch('branding-saved');
        session()->flash('branding_saved', "Brand colors reset to defaults ({$this->primaryColor} / {$this->accentColor}).");
    }

    public function removeLogo(SiteSettingService $siteSettings, MediaImageService $media): void
    {
        $this->authorizeAdmin();

        $media->deletePaths([$this->currentLogoPath]);
        $siteSettings->updateMany(['logo_path' => ''], auth()->user());
        $this->currentLogoPath = '';
        $this->logo = null;

        session()->flash('branding_saved', 'Logo removed.');
    }

    public function removeFavicon(SiteSettingService $siteSettings, MediaImageService $media): void
    {
        $this->authorizeAdmin();

        $media->deletePaths([$this->currentFaviconPath]);
        $siteSettings->updateMany(['favicon_path' => ''], auth()->user());
        $this->currentFaviconPath = '';
        $this->favicon = null;

        session()->flash('branding_saved', 'Favicon removed.');
    }

    public function save(SiteSettingService $siteSettings, MediaImageService $media): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'venueName' => ['required', 'string', 'max:120'],
            'productName' => ['required', 'string', 'max:80'],
            'primaryColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accentColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'socialInstagram' => ['nullable', 'url', 'max:255'],
            'socialFacebook' => ['nullable', 'url', 'max:255'],
            'socialX' => ['nullable', 'url', 'max:255'],
            'footerText' => ['nullable', 'string', 'max:255'],
            'logoAlt' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'file', 'max:2048'],
            'favicon' => ['nullable', 'file', 'max:2048'],
        ]);

        $primaryRatio = ColorContrast::ratio('#FFFFFF', $validated['primaryColor']);
        if ($primaryRatio < 4.5) {
            $this->addError('primaryColor', "White text on primary color is {$primaryRatio}:1 (must be at least 4.5:1).");

            return;
        }

        $accentRatio = ColorContrast::ratio('#0B192C', $validated['accentColor']);
        if ($accentRatio < 4.5) {
            $this->addError('accentColor', "Dark ink on accent color is {$accentRatio}:1 (must be at least 4.5:1).");

            return;
        }

        $payload = [
            'venue_name' => trim($validated['venueName']),
            'product_name' => trim($validated['productName']),
            'primary_color' => strtoupper($validated['primaryColor']),
            'accent_color' => strtoupper($validated['accentColor']),
            'phone' => trim((string) ($validated['phone'] ?? '')),
            'address' => trim((string) ($validated['address'] ?? '')),
            'social_instagram' => trim((string) ($validated['socialInstagram'] ?? '')),
            'social_facebook' => trim((string) ($validated['socialFacebook'] ?? '')),
            'social_x' => trim((string) ($validated['socialX'] ?? '')),
            'footer_text' => trim((string) ($validated['footerText'] ?? '')),
            'logo_alt' => trim((string) ($validated['logoAlt'] ?? '')),
        ];

        if ($this->logo !== null) {
            try {
                $payload['logo_path'] = $media->storeSingle($this->logo, 'branding', 64, 64, 800, $this->currentLogoPath);
                $this->logo = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('logo', $e->getMessage());

                return;
            }
        }

        if ($this->favicon !== null) {
            try {
                $payload['favicon_path'] = $media->storeSingle($this->favicon, 'branding', 32, 32, 256, $this->currentFaviconPath);
                $this->favicon = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('favicon', $e->getMessage());

                return;
            }
        }

        $siteSettings->updateMany($payload, auth()->user());
        $this->loadFromService($siteSettings);

        $this->dispatch('branding-saved');
        session()->flash('branding_saved', 'Identity & branding saved.');
    }

    public function render(): View
    {
        $primaryRatio = preg_match('/^#[0-9A-Fa-f]{6}$/', $this->primaryColor) === 1
            ? ColorContrast::ratio('#FFFFFF', $this->primaryColor)
            : 0.0;
        $accentRatio = preg_match('/^#[0-9A-Fa-f]{6}$/', $this->accentColor) === 1
            ? ColorContrast::ratio('#0B192C', $this->accentColor)
            : 0.0;

        return view('livewire.admin.site-branding-index', [
            'primaryRatio' => $primaryRatio,
            'accentRatio' => $accentRatio,
        ]);
    }
}
