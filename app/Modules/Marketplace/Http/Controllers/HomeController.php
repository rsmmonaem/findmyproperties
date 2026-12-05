<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Services\HomePageService;
use App\Modules\SavedAlerts\Services\SavedPropertyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly HomePageService $homePageService,
        private readonly SavedPropertyService $savedPropertyService,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->homePageService->getHomeData();
        $user = $request->user();

        return view('home', [
            ...$data,
            'savedPropertyIds' => $this->savedPropertyService->getSavedPropertyIds($user),
            'userSavedCount' => $this->savedPropertyService->getSavedCount($user),
        ]);
    }
}
