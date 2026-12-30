<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AboutPageContent;
use App\Support\LinkedCase;
use Inertia\Response;

class AboutController extends Controller
{
    public function __invoke(): Response
    {
        $content = AboutPageContent::getSingleton();

        primeMedia(
            $content->seo_image,
            $content->hero_bg_image,
            $content->growth_image,
            $content->ancient_image,
            $content->narrative_image,
            $content->team_photos,
        );

        $heroBgImage = mediaItem($content->hero_bg_image);

        return $this->page('About', [
            'seoTitle' => $content->seo_title,
            'metaDescription' => $content->meta_description,
            'heroTitle' => $content->hero_title,
            'heroDescription' => $content->hero_description,
            'heroBgImage' => $heroBgImage,
            'credibleTitleLine1' => $content->credible_title_line1,
            'credibleTitleLine2' => $content->credible_title_line2,
            'credibleBody' => $content->credible_body,
            'growthTitleLine1' => $content->growth_title_line1,
            'growthTitleLine2' => $content->growth_title_line2,
            'growthBody' => $content->growth_body,
            'growthImage' => mediaItem($content->growth_image),
            'growthClientName' => $content->growth_client_name,
            'growthTags' => LinkedCase::find($content->growth_case_id)->labels($content->growth_tags),
            'dimensionsTitle' => $content->dimensions_title,
            'dimensionsBody' => $content->dimensions_body,
            'dimensionsImage' => mediaItem($content->dimensions_image),
            'dimensionsImageAlt' => $content->dimensions_image_alt,
            'dimensionsFormulaTitle' => $content->dimensions_formula_title,
            'dimensionsFormulaSubtitle' => $content->dimensions_formula_subtitle,
            'dimensionsCenterTitle' => $content->dimensions_center_title,
            'dimensionsCenterSubtitle' => $content->dimensions_center_subtitle,
            'dimensionsItems' => array_values($content->dimensions_items ?? []),
            'services' => $content->services ?? [],
            'ancientTitleLine1' => $content->ancient_title_line1,
            'ancientTitleLine2' => $content->ancient_title_line2,
            'ancientBody' => $content->ancient_body,
            'ancientImage' => mediaUrl($content->ancient_image),
            'approachTitle' => $content->approach_title,
            'approachBody' => $content->approach_body,
            'narrativeTitle' => $content->narrative_title,
            'narrativeBody' => $content->narrative_body,
            'narrativeButtonText' => $content->narrative_button_text,
            'narrativeButtonHref' => $content->narrative_button_href,
            'narrativeImage' => mediaItem($content->narrative_image),
            'narrativeClientName' => $content->narrative_client_name,
            'narrativeTags' => LinkedCase::find($content->narrative_case_id)->labels($content->narrative_tags),
            'internationalTitleLine1' => $content->international_title_line1,
            'internationalTitleLine2' => $content->international_title_line2,
            'internationalBody' => $content->international_body,
            'teamPhotos' => mediaUrls($content->team_photos),
            'joinTeamText' => $content->join_team_text,
            'joinTeamHref' => $content->join_team_href,
        ], $content->seo_title ?? 'About — Lemon Scented Tea', $content->meta_description, $heroBgImage['url'] ?? null, shareImage: mediaUrl($content->seo_image));
    }
}
