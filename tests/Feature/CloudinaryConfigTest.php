<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class CloudinaryConfigTest extends TestCase
{
    public function test_it_falls_back_to_cloudinary_url_when_explicit_credentials_are_blank(): void
    {
        $config = $this->resolveCloudinaryConfig([
            'CLOUDINARY_URL' => 'cloudinary://api-key:api-secret@prod-cloud',
            'CLOUDINARY_CLOUD_NAME' => '',
            'CLOUDINARY_API_KEY' => '',
            'CLOUDINARY_API_SECRET' => '',
        ]);

        $this->assertSame('prod-cloud', $config['cloud']);
        $this->assertSame('api-key', $config['key']);
        $this->assertSame('api-secret', $config['secret']);
    }

    public function test_explicit_credentials_take_precedence_over_cloudinary_url(): void
    {
        $config = $this->resolveCloudinaryConfig([
            'CLOUDINARY_URL' => 'cloudinary://url-key:url-secret@url-cloud',
            'CLOUDINARY_CLOUD_NAME' => 'explicit-cloud',
            'CLOUDINARY_API_KEY' => 'explicit-key',
            'CLOUDINARY_API_SECRET' => 'explicit-secret',
        ]);

        $this->assertSame('explicit-cloud', $config['cloud']);
        $this->assertSame('explicit-key', $config['key']);
        $this->assertSame('explicit-secret', $config['secret']);
    }

    public function test_cloudinary_url_works_without_explicit_credentials(): void
    {
        $config = $this->resolveCloudinaryConfig([
            'CLOUDINARY_URL' => 'cloudinary://url-key:url-secret@url-cloud',
            'CLOUDINARY_CLOUD_NAME' => null,
            'CLOUDINARY_API_KEY' => null,
            'CLOUDINARY_API_SECRET' => null,
        ]);

        $this->assertSame('url-cloud', $config['cloud']);
        $this->assertSame('url-key', $config['key']);
        $this->assertSame('url-secret', $config['secret']);
    }

    /**
     * @param  array<string, string|null>  $variables
     * @return array{cloud: string, key: string, secret: string}
     */
    private function resolveCloudinaryConfig(array $variables): array
    {
        $process = new Process(
            [PHP_BINARY, '-r', 'require "vendor/autoload.php"; echo json_encode((require "config/services.php")["cloudinary"]);'],
            base_path(),
            $variables,
        );

        $process->mustRun();

        return json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }
}
