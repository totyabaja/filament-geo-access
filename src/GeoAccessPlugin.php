<?php

namespace Totyadev\FilamentGeoAccess;

use BackedEnum;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Totyadev\FilamentGeoAccess\Http\Middleware\RestrictPanelByCountry;
use Totyadev\FilamentGeoAccess\Pages\GeoAccessSettings;
use UnitEnum;

class GeoAccessPlugin implements Plugin
{
    public const ID = 'geo-access';

    protected bool $protectPanel = false;

    protected ?Closure $authorizeUsing = null;

    protected string | UnitEnum | null $navigationGroup = null;

    protected string | BackedEnum | null $navigationIcon = 'heroicon-o-globe-europe-africa';

    protected ?string $navigationLabel = null;

    protected ?int $navigationSort = null;

    protected bool $registerNavigation = true;

    public static function make(): static
    {
        return app(static::class);
    }

    /** The plugin instance of the current panel, or null when it is not installed there. */
    public static function current(): ?static
    {
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $panel || ! $panel->hasPlugin(static::ID)) {
            return null;
        }

        $plugin = $panel->getPlugin(static::ID);

        return $plugin instanceof static ? $plugin : null;
    }

    public function getId(): string
    {
        return static::ID;
    }

    public function register(Panel $panel): void
    {
        $panel->pages([GeoAccessSettings::class]);

        if ($this->protectPanel) {
            $panel->middleware([RestrictPanelByCountry::class], isPersistent: true);
        }
    }

    public function boot(Panel $panel): void
    {
    }

    /**
     * Apply the country restriction to this panel (login page included).
     * Off by default, so you cannot lock yourself out of the admin.
     */
    public function protectPanel(bool $condition = true): static
    {
        $this->protectPanel = $condition;

        return $this;
    }

    public function isPanelProtected(): bool
    {
        return $this->protectPanel;
    }

    /**
     * Who may open the settings page, e.g. fn () => auth()->user()->is_admin
     */
    public function authorize(?Closure $callback): static
    {
        $this->authorizeUsing = $callback;

        return $this;
    }

    public function isAuthorized(): bool
    {
        return $this->authorizeUsing === null || (bool) app()->call($this->authorizeUsing);
    }

    public function navigationGroup(string | UnitEnum | null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): string | UnitEnum | null
    {
        return $this->navigationGroup;
    }

    public function navigationIcon(string | BackedEnum | null $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function getNavigationIcon(): string | BackedEnum | null
    {
        return $this->navigationIcon;
    }

    public function navigationLabel(?string $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function getNavigationLabel(): ?string
    {
        return $this->navigationLabel;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function registerNavigation(bool $condition = true): static
    {
        $this->registerNavigation = $condition;

        return $this;
    }

    public function shouldRegisterNavigation(): bool
    {
        return $this->registerNavigation;
    }
}
