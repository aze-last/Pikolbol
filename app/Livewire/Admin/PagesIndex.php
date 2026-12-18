<?php

namespace App\Livewire\Admin;

use App\Models\PageSection;
use App\Services\MediaImageService;
use App\Services\PageSectionService;
use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class PagesIndex extends Component
{
    use WithFileUploads;

    public string $activeSection = 'hero';

    public string $previewMode = 'desktop';

    public string $previewScope = 'full';

    /** @var array<string, mixed> */
    public array $draft = [];

    /** @var TemporaryUploadedFile|null */
    public $sectionImage = null;

    /** @var TemporaryUploadedFile|null */
    public $mobileHeroImage = null;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
        Gate::authorize('manage', PageSection::class);
    }

    public function mount(PageSectionService $sections): void
    {
        $this->authorizeAdmin();
        $this->loadSection($sections, $this->activeSection);
    }

    public function selectSection(string $key, PageSectionService $sections): void
    {
        $this->authorizeAdmin();
        if (! in_array($key, PageSectionService::SECTION_KEYS, true)) {
            return;
        }

        $this->activeSection = $key;
        $this->sectionImage = null;
        $this->mobileHeroImage = null;
        $this->resetValidation();
        $this->loadSection($sections, $key);
    }

    private function loadSection(PageSectionService $sections, string $key): void
    {
        $record = $sections->getOrCreate($key);
        $this->draft = array_merge(PageSectionService::defaults($key), $record->draft_payload ?? []);
    }

    public function addFaqItem(): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        $items[] = ['question' => '', 'answer' => ''];
        $this->draft['items'] = array_values($items);
    }

    public function removeFaqItem(int $index): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        unset($items[$index]);
        $this->draft['items'] = array_values($items);
    }

    public function moveItem(int $index, int $direction): void
    {
        $this->authorizeAdmin();
        $items = array_values($this->draft['items'] ?? []);
        $target = $index + $direction;
        if (! isset($items[$index]) || ! isset($items[$target])) {
            return;
        }
        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        $this->draft['items'] = $items;
    }

    public function addRuleItem(): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        $items[] = ['title' => '', 'body' => ''];
        $this->draft['items'] = array_values($items);
    }

    public function removeRuleItem(int $index): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        unset($items[$index]);
        $this->draft['items'] = array_values($items);
    }

    public function addCardItem(): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        $items[] = ['title' => '', 'body' => ''];
        $this->draft['items'] = array_values($items);
    }

    public function removeCardItem(int $index): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        unset($items[$index]);
        $this->draft['items'] = array_values($items);
    }

    public function addStoryItem(): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        $items[] = ['quote' => '', 'author' => '', 'meta' => ''];
        $this->draft['items'] = array_values($items);
    }

    public function removeStoryItem(int $index): void
    {
        $this->authorizeAdmin();
        $items = $this->draft['items'] ?? [];
        unset($items[$index]);
        $this->draft['items'] = array_values($items);
    }

    public function removeSectionImage(PageSectionService $sections, MediaImageService $media): void
    {
        $this->authorizeAdmin();
        $prev = array_values($this->draft['image_variants'] ?? []);
        $media->deletePaths($prev);
        $this->draft['image_variants'] = [];
        $this->sectionImage = null;
        $sections->saveDraft($this->activeSection, $this->draft, auth()->user());
        session()->flash('pages_status', 'Image removed from draft.');
    }

    public function removeMobileHeroImage(PageSectionService $sections, MediaImageService $media): void
    {
        $this->authorizeAdmin();
        $prev = array_values($this->draft['mobile_image_variants'] ?? []);
        $media->deletePaths($prev);
        $this->draft['mobile_image_variants'] = [];
        $this->mobileHeroImage = null;
        $sections->saveDraft($this->activeSection, $this->draft, auth()->user());
        session()->flash('pages_status', 'Mobile hero image removed from draft.');
    }

    public function saveDraft(PageSectionService $sections, MediaImageService $media): bool
    {
        $this->authorizeAdmin();

        $this->validate([
            'sectionImage' => ['nullable', 'file', 'max:2048'],
            'mobileHeroImage' => ['nullable', 'file', 'max:2048'],
        ]);

        if ($this->activeSection === 'hero') {
            $this->validate([
                'draft.headline' => ['required', 'string', 'max:200'],
                'draft.subtitle' => ['nullable', 'string', 'max:400'],
                'draft.announcement' => ['nullable', 'string', 'max:500'],
                'draft.image_alt' => ['nullable', 'string', 'max:160'],
                'draft.mobile_image_alt' => ['nullable', 'string', 'max:160'],
            ]);
        }

        if ($this->sectionImage !== null) {
            try {
                $prev = array_values($this->draft['image_variants'] ?? []);
                $stored = $media->storeResponsiveVariants($this->sectionImage, 'pages', 320, 180, $prev);
                $this->draft['image_variants'] = $stored['variants'];
                $this->sectionImage = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('sectionImage', $e->getMessage());

                return false;
            }
        }

        if ($this->mobileHeroImage !== null) {
            try {
                $prev = array_values($this->draft['mobile_image_variants'] ?? []);
                $stored = $media->storeResponsiveVariants($this->mobileHeroImage, 'pages', 320, 180, $prev);
                $this->draft['mobile_image_variants'] = $stored['variants'];
                $this->mobileHeroImage = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('mobileHeroImage', $e->getMessage());

                return false;
            }
        }

        $sections->saveDraft($this->activeSection, $this->draft, auth()->user());
        $this->dispatch('pages-saved');
        session()->flash('pages_status', 'Draft saved.');

        return true;
    }

    public function publish(PageSectionService $sections, MediaImageService $media): void
    {
        $this->authorizeAdmin();

        if (! $this->saveDraft($sections, $media)) {
            return;
        }

        $sections->publish($this->activeSection, auth()->user());
        if ($this->activeSection === 'hero') {
            app(SiteSettingService::class)->updateMany([
                'announcement_banner' => trim((string) ($this->draft['announcement'] ?? '')),
            ]);
        }
        $this->dispatch('pages-saved');
        session()->flash('pages_status', 'Section published live and version saved.');
    }

    public function restoreVersion(int $versionId, PageSectionService $sections): void
    {
        $this->authorizeAdmin();

        $sections->restoreVersion($this->activeSection, $versionId, auth()->user());
        $this->loadSection($sections, $this->activeSection);
        session()->flash('pages_status', 'Version restored into draft.');
    }

    public function render(PageSectionService $sections, SiteSettingService $siteSettings): View
    {
        $section = $sections->getOrCreate($this->activeSection);
        $versions = $section->versions()->with('creator:id,name')->limit(5)->get();

        $previewSections = [];
        foreach (['hero', 'features', 'why_choose', 'stories', 'faq', 'cta'] as $pKey) {
            if ($pKey === $this->activeSection) {
                $previewSections[$pKey] = $this->draft;
            } else {
                $rec = $sections->getOrCreate($pKey);
                $previewSections[$pKey] = array_merge(PageSectionService::defaults($pKey), $rec->draft_payload ?? []);
            }
        }

        return view('livewire.admin.pages-index', [
            'sectionRecord' => $section,
            'versions' => $versions,
            'previewSections' => $previewSections,
            'venueName' => $siteSettings->venueName(),
            'sectionLabels' => [
                'hero' => 'Hero',
                'features' => 'Features',
                'why_choose' => 'Why Choose Us',
                'stories' => 'Player Stories',
                'open_play' => 'Open Play',
                'gallery' => 'Gallery',
                'faq' => 'FAQ',
                'rules' => 'House Rules',
                'cta' => 'Pre-Footer CTA',
            ],
        ]);
    }
}
