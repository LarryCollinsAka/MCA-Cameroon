<?php

namespace Database\Seeders;

use App\Models\Cms\ContentBlock;
use App\Models\Cms\HeroSlide;
use App\Models\Cms\HeroSlideTranslation;
use App\Models\Cms\MediaAsset;
use App\Models\Cms\MediaAssetTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Seeds clearly identified demonstration content for local review.
 *
 * This seeder is deliberately NOT called by DatabaseSeeder.
 * It must never be used to publish unverified institutional information.
 *
 * Demonstration hero photographs use direct external URLs. They are not
 * downloaded or registered as local media assets by this seeder.
 *
 * Official institutional photographs should eventually be uploaded and
 * managed through the CMS media library.
 */
class DemoContentSeeder extends Seeder
{
    /**
     * Stable identifier used to distinguish our demo records from editorial
     * content. The HTML comment is not displayed by the Markdown renderer.
     */
    private const MARKER = '<!-- MCA_DEMO_CONTENT:';

    /**
     * Demonstration images.
     *
     * These are original flat illustrations created for this project (not
     * photographs). They ship in database/seeders/demo-images/ and are copied
     * to the media disk by this seeder, so nothing is downloaded or hot-linked
     * and no third-party licence applies. Each carries a visible
     * "Demonstration image" label.
     *
     * Replace them with official, rights-cleared photographs in the Media
     * library. For third-party photographs, record the credit, source link and
     * licence on the hero slide (the fields are shared by all languages).
     *
     * "image_credit" is unique per slide and is also how this seeder finds its
     * own slides again, so keep the values distinct.
     */
    private const DEMO_CREDIT = 'Demonstration illustration created for this website';

    private const MEDIA = [
        'hero' => [
            'path' => 'demo/hero-cameroon.jpg',
            'filename' => 'hero-cameroon.jpg',
            'image_credit' => self::DEMO_CREDIT.' (hills at sunrise)',
            'title' => [
                'en' => 'Hills at sunrise — demonstration illustration',
                'fr' => 'Collines au lever du soleil — illustration de démonstration',
            ],
            'alt' => [
                'en' => 'Illustration of green hills under a rising sun',
                'fr' => 'Illustration de collines vertes sous un soleil levant',
            ],
            'caption' => [
                'en' => 'Demonstration illustration; not a photograph and not an MCA project image.',
                'fr' => 'Illustration de démonstration ; ni une photographie, ni une image d’un projet du MCA.',
            ],
        ],
        'development' => [
            'path' => 'demo/development-planning-cameroon.jpg',
            'filename' => 'development-planning-cameroon.jpg',
            'image_credit' => self::DEMO_CREDIT.' (city and crane)',
            'title' => [
                'en' => 'City under construction — demonstration illustration',
                'fr' => 'Ville en construction — illustration de démonstration',
            ],
            'alt' => [
                'en' => 'Illustration of buildings and a construction crane',
                'fr' => 'Illustration d’immeubles et d’une grue de chantier',
            ],
            'caption' => [
                'en' => 'Demonstration illustration; not a record of an MCA Cameroon activity.',
                'fr' => 'Illustration de démonstration ; ne constitue pas un compte rendu d’activité du MCA Cameroun.',
            ],
        ],
        'monitoring' => [
            'path' => 'demo/monitoring-evaluation-cameroon.jpg',
            'filename' => 'monitoring-evaluation-cameroon.jpg',
            'image_credit' => self::DEMO_CREDIT.' (progress chart)',
            'title' => [
                'en' => 'Progress chart — demonstration illustration',
                'fr' => 'Graphique de progression — illustration de démonstration',
            ],
            'alt' => [
                'en' => 'Illustration of a rising bar chart and a magnifying glass',
                'fr' => 'Illustration d’un graphique en barres croissant et d’une loupe',
            ],
            'caption' => [
                'en' => 'Demonstration illustration; not evidence of a programme result.',
                'fr' => 'Illustration de démonstration ; ne constitue pas une preuve de résultat de programme.',
            ],
        ],
        'engagement' => [
            'path' => 'demo/stakeholder-engagement-cameroon.jpg',
            'filename' => 'stakeholder-engagement-cameroon.jpg',
            'image_credit' => self::DEMO_CREDIT.' (people in dialogue)',
            'title' => [
                'en' => 'People in dialogue — demonstration illustration',
                'fr' => 'Personnes en dialogue — illustration de démonstration',
            ],
            'alt' => [
                'en' => 'Illustration of people sitting around a table in conversation',
                'fr' => 'Illustration de personnes discutant autour d’une table',
            ],
            'caption' => [
                'en' => 'Demonstration illustration; does not show a real consultation.',
                'fr' => 'Illustration de démonstration ; ne montre pas une consultation réelle.',
            ],
        ],
    ];

