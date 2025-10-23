<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Permissions
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param Array $accessNames
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $accessNames)
    {
        $data = $request->user()->load(['roles','roles.permissions'=>function($query) use ($accessNames){
            $query->where('title',$accessNames);
        }]);
        if(sizeof($data->roles) == 0){
            return abort(403);
        }
        if(sizeof($data->roles[0]->permissions) == 0){
            return abort(403);
        }
        return $next($request);
    }
}
