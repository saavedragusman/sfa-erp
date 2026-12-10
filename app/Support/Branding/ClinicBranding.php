<?php

declare(strict_types=1);

namespace App\Support\Branding;

use App\Settings\ClinicSettings;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Panel branding read from ClinicSettings. Falls back to safe defaults when the settings
 * cannot be read (for example while migrations are still running), so a broken settings
 * table never takes the login page down.
 */
final class ClinicBranding
{
    public const DEFAULT_COLOR = '#f59e0b';

    public function name(): string
    {
        return $this->read(fn (ClinicSettings $s): string => $s->name, (string) config('app.name'));
    }

    public function primaryColor(): string
    {
        return $this->read(fn (ClinicSettings $s): string => $s->primary_color, self::DEFAULT_COLOR);
    }

    public function address(): ?string
    {
        return $this->read(fn (ClinicSettings $s): ?string => $s->address, null);
    }

    public function phone(): ?string
    {
        return $this->read(fn (ClinicSettings $s): ?string => $s->phone, null);
    }

    public function slogan(): ?string
    {
        return $this->read(fn (ClinicSettings $s): ?string => $s->slogan, null);
    }

    public function contactEmail(): ?string
    {
        return $this->read(fn (ClinicSettings $s): ?string => $s->contact_email, null);
    }

    public function website(): ?string
    {
        return $this->read(fn (ClinicSettings $s): ?string => $s->website, null);
    }

    public function logoUrl(): ?string
    {
        $path = $this->read(fn (ClinicSettings $s): ?string => $s->logo_path, null);

        // The disk returns a root-relative path, so url() resolves it against the host of the
        // current request. A logo pinned to APP_URL breaks whenever the panel is opened from
        // another host, port or device on the clinic network.
        return $path === null ? null : url(Storage::disk('public')->url($path));
    }

    /**
     * @template T
     *
     * @param  callable(ClinicSettings): T  $get
     * @param  T  $fallback
     * @return T
     */
    private function read(callable $get, mixed $fallback): mixed
    {
        try {
            return $get(app(ClinicSettings::class));
        } catch (Throwable) {
            return $fallback;
        }
    }
}
