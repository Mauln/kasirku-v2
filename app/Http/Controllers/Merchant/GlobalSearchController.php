<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Search\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class GlobalSearchController extends Controller
{
    public function __construct(private readonly GlobalSearchService $searchService) {}

    public function results(Request $request): JsonResponse|Response
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $query = (string) $request->query('q', '');
        $payload = $this->searchService->search($user, $query);

        if ($request->wantsJson() && $request->header('X-Partial') !== 'true') {
            return response()->json($payload);
        }

        return response()
            ->view('merchant.partials.search-results', $payload)
            ->header('X-Partial-Response', 'true')
            ->header('Vary', 'X-Partial');
    }
}
