<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberIsApproved
{
    /**
     * Officers and admins pass through. Self-registered members whose
     * profile is still pending review are sent to the pending page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        if ($user->isOfficer()) {
            return $next($request);
        }

        $member = \App\Support\MemberResolver::fromUser($user);

        if ($member && $member->status === 'pending') {
            if ($request->routeIs('member.pending')) {
                return $next($request);
            }

            return redirect()->route('member.pending');
        }

        return $next($request);
    }
}
