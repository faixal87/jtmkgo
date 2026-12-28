<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f0f4ff">
    <meta name="description" content="JTMK POLIMAS offers the Diploma in Information Technology (DIT) with tracks in Software Application Development and Web Design. Meet our staff, find academic advisors and browse subjects.">
    <title>{{ $systemTitle }} · JTMK POLIMAS</title>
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
        <div class="landing-wrap footer-layout">
            <img src="{{ asset('images/organization-chart/polimas-small.webp') }}" alt="POLIMAS logo" width="104" height="45">
            <p>Politeknik Sultan Abdul Halim Mu’adzam Shah</p>
        </div>
    </footer>
</body>
</html>
