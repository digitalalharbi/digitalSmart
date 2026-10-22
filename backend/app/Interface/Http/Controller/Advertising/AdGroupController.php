<?php

declare(strict_types=1);

namespace App\Interface\Http\Controller\Advertising;

use App\Application\Advertising\DTO\AdGroupFilter;
use App\Application\Advertising\DTO\CampaignControlFilter;
use App\Application\Advertising\Query\ListAdGroups;
use App\Application\Shared\Contract\ActorContext;
use App\Domain\Advertising\CampaignObjective;
use App\Domain\Advertising\EntityStatus;
use App\Interface\Http\Controller\Controller;
use App\Interface\Http\Resource\Advertising\AdGroupResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Ad Groups screen: every ad group the reader may see, across clients, projects and platforms.
 *
 * A first-class screen, not a drawer under a campaign — an operator looking for the ad set that is dragging a
 * campaign down should not have to open the campaign first.
 */
final class AdGroupController extends Controller
{
    use ParsesControlFilters;

    public function index(Request $request, ListAdGroups $adGroups, ActorContext $actor): JsonResponse
    {
        $statuses = $this->enums($request, 'status', EntityStatus::class);

        if ($statuses === false) {
            return $this->unknown('status', array_map(
                static fn (EntityStatus $status): string => $status->value,
                EntityStatus::cases(),
            ));
        }

        $objectives = $this->enums($request, 'objective', CampaignObjective::class);

        if ($objectives === false) {
            return $this->unknown('objective', array_map(
                static fn (CampaignObjective $objective): string => $objective->value,
                CampaignObjective::cases(),
            ));
        }

        $sort = $request->query('sort', 'spend');

        if (! is_string($sort) || ! in_array($sort, AdGroupFilter::sorts(), true)) {
            return $this->unknown('sort', AdGroupFilter::sorts());
        }

        $search = $request->query('search');

        $page = $adGroups(
            new CampaignControlFilter(
                clientIds: $this->uuids($request, 'client_id'),
                projectIds: $this->projectScope($request, $actor),
                providers: $this->strings($request, 'provider'),
                externalAccountIds: $this->uuids($request, 'external_account_id'),
                objectives: $objectives,
                campaignIds: $this->uuids($request, 'campaign_id'),
            ),
            new AdGroupFilter(
                statuses: $statuses,
                search: is_string($search) && trim($search) !== '' ? trim($search) : null,
                adGroupIds: $this->uuids($request, 'ad_group_id'),
                reportedNoResults: $request->boolean('no_results'),
                sort: $sort,
                descending: $request->query('direction') === 'desc',
            ),
            $this->intOrNull($request, 'limit'),
            $this->intOrNull($request, 'offset') ?? 0,
            $this->intOrNull($request, 'days'),
        );

        return response()->json(AdGroupResource::page($page));
    }
}