    /**
     * Content is educational and explanatory. It does not claim that a
     * Compact is signed, active, or being implemented in Cameroon.
     */
    private const PAGES = [
        'about' => [
            'en' => <<<'MD'
## About this platform

This website is a demonstration of how an institutional information platform for MCA Cameroon could present its mandate, governance information, programme resources and public communications.

The Millennium Challenge Corporation (MCC) is a United States government agency that works with eligible partner countries on time-limited development compacts and other assistance programmes. These arrangements are country-led and are subject to eligibility, agreement, approval and implementation requirements.

**Institutional status:** This demonstration does not establish that a Compact with Cameroon has been signed, approved or entered implementation. Official institutional information must be validated before publication.
MD,
            'fr' => <<<'MD'
## À propos de cette plateforme

Ce site est une démonstration de la manière dont une plateforme institutionnelle du MCA Cameroun pourrait présenter son mandat, les informations relatives à sa gouvernance, les ressources des programmes et les communications publiques.

La Millennium Challenge Corporation (MCC) est une agence du gouvernement des États-Unis qui travaille avec des pays partenaires éligibles dans le cadre de programmes d’aide et de compacts de développement à durée déterminée. Ces dispositifs sont pilotés par les pays partenaires et sont soumis à des conditions d’éligibilité, d’accord, d’approbation et de mise en œuvre.

**Statut institutionnel :** Cette démonstration ne signifie pas qu’un Compact avec le Cameroun a été signé, approuvé ou mis en œuvre. Toute information institutionnelle officielle devra être validée avant publication.
MD,
        ],
        'mandate' => [
            'en' => <<<'MD'
## Institutional mandate

A national entity established to coordinate a development compact would typically support institutional coordination, stakeholder engagement, programme preparation and communication between national counterparts and development partners.

Its precise legal mandate, powers, reporting lines and responsibilities must be defined by the applicable national instruments and any relevant programme agreement.

This page is an explanatory demonstration, not a statement of an established legal mandate for an MCA Cameroon entity.
MD,
            'fr' => <<<'MD'
## Mandat institutionnel

Une entité nationale créée pour coordonner un compact de développement pourrait notamment contribuer à la coordination institutionnelle, à la concertation avec les parties prenantes, à la préparation des programmes et à la communication entre les institutions nationales et les partenaires au développement.

Son mandat juridique, ses pouvoirs, ses liens hiérarchiques et ses responsabilités doivent être définis par les textes nationaux applicables et tout accord de programme pertinent.

Cette page est une démonstration explicative et ne constitue pas une déclaration relative à un mandat juridique établi pour une entité MCA Cameroun.
MD,
        ],
        'governance' => [
            'en' => <<<'MD'
## Governance and accountability

Effective programme governance depends on clearly assigned responsibilities, documented decisions, transparent oversight and appropriate controls.

A programme's actual governance arrangements should identify the competent authorities, decision-making bodies, membership rules, delegated powers, reporting obligations and mechanisms for managing conflicts of interest.

No committee membership, appointment or governance decision is asserted by this demonstration. Such information must be sourced from approved institutional instruments.
MD,
            'fr' => <<<'MD'
## Gouvernance et redevabilité

Une gouvernance efficace repose sur une répartition claire des responsabilités, la traçabilité des décisions, un contrôle transparent et des mécanismes de contrôle appropriés.

Les dispositifs de gouvernance réels d’un programme doivent préciser les autorités compétentes, les organes de décision, les règles de composition, les pouvoirs délégués, les obligations de rapportage et les mécanismes de gestion des conflits d’intérêts.

Cette démonstration ne présente aucune composition de comité, nomination ou décision de gouvernance comme étant officielle. Ces informations doivent provenir de textes institutionnels approuvés.
MD,
        ],
        'programme' => [
            'en' => <<<'MD'
## Programme information

Development compact models generally begin with country eligibility and a process of analysis, consultation and programme development. Any resulting agreement is subject to formal negotiation, approval and entry-into-force requirements.

Programme information published here should distinguish clearly between preparation, approval, implementation, completion and evaluation. Budgets, timelines, project locations, beneficiaries and expected results must only be published when supported by authoritative documentation.

This demonstration does not assert that a Cameroon Compact or implementation programme is currently active.
MD,
            'fr' => <<<'MD'
## Informations sur les programmes

Les modèles de compact de développement commencent généralement par l’éligibilité du pays, suivie d’un processus d’analyse, de concertation et d’élaboration du programme. Tout accord éventuel est soumis à des exigences formelles de négociation, d’approbation et d’entrée en vigueur.

Les informations publiées doivent distinguer clairement la préparation, l’approbation, la mise en œuvre, l’achèvement et l’évaluation. Les budgets, calendriers, zones d’intervention, bénéficiaires et résultats attendus ne doivent être publiés que sur la base de documents faisant autorité.

Cette démonstration n’affirme pas qu’un Compact ou un programme de mise en œuvre est actuellement actif au Cameroun.
MD,
        ],
        'monitoring' => [
            'en' => <<<'MD'
## Monitoring and evaluation

Monitoring and evaluation (M&E) help programme teams and stakeholders understand whether activities are being delivered as planned, whether intended outputs and outcomes are emerging, and what adjustments may be needed.

A credible M&E framework defines indicators, baselines, targets, data sources, collection methods, responsibilities and reporting frequency. Evaluation findings should explain their methods and limitations.

No programme indicators, targets or results are reported on this demonstration page. Verified figures should be accompanied by their source, reference period and approval status.
MD,
            'fr' => <<<'MD'
## Suivi et évaluation

Le suivi et l’évaluation (S&E) aident les équipes de programme et les parties prenantes à comprendre si les activités sont réalisées comme prévu, si les produits et effets attendus se concrétisent et quels ajustements peuvent être nécessaires.

Un cadre crédible de S&E définit les indicateurs, les valeurs de référence, les cibles, les sources de données, les méthodes de collecte, les responsabilités et la fréquence des rapports. Les conclusions des évaluations doivent préciser leurs méthodes et leurs limites.

Cette page de démonstration ne présente aucun indicateur, aucune cible ni aucun résultat de programme. Les données vérifiées devront être accompagnées de leur source, de leur période de référence et de leur statut de validation.
MD,
        ],
        'activities' => [
            'en' => <<<'MD'
## Activities and stakeholder engagement

Institutional development programmes may involve consultations, technical workshops, public information sessions and coordination meetings.

Any activity published on an institutional website should include verified information about its purpose, organiser, date, location and intended participants. Reports and photographs should be linked to the actual activity and cleared for publication.

The material on this page is explanatory demonstration content. It does not report that any such activity has taken place.
MD,
            'fr' => <<<'MD'
## Activités et concertation avec les parties prenantes

Les programmes de développement institutionnel peuvent comprendre des consultations, des ateliers techniques, des séances d’information du public et des réunions de coordination.

Toute activité publiée sur un site institutionnel doit comporter des informations vérifiées sur son objectif, son organisateur, sa date, son lieu et les participants concernés. Les comptes rendus et photographies doivent correspondre à l’activité réelle et être autorisés pour publication.

Le contenu de cette page est fourni à titre de démonstration explicative. Il ne signifie pas que de telles activités ont eu lieu.
MD,
        ],
        'resources' => [
            'en' => <<<'MD'
## Resources and documents

An institutional resource centre can provide approved policies, programme documents, reports, presentations, procurement information and public notices.

Documents should display their publication date, issuing authority, version and current status. Superseded documents should be clearly identified, and public downloads should be checked to ensure that they do not contain restricted or personal information.

No official MCA Cameroon document or procurement notice is being issued through this demonstration content.
MD,
            'fr' => <<<'MD'
## Ressources et documents

Un centre de ressources institutionnel peut mettre à disposition des politiques approuvées, des documents de programme, des rapports, des présentations, des informations sur les marchés publics et des avis destinés au public.

Les documents doivent indiquer leur date de publication, l’autorité émettrice, leur version et leur statut actuel. Les documents remplacés doivent être clairement identifiés et les fichiers téléchargeables doivent être vérifiés afin d’éviter toute divulgation d’informations confidentielles ou personnelles.

Ce contenu de démonstration ne publie aucun document officiel ni avis de marché du MCA Cameroun.
MD,
        ],
    ];

