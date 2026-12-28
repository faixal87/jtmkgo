<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchEngineVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_landing_page_can_be_indexed(): void
    {
        $landing = $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="'.route('landing').'">', false)
            ->assertSee('JTMK POLIMAS | Carta Organisasi');
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $landing->getContent(), $matches);
        $this->assertSame('JTMK POLIMAS', json_decode($matches[1], true)['@graph'][0]['name']);

        foreach (['/login', '/register', '/forgot-password', '/dashboard', '/missing-page'] as $path) {
            $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->actingAs(User::factory()->create(['account_status' => 'approved', 'is_super_admin' => true]))
            ->get('/staff-directory')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_the_sitemap_lists_only_the_landing_page(): void
    {
        $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent());

        $this->assertCount(1, $sitemap->url);
        $this->assertSame(route('landing'), (string) $sitemap->url[0]->loc);
        $this->assertStringContainsString('Sitemap: https://go.jtmkpolimas.com/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }
}
