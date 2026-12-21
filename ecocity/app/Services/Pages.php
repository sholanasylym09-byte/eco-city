<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class Pages
{
    public function show($page, $id)
    {
        $r = request();
        $u = auth()->user();
        $admin = $u?->admin;
        $tid = teamOf($u?->id);
        $mine = $tid ? row('teams', $tid) : null;
        $captain = $mine && $mine->captain_id == $u->id;
        $areas = tbl('areas')->pluck('name', 'id');
        $nav = ['/' => 'Главная', '/about' => 'О компании', '/events' => 'Мероприятия'];
        if (! $u) {
            $nav += ['/volunteer' => 'Как стать волонтёром', '/login' => 'Вход', '/register' => 'Регистрация'];
        } else {
            $nav['/teams'] = 'Команды';
            if ($mine) {
                $nav["/teams/$tid"] = 'Моя команда';
            }
            if ($admin) {
                $nav += ['/users' => 'Пользователи', '/applications' => 'Заявки волонтёров · '.tbl('applications')->whereStatus('pending')->count(), '/reports' => 'Отчёты', '/audit' => 'Журнал'];
            }
            $nav += ['/notifications' => 'Уведомления · '.tbl('notices')->whereUserId($u->id)->whereSeen(0)->count(), '/profile' => 'Профиль'];
        }
        $title = ['home' => 'Сделаем город чище вместе', 'about' => 'О компании', 'events' => 'Экологические мероприятия', 'login' => 'Вход', 'register' => 'Регистрация', 'volunteer' => 'Как стать волонтёром', 'thanks' => 'Спасибо за заявку', 'profile' => 'Мой профиль', 'password' => 'Смена пароля', 'users' => 'Пользователи', 'applications' => 'Заявки волонтёров', 'teams' => 'Команды', 'newTeam' => 'Создать команду', 'newEvent' => 'Создать мероприятие', 'editEvent' => 'Изменить мероприятие №'.$id, 'audit' => 'Журнал действий', 'notifications' => 'Уведомления', 'reports' => 'Отчёты'][$page] ?? 'EcoCity';
        $search = '%'.$r->string('q').'%';
        $period = function ($q, $field) use ($r) {
            foreach (['from', 'to'] as $key) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $r->string($key)) && strtotime($r->$key) !== false) {
                    $q->where($field, $key == 'from' ? '>=' : '<=', Carbon::parse($r->$key, 'Asia/Almaty')->setTime($key == 'from' ? 0 : 23, 59 * ($key == 'to'), 59 * ($key == 'to'))->utc());
                }
            }