    /**
     * Homepage news-panel entries. These are explicitly labelled
     * demonstration explainers, not official announcements.
     */
    private const ARTICLES = [
        [
            'key' => 'mcc-compact-model',
            'type' => 'news',
            'featured' => true,
            'slug' => [
                'en' => 'demo-understanding-the-compact-model',
                'fr' => 'demo-comprendre-le-modele-de-compact',
            ],
            'title' => [
                'en' => 'Demonstration explainer: Understanding the Compact model',
                'fr' => 'Article de démonstration : comprendre le modèle de Compact',
            ],
            'summary' => [
                'en' => 'An introductory overview of how country-led development compacts are generally prepared, governed and evaluated.',
                'fr' => 'Un aperçu introductif de la préparation, de la gouvernance et de l’évaluation des compacts de développement pilotés par les pays partenaires.',
            ],
            'body' => [
                'en' => <<<'MD'
> **DEMONSTRATION CONTENT — NOT AN OFFICIAL MCA CAMEROON ANNOUNCEMENT.**

A development compact is generally designed around a partner country's priorities and is subject to eligibility, analytical, consultation and approval processes.

The preparation process can involve economic analysis, identification of constraints to growth, assessment of proposed interventions, stakeholder consultation and the development of an implementation and evaluation framework.

The specific status, scope and arrangements of any country programme must always be confirmed through official documents.
MD,
                'fr' => <<<'MD'
> **CONTENU DE DÉMONSTRATION — CECI N’EST PAS UNE COMMUNICATION OFFICIELLE DU MCA CAMEROUN.**

Un compact de développement est généralement conçu autour des priorités d’un pays partenaire et demeure soumis à des processus d’éligibilité, d’analyse, de concertation et d’approbation.

Sa préparation peut comprendre une analyse économique, l’identification des contraintes à la croissance, l’examen des interventions proposées, la concertation avec les parties prenantes et l’élaboration d’un cadre de mise en œuvre et d’évaluation.

Le statut, la portée et les modalités de tout programme national doivent toujours être confirmés au moyen de documents officiels.
MD,
            ],
            'media' => 'development',
        ],
        [
            'key' => 'monitoring-evaluation',
            'type' => 'news',
            'featured' => false,
            'slug' => [
                'en' => 'demo-why-monitoring-and-evaluation-matter',
                'fr' => 'demo-pourquoi-le-suivi-et-evaluation-comptent',
            ],
            'title' => [
                'en' => 'Demonstration explainer: Why monitoring and evaluation matter',
                'fr' => 'Article de démonstration : pourquoi le suivi et l’évaluation sont essentiels',
            ],
            'summary' => [
                'en' => 'How sound evidence, clear indicators and transparent reporting contribute to accountable development programmes.',
                'fr' => 'Comment des données fiables, des indicateurs clairs et des rapports transparents contribuent à la redevabilité des programmes de développement.',
            ],
            'body' => [
                'en' => <<<'MD'
> **DEMONSTRATION CONTENT — NOT AN OFFICIAL MCA CAMEROON ANNOUNCEMENT.**

Monitoring tracks implementation and helps identify whether planned activities are taking place. Evaluation examines the relevance, effectiveness and results of an intervention using defined methods and evidence.

Good practice includes documenting data sources, maintaining consistent definitions, checking data quality and communicating limitations. Reporting should distinguish planned targets from measured results.

No Cameroon programme results or performance figures are presented in this illustrative article.
MD,
                'fr' => <<<'MD'
> **CONTENU DE DÉMONSTRATION — CECI N’EST PAS UNE COMMUNICATION OFFICIELLE DU MCA CAMEROUN.**

Le suivi permet d’observer l’avancement de la mise en œuvre et de déterminer si les activités prévues sont réalisées. L’évaluation examine la pertinence, l’efficacité et les résultats d’une intervention à partir de méthodes et de données définies.

Les bonnes pratiques consistent notamment à documenter les sources de données, à maintenir des définitions cohérentes, à vérifier la qualité des données et à communiquer les limites de l’analyse. Les rapports doivent distinguer les cibles prévues des résultats effectivement mesurés.

Cet article illustratif ne présente aucun résultat ni aucune donnée de performance d’un programme au Cameroun.
MD,
            ],
            'media' => 'monitoring',
        ],
        [
            'key' => 'stakeholder-engagement',
            'type' => 'news',
            'featured' => false,
            'slug' => [
                'en' => 'demo-inclusive-stakeholder-engagement',
                'fr' => 'demo-concertation-inclusive-des-parties-prenantes',
            ],
            'title' => [
                'en' => 'Demonstration explainer: Inclusive stakeholder engagement',
                'fr' => 'Article de démonstration : une concertation inclusive des parties prenantes',
            ],
            'summary' => [
                'en' => 'Why accessible information and meaningful consultation are important in public development initiatives.',
                'fr' => 'Pourquoi l’accès à l’information et une concertation réelle sont importants dans les initiatives publiques de développement.',
            ],
            'body' => [
                'en' => <<<'MD'
> **DEMONSTRATION CONTENT — NOT AN OFFICIAL MCA CAMEROON ANNOUNCEMENT.**

Meaningful stakeholder engagement helps ensure that development priorities and proposed interventions are informed by a range of perspectives.

An inclusive approach considers accessibility, language, geographic reach, representation and the practical ability of people to participate. Consultation processes should explain what is being considered, how contributions can be submitted and how feedback will be used.

This article describes general principles. It does not announce a consultation or claim that one has taken place in Cameroon.
MD,
                'fr' => <<<'MD'
> **CONTENU DE DÉMONSTRATION — CECI N’EST PAS UNE COMMUNICATION OFFICIELLE DU MCA CAMEROUN.**

Une concertation réelle des parties prenantes contribue à ce que les priorités de développement et les interventions proposées tiennent compte d’une diversité de points de vue.

Une approche inclusive prend en considération l’accessibilité, les langues, la couverture géographique, la représentativité et la capacité concrète des personnes à participer. Les processus de consultation doivent expliquer les sujets examinés, les modalités de contribution et l’utilisation prévue des observations recueillies.

Cet article présente des principes généraux. Il n’annonce aucune consultation et ne prétend pas qu’une consultation a eu lieu au Cameroun.
MD,
            ],
            'media' => 'engagement',
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'DemoContentSeeder is restricted to local and testing environments.'
            );
        }

