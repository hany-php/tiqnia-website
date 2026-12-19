<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages\Concerns;

use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HandlesStudioMedia
{
    public function setUploadTarget(string $target): void
    {
        $this->uploadTarget = $target;
    }

    public function updatedStudioUpload(): void
    {
        if (! $this->studioUpload instanceof TemporaryUploadedFile) {
            return;
        }

        $this->validate([
            'studioUpload' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $path = $this->studioUpload->store('pages/studio', 'public');
        $this->studioUpload = null;

        if (! is_string($path) || $path === '') {
            return;
        }

        $this->applyImageToTarget($this->uploadTarget, '/storage/'.ltrim($path, '/'));
    }

    public function openMediaLibrary(string $target): void
    {
        $this->mediaModalTarget = $target;
        $this->uploadTarget = $target;
        $this->mediaSearch = '';
        $this->mediaFilter = 'all';
        $this->selectedMediaUrls = [];
        $this->mediaModalOpen = true;
    }

    public function closeMediaLibrary(): void
    {
        $this->mediaModalOpen = false;
    }

    public function toggleMediaSelection(string $url): void
    {
        if (in_array($url, $this->selectedMediaUrls, true)) {
            $this->selectedMediaUrls = array_values(array_diff($this->selectedMediaUrls, [$url]));
        } else {
            $this->selectedMediaUrls[] = $url;
        }
    }

    public function confirmSelectedMedia(): void
    {
        if ($this->selectedMediaUrls === []) {
            $this->mediaModalOpen = false;

            return;
        }

        $target = $this->mediaModalTarget;
        $urls = $this->selectedMediaUrls;
        $this->selectedMediaUrls = [];
        $this->mediaModalOpen = false;

        if ($target === 'gallery') {
            foreach ($urls as $url) {
                $this->addGalleryImage($url);
            }

            return;
        }

        if (str_starts_with($target, 'flex:') && $this->selectedIndex !== null) {
            $wIdx = (int) substr($target, 5);
            $first = array_shift($urls);
            $this->applyImageToTarget($target, $first);

            foreach ($urls as $offset => $extraUrl) {
                $widgets = $this->sections[$this->selectedIndex]['data']['widgets'] ?? [];
                if (! is_array($widgets)) {
                    break;
                }
                $newWidget = [
                    'type' => 'image',
                    'data' => [
                        'is_visible' => true,
                        'span' => '6',
                        'image' => $extraUrl,
                        'alt' => '',
                        'caption' => '',
                        'link_url' => '',
                        'aspect' => '16/9',
                    ],
                ];
                array_splice($widgets, $wIdx + 1 + $offset, 0, [$newWidget]);
                $this->sections[$this->selectedIndex]['data']['widgets'] = array_values($widgets);
            }

            if ($urls !== []) {
                $this->pushHistory();
                $this->syncDraftCache();
            }
        }
    }

    public function selectLibraryImage(string $target, string $url): void
    {
        $this->applyImageToTarget($target, $url);
        $this->mediaModalOpen = false;
    }

    public function addGalleryImage(string $url = '/images/brand/logo.png'): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        $images = is_array($this->sections[$this->selectedIndex]['data']['images'] ?? null)
            ? $this->sections[$this->selectedIndex]['data']['images']
            : [];

        $images[] = ['image' => $url, 'caption' => '', 'alt' => ''];
        $this->sections[$this->selectedIndex]['data']['images'] = array_values($images);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    public function deleteGalleryImage(int $imageIndex): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex]['data']['images'][$imageIndex])) {
            return;
        }

        $images = $this->sections[$this->selectedIndex]['data']['images'];
        array_splice($images, $imageIndex, 1);
        $this->sections[$this->selectedIndex]['data']['images'] = array_values($images);
        $this->pushHistory();
        $this->syncDraftCache();
    }

    /**
     * @return list<array{url: string, thumb: string, label: string, group: string}>
     */
    public function siteMediaLibrary(): array
    {
        $items = [
            ['url' => '/images/brand/logo.png', 'thumb' => '/images/brand/logo.png', 'label' => 'Tiqnia Logo', 'group' => 'pages'],
        ];
        $seen = ['/images/brand/logo.png' => true];

        foreach (['pages/studio', 'pages', 'content-blocks'] as $dir) {
            if (! Storage::disk('public')->exists($dir)) {
                continue;
            }

            foreach (Storage::disk('public')->files($dir) as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $url = '/storage/'.ltrim($file, '/');
                if (! isset($seen[$url])) {
                    $seen[$url] = true;
                    $items[] = ['url' => $url, 'thumb' => $url, 'label' => basename($file), 'group' => 'pages'];
                }
            }
        }

        $mediaRecords = Media::query()->latest('id')->get();
        foreach ($mediaRecords as $media) {
            $fullUrl = $media->getUrl();
            $parsedFull = parse_url($fullUrl, PHP_URL_PATH);
            $cleanUrl = is_string($parsedFull) && $parsedFull !== '' ? $parsedFull : $fullUrl;

            $thumbUrl = $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $cleanUrl;
            $parsedThumb = parse_url($thumbUrl, PHP_URL_PATH);
            $cleanThumb = is_string($parsedThumb) && $parsedThumb !== '' ? $parsedThumb : $cleanUrl;

            $group = match (true) {
                str_contains($media->model_type, 'Product') => 'products',
                str_contains($media->model_type, 'Project'), str_contains($media->model_type, 'Service') => 'projects',
                default => 'pages',
            };

            if (! isset($seen[$cleanUrl])) {
                $seen[$cleanUrl] = true;
                $items[] = [
                    'url' => $cleanUrl,
                    'thumb' => $cleanThumb,
                    'label' => (string) ($media->name !== '' ? $media->name : $media->file_name),
                    'group' => $group,
                ];
            }
        }

        $search = mb_strtolower(trim($this->mediaSearch));

        return array_values(array_filter($items, function (array $item) use ($search): bool {
            if ($this->mediaFilter !== 'all' && $item['group'] !== $this->mediaFilter) {
                return false;
            }

            if ($search !== '' && ! str_contains(mb_strtolower($item['label']), $search)) {
                return false;
            }

            return true;
        }));
    }

    private function applyImageToTarget(string $target, string $url): void
    {
        if ($this->selectedIndex === null || ! isset($this->sections[$this->selectedIndex])) {
            return;
        }

        if ($target === 'gallery') {
            $this->addGalleryImage($url);

            return;
        }

        if (str_starts_with($target, 'flex:')) {
            $wIdx = (int) substr($target, 5);
            if (isset($this->sections[$this->selectedIndex]['data']['widgets'][$wIdx])) {
                $this->sections[$this->selectedIndex]['data']['widgets'][$wIdx]['data']['image'] = $url;
                $this->pushHistory();
                $this->syncDraftCache();
            }
        }
    }
}
