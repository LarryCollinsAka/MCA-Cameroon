@php
    $isFrench = app()->getLocale() === 'fr';
@endphp

<header class="relative z-40 bg-white">
    {{-- Cameroon national colours --}}
    <div class="flex h-1.5 w-full" aria-hidden="true">
        <div class="w-1/3 bg-brand-green"></div>
        <div class="w-1/3 bg-brand-red"></div>
        <div class="w-1/3 bg-brand-yellow"></div>
    </div>

    {{-- Institutional information bar --}}
    <div class="bg-ink text-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-3 text-xs sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <p class="font-medium tracking-wide">
                {{ $isFrench ? 'RÉPUBLIQUE DU CAMEROUN' : 'REPUBLIC OF CAMEROON' }}
                <span class="mx-2 text-white/40">|</span>
                {{ $isFrench ? 'Paix – Travail – Patrie' : 'Peace – Work – Fatherland' }}
            </p>

            <div class="flex items-center gap-4">
                <span class="text-white/70">
                    {{ $isFrench ? 'Site institutionnel' : 'Institutional website' }}
                </span>

                <div class="flex items-center gap-2" aria-label="{{ $isFrench ? 'Choisir la langue' : 'Choose language' }}">
                    <a
                        href="{{ url('/en') }}"
                        lang="en"
                        hreflang="en"
                        @if (! $isFrench) aria-current="page" class="font-bold text-brand-yellow" @else class="text-white/70 transition hover:text-white" @endif
                    >EN</a>

                    <span class="text-white/40" aria-hidden="true">/</span>

                    <a
                        href="{{ url('/fr') }}"
                        lang="fr"
                        hreflang="fr"
                        @if ($isFrench) aria-current="page" class="font-bold text-brand-yellow" @else class="text-white/70 transition hover:text-white" @endif
                    >FR</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Main navigation --}}
    <div class="border-b border-border">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 lg:px-8">
            <a href="{{ url('/' . app()->getLocale()) }}" class="flex shrink-0 flex-col" aria-label="MCA Cameroon — {{ $isFrench ? 'Accueil' : 'Home' }}">
                <span class="font-heading text-2xl font-extrabold tracking-tight text-brand-green">
                    MCA <span class="text-ink">CAMEROON</span>
                </span>
                <span class="mt-0.5 text-[0.65rem] font-medium uppercase tracking-[0.16em] text-ink-soft">
                    {{ $isFrench ? 'Comité de pilotage' : 'Steering Committee' }}
                </span>
            </a>

            {{-- Desktop navigation --}}
            <nav class="hidden items-center gap-5 xl:flex" aria-label="{{ $isFrench ? 'Navigation principale' : 'Main navigation' }}">
                <details class="group relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 py-3 text-sm font-semibold text-ink transition hover:text-brand-green [&::-webkit-details-marker]:hidden">
                        {{ $isFrench ? 'À propos' : 'About' }}
                        <svg class="h-3.5 w-3.5 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </summary>

                    <div class="absolute left-0 top-full z-50 w-[min(920px,90vw)] border-t-2 border-brand-yellow bg-white p-8 shadow-xl">
                        <div class="grid grid-cols-4 gap-8">
                            <div>
                                <h2 class="mb-4 text-xs font-bold uppercase tracking-widest text-brand-green">
                                    {{ $isFrench ? 'MCA Cameroun' : 'MCA Cameroon' }}
                                </h2>
                                <ul class="space-y-3 text-sm text-ink-soft">
                                    <li><a class="hover:text-brand-green" href="#mandate">{{ $isFrench ? 'Mandat et missions' : 'Mandate and responsibilities' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#institutional-context">{{ $isFrench ? 'Contexte institutionnel' : 'Institutional context' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#about">{{ $isFrench ? 'Présentation générale' : 'Overview' }}</a></li>
                                </ul>
                            </div>

                            <div>
                                <h2 class="mb-4 text-xs font-bold uppercase tracking-widest text-brand-green">
                                    {{ $isFrench ? 'Gouvernance' : 'Governance' }}
                                </h2>
                                <ul class="space-y-3 text-sm text-ink-soft">
                                    <li><a class="hover:text-brand-green" href="#governance">{{ $isFrench ? 'Cadre de gouvernance' : 'Governance framework' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#steering-committee">{{ $isFrench ? 'Comité de pilotage' : 'Steering Committee' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#stakeholders">{{ $isFrench ? 'Parties prenantes' : 'Stakeholders' }}</a></li>
                                </ul>
                            </div>

                            <div>
                                <h2 class="mb-4 text-xs font-bold uppercase tracking-widest text-brand-green">
                                    {{ $isFrench ? 'Documents clés' : 'Key documents' }}
                                </h2>
                                <ul class="space-y-3 text-sm text-ink-soft">
                                    <li><a class="hover:text-brand-green" href="#legal-framework">{{ $isFrench ? 'Textes réglementaires' : 'Legal framework' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#publications">{{ $isFrench ? 'Publications' : 'Publications' }}</a></li>
                                    <li><a class="hover:text-brand-green" href="#resources">{{ $isFrench ? 'Ressources documentaires' : 'Document resources' }}</a></li>
                                </ul>
                            </div>

                            <div class="flex flex-col justify-between bg-surface p-5">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-widest text-brand-green">
                                        {{ $isFrench ? 'Découvrir' : 'Discover' }}
                                    </span>
                                    <h2 class="mt-3 font-heading text-xl font-bold leading-snug text-ink">
                                        {{ $isFrench ? 'Comprendre le rôle du MCA Cameroun' : 'Understanding the role of MCA Cameroon' }}
                                    </h2>
                                    <p class="mt-3 text-sm leading-relaxed text-ink-soft">
                                        {{ $isFrench ? 'Découvrez le mandat, le cadre institutionnel et les ressources disponibles.' : 'Explore the mandate, institutional framework and available resources.' }}
                                    </p>
                                </div>
                                <a href="#mandate" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-green hover:underline">
                                    {{ $isFrench ? 'En savoir plus' : 'Learn more' }}
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </details>

                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#programme">
                    {{ $isFrench ? 'Programme' : 'Programme' }}
                </a>
                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#monitoring-evaluation">
                    {{ $isFrench ? 'Suivi-évaluation' : 'Monitoring & Evaluation' }}
                </a>
                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#activities">
                    {{ $isFrench ? 'Activités' : 'Activities' }}
                </a>
                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#news">
                    {{ $isFrench ? 'Actualités' : 'News & Media' }}
                </a>
                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#opportunities">
                    {{ $isFrench ? 'Opportunités' : 'Opportunities' }}
                </a>
                <a class="py-3 text-sm font-semibold text-ink transition hover:text-brand-green" href="#contact">
                    {{ $isFrench ? 'Contact' : 'Contact' }}
                </a>
            </nav>

            {{-- Mobile navigation --}}
            <details class="relative xl:hidden">
                <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center border border-border text-ink [&::-webkit-details-marker]:hidden">
                    <span class="sr-only">{{ $isFrench ? 'Ouvrir le menu' : 'Open navigation menu' }}</span>
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                </summary>

                <nav class="absolute right-0 top-full z-50 mt-5 max-h-[75vh] w-[min(340px,90vw)] overflow-y-auto border-t-2 border-brand-yellow bg-white p-6 shadow-xl" aria-label="{{ $isFrench ? 'Navigation mobile' : 'Mobile navigation' }}">
                    <ul class="space-y-1 text-sm font-semibold text-ink">
                        <li><a class="block py-3 hover:text-brand-green" href="#about">{{ $isFrench ? 'À propos' : 'About MCA Cameroon' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#programme">{{ $isFrench ? 'Programme' : 'Programme' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#monitoring-evaluation">{{ $isFrench ? 'Suivi-évaluation' : 'Monitoring & Evaluation' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#activities">{{ $isFrench ? 'Activités' : 'Activities' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#news">{{ $isFrench ? 'Actualités et médias' : 'News & Media' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#opportunities">{{ $isFrench ? 'Opportunités' : 'Opportunities' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#resources">{{ $isFrench ? 'Ressources' : 'Resources' }}</a></li>
                        <li><a class="block py-3 hover:text-brand-green" href="#contact">{{ $isFrench ? 'Contact' : 'Contact' }}</a></li>
                    </ul>
                </nav>
            </details>
        </div>
    </div>
</header>
