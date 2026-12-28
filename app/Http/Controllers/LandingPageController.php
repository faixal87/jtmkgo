<?php

namespace App\Http\Controllers;

use App\Services\LandingPageData;
use App\Support\BrandingSettings;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __invoke(LandingPageData $data, BrandingSettings $branding): View
    {
        $settings = $branding->all();

        return view('welcome', [
            'academic' => $data->academic(),
            'organization' => $data->organization(),
            'systemTitle' => $settings['system_title'] ?: 'JTMK Go!',
            'footerText' => $settings['footer_text'],
            'logoSize' => $settings['landing_logo_size'],
            'logos' => collect(['landing_page_logo_1', 'landing_page_logo_2'])
                ->map(fn (string $key) => $branding->asset($settings[$key]))
                ->filter(),
        ]);
    }
}
