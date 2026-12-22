<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = Member::find($request->session()->get('member_id'));

        if (! $member || ! $member->password) {
            $request->session()->forget('member_id');

            return redirect()->route('member.login');
        }

        $request->attributes->set('member', $member);

        if ($member->must_change_password && ! $request->routeIs('member.password.*', 'member.logout')) {
            return redirect()->route('member.password.edit');
        }

        return $next($request);
    }
}
