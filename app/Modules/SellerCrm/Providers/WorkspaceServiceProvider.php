<?php

namespace App\Modules\SellerCrm\Providers;

use App\Modules\Organizations\Support\WorkspacePolicyRegistrar;
use Illuminate\Support\ServiceProvider;

class WorkspaceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        WorkspacePolicyRegistrar::register();
    }
}
