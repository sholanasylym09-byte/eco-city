<?php

namespace App\Http\Controllers;

use App\Http\Requests\CityRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Action extends Controller
{
    public function __invoke(CityRequest $request)
    {
        $route = $request->route();
        $meta = $route->getAction();
        $id = $route->parameter('id');
        $other = $route->parameter('other');
        try {
            $response = DB::transaction(function () use ($request, $route, $meta, $id, $other) {
                if ($request->user()) {
                    tbl('users')->whereId(auth()->id())->lockForUpdate()->first();
                }
                if (in_array($meta['access'], ['member', 'captain', 'admin'])) {
                    tbl('teams')->orderBy('id')->limit(1)->lockForUpdate()->first();
                }
                Gate::authorize($meta['access'], [$id]);

                return app($meta['service'])->run($route->getName(), $request->validated(), $id, $other);
            }, 4);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['operation' => 'Такая запись уже существует.']);
        }
        Cache::forget('stats');

        return $response->with('ok', 'Готово!');
    }
}
