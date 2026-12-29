<?php

namespace App\Mail\Concerns;

trait UsesVefiriBrand
{
    /**
     * @return array<string, string>
     */
    protected function brandData(): array
    {
        $brandUrl = $this->brandUrl();

        return [
            'brandName' => (string) config('app.name', 'Vefiri'),
            'brandUrl' => $brandUrl,
            'brandHost' => (string) (parse_url($brandUrl, PHP_URL_HOST) ?: 'vefiri.com'),
            'brandLogoUrl' => $brandUrl.'/images/email/vefiri-icon.png',
            'supportEmail' => (string) config('vefiri.support_email', 'support@vefiri.com'),
        ];
    }

    protected function brandUrl(): string
    {
        return rtrim((string) config('vefiri.url', 'https://vefiri.com'), '/');
    }

    protected function brandRoute(string $name, mixed $parameters = []): string
    {
        return $this->brandUrl().route($name, $parameters, false);
    }
}
