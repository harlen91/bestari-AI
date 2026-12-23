<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_has_complete_seo_meta_tags_and_valid_json_ld(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['seo.site_url' => 'https://bestariai.edukasikodenusantara.biz.id']);

        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('<meta name="description"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://bestariai.edukasikodenusantara.biz.id/">', $html);
        $this->assertStringContainsString('<meta property="og:title"', $html);
        $this->assertStringContainsString('https://bestariai.edukasikodenusantara.biz.id/images/og-bestari.png', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('index, follow', $html);

        $this->assertSame(1, preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches));
        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $types = array_column($decoded['@graph'] ?? [], '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('SoftwareApplication', $types);

        $appNode = collect($decoded['@graph'])->firstWhere('@type', 'SoftwareApplication');
        $this->assertNotEmpty($appNode['offers']);
        $this->assertSame('IDR', $appNode['offers'][0]['priceCurrency']);
    }

    public function test_sitemap_xml_returns_valid_public_urls(): void
    {
        config(['seo.site_url' => 'https://bestariai.edukasikodenusantara.biz.id']);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('content-type'));

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $this->assertContains('https://bestariai.edukasikodenusantara.biz.id/', $locs);
        $this->assertContains('https://bestariai.edukasikodenusantara.biz.id/register', $locs);
    }

    public function test_private_and_utility_pages_emit_noindex_nofollow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $subscriber = User::where('email', 'reviewer@bestari.ai')->firstOrFail();
        $this->actingAs($subscriber)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $admin = User::where('email', 'admin@bestari.ai')->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_robots_txt_and_brand_seo_assets_exist(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', (string) $robots);
        $this->assertStringContainsString('Disallow: /dashboard', (string) $robots);
        $this->assertStringContainsString('Sitemap: https://bestariai.edukasikodenusantara.biz.id/sitemap.xml', (string) $robots);

        foreach ([
            'favicon.svg',
            'favicon.ico',
            'apple-touch-icon.png',
            'images/og-bestari.png',
            'site.webmanifest',
        ] as $asset) {
            $full = public_path($asset);
            $this->assertFileExists($full);
            $this->assertGreaterThan(0, filesize($full), "Asset {$asset} must not be empty");
        }
    }
}
