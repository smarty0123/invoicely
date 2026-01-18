<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->current_organization_id) {
            $firstOrg = $user->organizations()->first();

            if ($firstOrg) {
                $user->update(['current_organization_id' => $firstOrg->id]);
            } else {
                return redirect()->route('organizations.create')
                    ->with('message', 'Please create an organization to continue.');
            }
        }

        $user->load('currentOrganization');

        view()->share('currentOrganization', $user->currentOrganization);

        return $next($request);
    }
}
