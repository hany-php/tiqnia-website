<?php

declare(strict_types=1);

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use App\Models\BlogPost;
use App\Services\SiteShellData;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditBlogPost extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = BlogPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('preview')
                ->label(__('ui.admin_preview'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => $this->record instanceof BlogPost ? $this->record->publicUrl('ar').'?preview=1' : '/blog')
                ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
            DeleteAction::make(),
        ];
    }

    public function updatedActiveLocale(): void
    {
        $preserved = array_intersect_key($this->data ?? [], array_flip(['cover']));

        $this->handleTranslatableLocaleChange();

        foreach ($preserved as $key => $value) {
            if (is_array($value) && $value !== []) {
                $this->data[$key] = $value;
            }
        }
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
