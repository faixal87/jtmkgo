<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f0f4ff">
    @php
        $pageTitle = 'JTMK POLIMAS | Carta Organisasi, Staf & Diploma Teknologi Maklumat (DIT)';
        $pageDescription = 'Laman rasmi Jabatan Teknologi Maklumat dan Komunikasi (JTMK), Politeknik Sultan Abdul Halim Mu’adzam Shah (POLIMAS): carta organisasi, penasihat akademik dan subjek Diploma in Information Technology (DIT).';
        $searchDetails = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'WebSite', 'name' => 'JTMK POLIMAS', 'alternateName' => ['JTMK Go', 'JTMK', 'go.jtmkpolimas.com'], 'url' => route('landing')],
                [
                    '@type' => 'EducationalOrganization',
                    'name' => 'JTMK POLIMAS',
                    'alternateName' => ['JTMK', 'Jabatan Teknologi Maklumat dan Komunikasi POLIMAS', 'Department of Information and Communication Technology, POLIMAS'],
                    'url' => route('landing'),
                    'logo' => asset('images/organization-chart/polimas.png'),
                    'parentOrganization' => ['@type' => 'CollegeOrUniversity', 'name' => 'Politeknik Sultan Abdul Halim Mu’adzam Shah', 'alternateName' => 'POLIMAS'],
                ],
            ],
        ];
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ route('landing') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="JTMK POLIMAS">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ route('landing') }}">
    <script type="application/ld+json">{!! json_encode($searchDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @include('layouts.partials.favicon')
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body>
    <a class="skip-link" href="#content">Skip to content</a>

    <header class="site-header">
        <div class="landing-wrap header-layout">
            <a class="wordmark" href="{{ route('landing') }}" aria-label="{{ $systemTitle }}, home">
                @forelse ($logos as $logo)
                    <img class="brand-logo brand-logo-{{ $logoSize }}" src="{{ $logo }}" alt="{{ $systemTitle }}">
                @empty
                    <span>JTMK<span>Go</span></span>
                    <small>POLIMAS</small>
                @endforelse
                <img class="brand-logo brand-logo-{{ $logoSize }}" src="{{ asset('images/organization-chart/polimas-small.webp') }}" alt="Politeknik Sultan Abdul Halim Mu’adzam Shah" width="360" height="134">
            </a>
            <a class="primary-link" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                {{ auth()->check() ? 'Dashboard' : 'Log in' }}
            </a>
        </div>
    </header>

    <main id="content">
        <div class="hero-band">
            <div class="landing-wrap hero">
                <div>
                    <p class="department">Department of Information and Communication Technology</p>
                    <h1>JTMK <span>POLIMAS</span></h1>
                    <p class="intro-description">The Diploma in Information Technology (DIT) provides hands-on training in computing, from programming to platform technologies. Students gain the technical and soft skills to adapt to new technologies and build careers across the ICT sector.</p>
                    <p class="tracks-intro">JTMK offers two tracks</p>
                    <ul class="programme-tracks" aria-label="DIT tracks">
                        <li>
                            <strong>Software Application Development</strong>
                            <span>Design, build and maintain applications, from databases to full-stack systems.</span>
                        </li>
                        <li>
                            <strong>Web Design</strong>
                            <span>Create engaging websites with interface design, multimedia and content management.</span>
                        </li>
                    </ul>
                </div>
                @if ($academic['semester'])
                    <aside class="session-card" aria-label="Current semester summary">
                        <p class="session-caption">Current semester</p>
                        <p class="session-name">{{ $academic['semester'] }}</p>
                        <dl class="session-data">
                            <div><dt>Staff members</dt><dd>{{ $organization['count'] }}</dd></div>
                            <div><dt>Classes</dt><dd>{{ $academic['classCount'] }}</dd></div>
                        </dl>
                    </aside>
                @endif
            </div>
        </div>

        <div class="landing-wrap workspace">
            <nav class="page-tabs" aria-label="JTMK information" data-landing-tabs>
                <a id="tab-organization" href="#organization">
                    <span class="tab-label">Our People</span>
                </a>
                <a id="tab-advisors" href="#advisors">
                    <span class="tab-label">Academic Advisors</span>
                </a>
                <a id="tab-subjects" href="#subjects">
                    <span class="tab-label">Subjects Offered</span>
                    <span class="tab-count">{{ $academic['subjectCount'] }}</span>
                </a>
            </nav>

            <section class="workspace-panel" id="organization" aria-labelledby="tab-organization" data-landing-panel>
                @include('landing.organization', ['organization' => $organization])
            </section>
            <section class="workspace-panel" id="advisors" aria-labelledby="tab-advisors" data-landing-panel>
                @include('landing.advisors', ['academic' => $academic])
            </section>
            <section class="workspace-panel" id="subjects" aria-labelledby="tab-subjects" data-landing-panel>
                @include('landing.subjects', ['academic' => $academic])
            </section>
        </div>
    </main>

    <dialog class="person-dialog" aria-label="Staff details" data-person-dialog>
        <button class="dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
        <div data-dialog-content></div>
    </dialog>

    <footer>
        <p class="landing-wrap">{!! $footerText !!}</p>
    </footer>
</body>
</html>