return $q;
        };
        $events = tbl('events as e')->join('areas as a', 'a.id', 'e.area_id')->select('e.*', 'a.picture', 'a.name as area')->selectSub(tbl('registrations')->selectRaw('coalesce(sum(size),0)')->whereColumn('event_id', 'e.id')->whereStatus('confirmed'), 'taken')->selectSub(tbl('registrations')->select('status')->whereColumn('event_id', 'e.id')->where('active', $tid ?: 0), 'booking');
        if (! $admin) {
            $events->where('e.status', '!=', 'draft');
        }
        switch ($page) {
            case 'teams':
                $list = tbl('teams as t')->leftJoin('users as u', 'u.id', 't.captain_id')->select('t.*', 'u.name as captain')->selectSub(tbl('members')->selectRaw('count(*)')->whereColumn('team_id', 't.id')->whereNull('left_at'), 'members_count')->whereNull('t.dissolved_at')->orderBy('t.name')->paginate(12);
                break;
            case 'team':
                $team = row('teams', $id);
                $members = tbl('members as m')->join('users as u', 'u.id', 'm.user_id')->where('m.team_id', $id)->whereNull('m.left_at')->select('u.*', 'm.created_at as joined')->orderBy('m.created_at')->get();
                break;
            case 'notifications':$list = tbl('notices')->whereUserId($u->id)->latest('id')->paginate(15);
                break;
            case 'profile':
                $list = tbl('participants as p')->join('registrations as b', 'p.registration_id', 'b.id')->join('events as e', 'e.id', 'b.event_id')->where('p.user_id', $u->id)->where('b.status', 'confirmed')->select('e.*', 'p.present')->orderByDesc('starts')->get();
                break;
            case 'applications':
                $list = tbl('applications')->whereStatus($r->input('status', 'pending'))->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('email', 'like', $search))->oldest()->paginate(15);
                break;
            case 'users':case 'export':
                $digits = preg_replace('/^8/', '7', preg_replace('/\D/', '', $search));
                $q = tbl('users as u')->leftJoin('members as m', 'm.active', 'u.id')->leftJoin('teams as t', 't.id', 'm.team_id')->select('u.id', 'u.name', 'u.email', 'u.phone', 'u.admin', 'u.blocked', 'u.created_at', 't.name as team', 't.captain_id')->where(fn ($q) => $q->where('u.name', 'like', $search)->orWhere('u.email', 'like', $search)->when($digits, fn ($q) => $q->orWhere('u.phone', 'like', "%$digits%")));
                foreach (['blocked' => 'blocked', 'joined' => 'team_id'] as $k => $field) {
                    if ($r->filled($k)) {
                        $q->whereNull($field, 'and', $r->boolean($k));
                    }
                }
                $q->orderBy($r->sort == 'date' ? 'u.created_at' : 'u.name', $r->desc ? 'desc' : 'asc')->orderBy('u.id');
                if ($page == 'export') {
                    return $this->csv(['Имя', 'Телефон', 'Почта', 'Команда', 'Статус', 'Регистрация'], $q->lazy()->map(fn ($v) => [$v->name, phoneText($v->phone), $v->email, $v->team.($v->captain_id == $v->id ? ' (Капитан)' : ''), $v->blocked ? 'Заблокирован' : 'Активен', localtime($v->created_at)]));
                }
                $list = $q->paginate(15);
                break;
            case 'home':case 'about':
                $stats = Cache::remember('stats', now()->addMinutes(cfg('stats_cache_minutes')), fn () => ['волонтёров' => tbl('users')->whereAdmin(0)->whereNull('blocked')->count(), 'команд' => tbl('teams')->whereNull('dissolved_at')->count(), 'мероприятий завершено' => tbl('events')->whereStatus('done')->count(), 'посещений' => tbl('participants')->join('registrations', 'registration_id', 'registrations.id')->join('events', 'event_id', 'events.id')->where('events.status', 'done')->where('registrations.status', 'confirmed')->wherePresent(1)->count()]);
                $counts = tbl('events')->whereStatus('open')->groupBy('area_id')->selectRaw('area_id,count(*) n')->pluck('n', 'area_id');
                $events->whereIn('e.status', ['open', 'closed'])->where('starts', '>', now());
                $next = $tid ? (clone $events)->havingNotNull('booking')->orderBy('starts')->first() : null;
                $list = $events->orderByRaw("e.status='open' desc")->orderBy('starts')->limit(3)->get();
                break;
            case 'events':
                $events->where(fn ($q) => $q->where('e.name', 'like', $search)->orWhere('address', 'like', $search));
                foreach (['area_id', 'status'] as $k) {
                    if ($r->filled($k)) {
                        $events->where('e.'.$k, $r->$k);
                    }
                }
                if ($r->free) {
                    $events->havingRaw('capacity>taken');
                }
                if ($r->sort == 'free') {
                    $events->orderByRaw('capacity-taken desc');
                }
                $list = $period($events, 'starts')->orderByRaw('case when starts>=? then starts end is null,case when starts>=? then starts end asc,starts desc', [now(), now()])->paginate(9);
                break;
            case 'editEvent':case 'event':
                $e = $events->where('e.id', $id)->firstOrFail();
                if ($page == 'event') {
                    $title = $e->name;
                }
                $bookings = tbl('registrations as b')->join('teams as t', 'b.team_id', 't.id')->whereEventId($id)->select('b.*', 't.name')->orderBy('b.id')->get();
                $people = tbl('participants as p')->join('users as u', 'p.user_id', 'u.id')->whereIn('registration_id', $bookings->where('status', 'confirmed')->pluck('id'))->select('p.*', 'u.name')->get();
                $history = tbl('history')->leftJoin('users', 'user_id', 'users.id')->whereEventId($id)->select('history.*', 'users.name')->orderBy('history.id')->get();
                break;
            case 'robots':return response("User-agent: *\nDisallow: /profile\nDisallow: /teams\nDisallow: /invite\nDisallow: /users\nDisallow: /audit\nDisallow: /applications\nDisallow: /notifications\nDisallow: /reports\nSitemap: ".url('/sitemap.xml'))->header('Content-Type', 'text/plain');
            case 'sitemap':$xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
                foreach (['/', '/about', '/events', '/volunteer', '/register', '/login'] as $path) {
                    $xml .= '<url><loc>'.e(url($path)).'</loc></url>';
                }
                foreach (tbl('events')->where('status', '!=', 'draft')->get() as $v) {
                    $xml .= '<url><loc>'.e(url('/events/'.$v->id)).'</loc><lastmod>'.substr($v->updated_at, 0, 10).'</lastmod></url>';
                }

                return response($xml.'</urlset>')->header('Content-Type', 'application/xml');
                /* more */
        }

        return view('page', get_defined_vars());
    }

    private function csv($header, $rows)
    {
        return response()->streamDownload(function () use ($header,$rows) {
            $f = fopen('php://output','w');
            fwrite($f,"\xEF\xBB\xBF");
            fputcsv($f,$header,';','"','');
            foreach ($rows as $line) {
                fputcsv($f,array_map(fn ($v) => preg_match('/^[=+@-]/',(string) $v) ? "'".$v : $v,$line),';','"','');
            }
        }, 'ecocity.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
