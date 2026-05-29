<?php

namespace App\Http\Controllers\Admin;

use App\Core\AdminMenu;
use App\Core\ValPressHealthCheck;
use App\Http\Controllers\Controller;
use App\Models\SiteHealthIssue;
use Illuminate\Http\Request;

class SiteHealthController extends Controller
{
    public function index()
    {
        AdminMenu::setActive( 'site-health' );

        ValPressHealthCheck::runIfStale();

        $health = ValPressHealthCheck::getStatus();
        $lastRun = (int) get_option( 'site_health_last_run', 0 );

        return view( 'admin.site-health.index', [
            'health' => $health,
            'lastRun' => $lastRun > 0 ? $lastRun : null,
        ] );
    }

    public function run()
    {
        ( new ValPressHealthCheck() )->run();

        return redirect()
            ->route( 'admin.site_health.index' )
            ->with( 'success', __( 'health.health_check_completed' ) );
    }

    public function markFixed( SiteHealthIssue $issue )
    {
        $issue->delete();

        return redirect()
            ->route( 'admin.site_health.index' )
            ->with( 'success', __( 'health.issue_marked_fixed' ) );
    }
}
