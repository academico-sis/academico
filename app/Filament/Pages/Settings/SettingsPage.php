<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Services\Settings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;

/**
 * A page of the general settings: institution settings saved in the database.
 * Fields are named after their setting key, and saving a page only stores the settings of its fields.
 */
abstract class SettingsPage extends Page
{
    protected static ?string $cluster = SettingsCluster::class;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @return array<Component>
     */
    abstract protected function fields(): array;

    public static function canAccess(): bool
    {
        return SettingsCluster::canAccess();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('General settings');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        $state = [];

        foreach ($this->settingKeys() as $key) {
            data_set($state, $key, $this->currentValue($key));
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->fields())
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label(__('Save'))
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $values = [];

        foreach ($this->settingKeys() as $key) {
            if (Arr::has($state, $key)) {
                $value = data_get($state, $key);
                $values[$key] = $value === '' ? null : $value;
            }
        }

        app(Settings::class)->set($values);

        Notification::make()
            ->title(__('Settings saved'))
            ->success()
            ->send();
    }

    /**
     * The value shown in the form for a setting.
     */
    protected function currentValue(string $key): mixed
    {
        return config($key);
    }

    /**
     * The settings edited on this page.
     *
     * @return list<string>
     */
    private function settingKeys(): array
    {
        return array_keys($this->form->getFlatFields(withHidden: true));
    }
}
