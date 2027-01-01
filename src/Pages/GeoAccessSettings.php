<?php

namespace Totyadev\FilamentGeoAccess\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;
use Totyadev\FilamentGeoAccess\GeoAccess;
use Totyadev\FilamentGeoAccess\GeoAccessPlugin;
use Totyadev\FilamentGeoAccess\Resolvers\MmdbResolver;
use Totyadev\FilamentGeoAccess\Support\Countries;
use Totyadev\FilamentGeoAccess\Support\DatabaseUpdater;
use Totyadev\FilamentGeoAccess\Support\IpMatcher;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class GeoAccessSettings extends Page
{
    protected static ?string $slug = 'geo-access';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(app(GeoAccess::class)->settings()->all());
    }

    public static function canAccess(): bool
    {
        return GeoAccessPlugin::current()?->isAuthorized() ?? true;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return GeoAccessPlugin::current()?->shouldRegisterNavigation() ?? true;
    }

    public static function getNavigationLabel(): string
    {
        return GeoAccessPlugin::current()?->getNavigationLabel() ?? __('geo-access::geo-access.navigation.label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return GeoAccessPlugin::current()?->getNavigationGroup();
    }

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        $plugin = GeoAccessPlugin::current();

        return $plugin ? $plugin->getNavigationIcon() : 'heroicon-o-globe-europe-africa';
    }

    public static function getNavigationSort(): ?int
    {
        return GeoAccessPlugin::current()?->getNavigationSort();
    }

    public function getTitle(): string | Htmlable
    {
        return __('geo-access::geo-access.page.title');
    }

    public function getSubheading(): string | Htmlable | null
    {
        $geo = app(GeoAccess::class);
        $ip = request()->ip();
        $country = $geo->countryOf($ip, request());
        $updated = app(DatabaseUpdater::class)->lastUpdated();

        return implode(' · ', [
            __('geo-access::geo-access.status.ip', ['ip' => $ip ?? '?']),
            __('geo-access::geo-access.status.country', [
                'country' => $country
                    ? Countries::name($country, app()->getLocale()) . " ({$country})"
                    : __('geo-access::geo-access.status.unknown'),
            ]),
            $updated
                ? __('geo-access::geo-access.status.database', ['date' => $updated->format('Y-m-d')])
                : __('geo-access::geo-access.status.database_missing'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('geo-access::geo-access.sections.general'))
                    ->schema([
                        Toggle::make('enabled')
                            ->label(__('geo-access::geo-access.fields.enabled.label'))
                            ->helperText(__('geo-access::geo-access.fields.enabled.help')),
                        Toggle::make('allow_unknown')
                            ->label(__('geo-access::geo-access.fields.allow_unknown.label'))
                            ->helperText(__('geo-access::geo-access.fields.allow_unknown.help')),
                    ]),

                Section::make(__('geo-access::geo-access.sections.countries'))
                    ->description(__('geo-access::geo-access.sections.countries_description'))
                    ->headerActions([
                        Action::make('presetEu')
                            ->label(__('geo-access::geo-access.presets.eu'))
                            ->link()
                            ->action(fn (Set $set) => $set('allowed_countries', Countries::EU)),
                        Action::make('presetEea')
                            ->label(__('geo-access::geo-access.presets.eea'))
                            ->link()
                            ->action(fn (Set $set) => $set('allowed_countries', Countries::EEA)),
                    ])
                    ->schema([
                        CheckboxList::make('allowed_countries')
                            ->hiddenLabel()
                            ->options(fn (): array => static::countryOptions())
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3, 'xl' => 4])
                            ->searchable()
                            ->bulkToggleable(),
                    ]),

                Section::make(__('geo-access::geo-access.sections.exceptions'))
                    ->schema([
                        TagsInput::make('allowed_ips')
                            ->label(__('geo-access::geo-access.fields.allowed_ips.label'))
                            ->helperText(__('geo-access::geo-access.fields.allowed_ips.help'))
                            ->placeholder('203.0.113.7'),
                    ]),

                Section::make(__('geo-access::geo-access.sections.response'))
                    ->description(new HtmlString(
                        '<a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>'
                    ))
                    ->schema([
                        Textarea::make('blocked_message')
                            ->label(__('geo-access::geo-access.fields.blocked_message.label'))
                            ->placeholder(__('geo-access::geo-access.blocked.message'))
                            ->rows(3)
                            ->maxLength(1000),
                        TextInput::make('redirect_url')
                            ->label(__('geo-access::geo-access.fields.redirect_url.label'))
                            ->helperText(__('geo-access::geo-access.fields.redirect_url.help'))
                            ->url()
                            ->maxLength(2048),
                    ]),
            ])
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
                                ->label(__('geo-access::geo-access.actions.save'))
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ])->key('form-actions'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $data['allowed_countries'] = Countries::normalize((array) ($data['allowed_countries'] ?? []));
        $data['allowed_ips'] = array_values(array_filter(array_map('trim', (array) ($data['allowed_ips'] ?? []))));
        $data['enabled'] = (bool) ($data['enabled'] ?? false);
        $data['allow_unknown'] = (bool) ($data['allow_unknown'] ?? false);

        $invalid = array_filter($data['allowed_ips'], fn (string $rule): bool => ! IpMatcher::isValidRule($rule));

        if ($invalid !== []) {
            $this->notifyFailure(__('geo-access::geo-access.notifications.invalid_ips', ['ips' => implode(', ', $invalid)]));

            return;
        }

        if ($data['enabled'] && $data['allowed_countries'] === []) {
            $this->notifyFailure(__('geo-access::geo-access.notifications.no_countries'));

            return;
        }

        $geo = app(GeoAccess::class);

        // Would the person saving this still get in with the new settings?
        $selfLockedOut = $data['enabled']
            && ! $geo->decide(request()->ip(), request(), $data, force: true)->allowed;

        if ($selfLockedOut && GeoAccessPlugin::current()?->isPanelProtected()) {
            $this->notifyFailure(__('geo-access::geo-access.notifications.lockout_refused'));

            return;
        }

        try {
            $geo->settings()->save($data);
        } catch (Throwable $exception) {
            report($exception);
            $this->notifyFailure($exception->getMessage());

            return;
        }

        Notification::make()
            ->success()
            ->title(__('geo-access::geo-access.notifications.saved'))
            ->send();

        if ($selfLockedOut) {
            Notification::make()
                ->warning()
                ->persistent()
                ->title(__('geo-access::geo-access.notifications.lockout_warning'))
                ->send();
        }

        if ($data['enabled'] && $this->needsDatabase() && ! app(MmdbResolver::class)->isAvailable()) {
            Notification::make()
                ->warning()
                ->persistent()
                ->title(__('geo-access::geo-access.notifications.database_needed'))
                ->send();
        }
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateDatabase')
                ->label(__('geo-access::geo-access.actions.update_database'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(__('geo-access::geo-access.actions.update_database_description'))
                ->action(function (): void {
                    try {
                        app(DatabaseUpdater::class)->update();
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->notifyFailure(__('geo-access::geo-access.notifications.database_failed'), $exception->getMessage());

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('geo-access::geo-access.notifications.database_updated'))
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function countryOptions(): array
    {
        return Countries::options(
            app()->getLocale(),
            (array) config('geo-access.extra_countries', []),
            (array) config('geo-access.hidden_countries', []),
        );
    }

    protected function needsDatabase(): bool
    {
        return config('geo-access.driver', 'mmdb') !== 'header';
    }

    protected function notifyFailure(string $title, ?string $body = null): void
    {
        Notification::make()
            ->danger()
            ->persistent()
            ->title($title)
            ->body($body)
            ->send();
    }
}