        $status = config('cms.seed_status')
            ?? (app()->environment(['local', 'testing']) ? 'published' : 'draft');

        $locales = ['en', 'fr'];

        foreach ($locales as $locale) {
            if (! \App\Models\Locale::query()->where('code', $locale)->exists()) {
                throw new RuntimeException(
                    "The {$locale} locale is missing. Run CmsFoundationSeeder first."
                );
            }
        }

        // Register the demonstration illustrations (copied from database/seeders/demo-images).
        $media = $this->seedMedia($locales);

        $this->seedPageBodies($locales);
        $this->seedArticles($locales, $status, $media);
        $this->syncDemoHeroSlides($media, $status);

        $this->command?->info('Demo content seeding completed.');
        $this->command?->line('Only demo-owned records were created or updated.');
        $this->command?->line('Demonstration illustrations were copied to the media library (no downloads).');
    }

    /**
     * Register optional image files already present on the configured media
     * disk. No HTTP requests or image downloads are performed here.
     *
     * Existing local images may still be used for news article cover media.
     * The absence of these files does not prevent the homepage hero carousel
     * from displaying its demonstration images.
     *
     * @param array<int, string> $locales
     * @return array<string, MediaAsset>
     */
    private function seedMedia(array $locales): array
    {
        $disk = config('cms.media.disk', 'public');
        $storage = Storage::disk($disk);
        $assets = [];

        foreach (self::MEDIA as $key => $definition) {
            $path = $definition['path'];

            // Copy the shipped demonstration image into the media disk when missing.
            $this->ensureDemoFile($storage, $path, $definition['filename']);

            if (! $storage->exists($path)) {
                continue;
            }

            try {
                $absolutePath = $storage->path($path);
            } catch (Throwable) {
                $this->command?->warn(
                    "Skipped local demo image because the configured disk does not expose local paths: {$path}"
                );

                continue;
            }

            $imageInfo = @getimagesize($absolutePath);

            if (
                $imageInfo === false
                || ! in_array(
                    $imageInfo['mime'] ?? '',
                    ['image/jpeg', 'image/png', 'image/webp'],
                    true
                )
            ) {
                $this->command?->warn(
                    "Skipped invalid or unsupported local image file: {$path}"
                );

                continue;
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mimeType = $imageInfo['mime'];
            $checksum = hash_file('sha256', $absolutePath);

            $asset = MediaAsset::withTrashed()
                ->where('disk', $disk)
                ->where('path', $path)
                ->first();

            if ($asset?->trashed()) {
                $asset->restore();
            }

            if (! $asset) {
                $asset = new MediaAsset();
            }

            $asset->fill([
                'disk' => $disk,
                'path' => $path,
                'original_name' => $definition['filename'],
                'mime_type' => $mimeType,
                'extension' => $extension,
                'kind' => 'image',
                'size_bytes' => $storage->size($path),
                'width' => $imageInfo[0],
                'height' => $imageInfo[1],
                'checksum' => $checksum,
            ]);

            $asset->save();

            foreach ($locales as $locale) {
                MediaAssetTranslation::query()->updateOrCreate(
                    [
                        'media_asset_id' => $asset->id,
                        'locale' => $locale,
                    ],
                    [
                        'title' => $definition['title'][$locale],
                        'alt' => $definition['alt'][$locale],
                        'caption' => $definition['caption'][$locale],
                    ]
                );
            }

            $assets[$key] = $asset;

            $this->command?->info("Registered existing local demo image: {$path}");
        }

        return $assets;
    }

    /**
     * Copy database/seeders/demo-images/<file> to the media disk when it is missing.
     * Never overwrites a file that already exists (an editor may have replaced it).
     */
    private function ensureDemoFile($storage, string $path, string $filename): void
    {
        if ($storage->exists($path)) {
            return;
        }

        $source = database_path('seeders/demo-images/'.$filename);

        if (! is_file($source)) {
            return;
        }

        $stream = fopen($source, 'rb');

        try {
            $storage->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Fill only empty or unmistakable foundation-placeholder page bodies.
     *
     * Existing editorial page copy is never replaced.
     *
     * @param array<int, string> $locales
     */
    private function seedPageBodies(array $locales): void
    {
        foreach (self::PAGES as $pageKey => $translations) {
            $page = Page::query()->where('key', $pageKey)->first();

            if (! $page) {
                $this->command?->warn("Page '{$pageKey}' not found; skipped.");

                continue;
            }

            foreach ($locales as $locale) {
                $translation = PageTranslation::query()
                    ->where('page_id', $page->id)
                    ->where('locale', $locale)
                    ->first();

                if (! $translation) {
                    $this->command?->warn(
                        "Missing {$locale} translation for page '{$pageKey}'; skipped."
                    );

                    continue;
                }

                if (! $this->isReplaceablePlaceholder($translation->body)) {
                    continue;
                }

                $translation->body = self::MARKER . "page:{$pageKey}:{$locale} -->\n\n"
                    . $this->demoNotice($locale)
                    . "\n\n"
                    . $translations[$locale];

                $translation->save();
            }
        }
    }

    /**
     * Create bilingual demo news entries without overwriting editor content.
     *
     * @param array<int, string> $locales
     * @param array<string, MediaAsset> $media
     */
    private function seedArticles(array $locales, string $status, array $media): void
    {
        foreach (self::ARTICLES as $article) {
            $englishSlug = $article['slug']['en'];

            $post = Post::query()
                ->whereHas('translations', function ($query) use ($englishSlug): void {
                    $query->where('locale', 'en')->where('slug', $englishSlug);
                })
                ->first();

            $isNew = ! $post;

            if ($isNew) {
                $post = Post::create([
                    'type' => $article['type'],
                    'is_featured' => $article['featured'],
                    'is_active' => true,
                    'cover_media_id' => isset($media[$article['media'] ?? ''])
                        ? $media[$article['media']]->id
                        : null,
                ]);
            } else {
                // Update only the media/feature fields of a known demo post.
                $englishTranslation = $post->translations()
                    ->where('locale', 'en')
                    ->first();

                if (
                    ! $englishTranslation
                    || ! str_contains((string) $englishTranslation->body, self::MARKER)
                ) {
                    $this->command?->warn(
                        "A post already uses '{$englishSlug}' but is not marked as demo content; skipped."
                    );

                    continue;
                }

                $post->is_featured = $article['featured'];
                $post->is_active = true;

                if (isset($media[$article['media'] ?? ''])) {
                    $post->cover_media_id = $media[$article['media']]->id;
                }

                $post->save();
            }

            foreach ($locales as $locale) {
                $translation = $post->translations()
                    ->where('locale', $locale)
                    ->first();

                if ($translation && ! str_contains(
                    (string) $translation->body,
                    self::MARKER
                )) {
                    $this->command?->warn(
                        "Preserved existing {$locale} translation for '{$englishSlug}'."
                    );

                    continue;
                }

                $post->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'status' => $status,
                        'slug' => $article['slug'][$locale],
                        'title' => $article['title'][$locale],
                        'summary' => $article['summary'][$locale],
                        'body' => self::MARKER . "article:{$article['key']}:{$locale} -->\n\n"
                            . $article['body'][$locale],
                        'published_at' => null,
                    ]
                );
            }
        }
    }

    /**
     * Synchronise the three demonstration homepage slides.
     *
     * The foundation-created first slide is preserved. Additional slides are
     * found by their unique image credit, so rerunning this seeder is idempotent.
     *
     * The demonstration illustration is attached as a local MediaAsset.
     *
     * @param array<string, MediaAsset> $media
     */
    private function syncDemoHeroSlides(array $media, string $status): void
    {
        $block = ContentBlock::query()
            ->where('key', 'home-hero')
            ->first();

        if (! $block) {
            $this->command?->warn('The home-hero block was not found.');

            return;
        }

        $slides = [
            [
                'key' => 'hero',
                'order' => 0,
                'content' => [
                    'en' => [
                        'kicker' => 'Millennium Challenge Account · Cameroon',
                        'title' => 'Strengthening institutions. Advancing development priorities.',
                        'intro' => '[Proposed copy, subject to institutional approval]',
                        'primary_label' => 'Our mandate',
                        'primary_url' => '/en/about/mandate',
                        'secondary_label' => 'The MCA Programme',
                        'secondary_url' => '/en/programme',
                        'image_alt' => self::MEDIA['hero']['alt']['en'],
                        'image_placeholder' => '',
                    ],
                    'fr' => [
                        'kicker' => 'Millennium Challenge Account · Cameroun',
                        'title' => 'Renforcer les institutions. Faire progresser les priorités de développement.',
                        'intro' => '[Texte proposé, sous réserve de validation institutionnelle]',
                        'primary_label' => 'Notre mandat',
                        'primary_url' => '/fr/a-propos/mandat',
                        'secondary_label' => 'Le programme MCA',
                        'secondary_url' => '/fr/programme',
                        'image_alt' => self::MEDIA['hero']['alt']['fr'],
                        'image_placeholder' => '',
                    ],
                ],
            ],
            [
                'key' => 'development',
                'order' => 1,
                'content' => [
                    'en' => [
                        'kicker' => 'Our development priorities',
                        'title' => 'Investing in people and places.',
                        'intro' => 'Explore the priorities and development themes that can shape institutional programmes and partnerships.',
                        'primary_label' => 'Explore the programme',
                        'primary_url' => '/en/programme',
                        'secondary_label' => 'Our mandate',
                        'secondary_url' => '/en/about/mandate',
                        'image_alt' => self::MEDIA['development']['alt']['en'],
                        'image_placeholder' => '',
                    ],
                    'fr' => [
                        'kicker' => 'Nos priorités de développement',
                        'title' => 'Investir dans les populations et les territoires.',
                        'intro' => 'Découvrez les priorités et les thèmes de développement qui peuvent orienter les programmes institutionnels et les partenariats.',
                        'primary_label' => 'Découvrir le programme',
                        'primary_url' => '/fr/programme',
                        'secondary_label' => 'Notre mandat',
                        'secondary_url' => '/fr/a-propos/mandat',
                        'image_alt' => self::MEDIA['development']['alt']['fr'],
                        'image_placeholder' => '',
                    ],
                ],
            ],
            [
                'key' => 'monitoring',
                'order' => 2,
                'content' => [
                    'en' => [
                        'kicker' => 'Accountability and results',
                        'title' => 'Tracking progress. Learning. Improving.',
                        'intro' => 'Discover how monitoring, evaluation and learning can support transparency, accountability and better development outcomes.',
                        'primary_label' => 'Explore our approach',
                        'primary_url' => '/en/programme',
                        'secondary_label' => 'Our mandate',
                        'secondary_url' => '/en/about/mandate',
                        'image_alt' => self::MEDIA['monitoring']['alt']['en'],
                        'image_placeholder' => '',
                    ],
                    'fr' => [
                        'kicker' => 'Redevabilité et résultats',
                        'title' => 'Suivre les progrès. Apprendre. Améliorer.',
                        'intro' => 'Découvrez comment le suivi, l’évaluation et l’apprentissage peuvent contribuer à la transparence, à la redevabilité et à de meilleurs résultats de développement.',
                        'primary_label' => 'Découvrir notre approche',
                        'primary_url' => '/fr/programme',
                        'secondary_label' => 'Notre mandat',
                        'secondary_url' => '/fr/a-propos/mandat',
                        'image_alt' => self::MEDIA['monitoring']['alt']['fr'],
                        'image_placeholder' => '',
                    ],
                ],
            ],
        ];

        foreach ($slides as $definition) {
            $key = $definition['key'];
            $metadata = self::MEDIA[$key];
            $asset = $media[$key] ?? null;

            if ($key === 'hero') {
                // This is the slide created by CmsFoundationSeeder.
                $slide = $block->heroSlides()
                    ->orderBy('sort_order')
                    ->first();

                if (! $slide) {
                    $slide = new HeroSlide();
                    $slide->content_block_id = $block->id;
                }
            } else {
                $slide = $block->heroSlides()
                    ->where('image_credit', $metadata['image_credit'])
                    ->first();

                if (! $slide) {
                    $slide = new HeroSlide();
                    $slide->content_block_id = $block->id;
                }
            }

            $slide->sort_order = $definition['order'];
            $slide->is_active = true;

            // Only replace the media reference when a local demo file exists.
            // Otherwise, preserve any locally uploaded image already assigned.
            if ($asset) {
                $slide->media_asset_id = $asset->id;
            }

            $slide->image_credit = $metadata['image_credit'];
            // Original illustrations: no third-party source or licence.
            $slide->source_url = null;
            $slide->license_name = null;
            $slide->license_url = null;
            $slide->save();

            foreach (['en', 'fr'] as $locale) {
                $translation = $slide->translations()
                    ->where('locale', $locale)
                    ->first();

                if ($key === 'hero' && $translation) {
                    // Preserve the foundation slide's existing editorial copy.
                    // Add or refresh only the demonstration image information.
                    $content = $translation->content ?? [];

                    $content['image_alt'] = $metadata['alt'][$locale];
                    unset($content['image_url']);

                    $translation->content = $content;
                    $translation->save();

                    continue;
                }

                $slide->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'status' => $status,
                        'content' => $definition['content'][$locale],
                        'published_at' => $status === 'published' ? now() : null,
                    ]
                );
            }

            $this->command?->info("Synchronised homepage hero slide: {$key}");
        }
    }

    /**
     * Only replace blank bodies or text that clearly identifies itself as
     * unfinished foundation placeholder copy.
     */
    private function isReplaceablePlaceholder(?string $body): bool
    {
        if (blank($body)) {
            return true;
        }

        $text = mb_strtolower(strip_tags($body));

        $phrases = [
            'placeholder',
            'coming soon',
            'being prepared',
            'to be added',
            'content will be added',
            'page is being prepared',
            'contenu provisoire',
            'bientôt disponible',
            'en cours de préparation',
            'sera ajouté',
            'sera ajoutée',
            'contenu à venir',
        ];

        foreach ($phrases as $phrase) {
            if (str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function demoNotice(string $locale): string
    {
        return $locale === 'fr'
            ? '> **CONTENU DE DÉMONSTRATION — À VALIDER AVANT TOUTE PUBLICATION OFFICIELLE.**'
            : '> **DEMONSTRATION CONTENT — VALIDATION REQUIRED BEFORE OFFICIAL PUBLICATION.**';
    }
}
