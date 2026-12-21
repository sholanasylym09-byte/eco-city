<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class Accounts
{
    public function run($op, $data, $id, $other)
    {
        $r = request();
        $u = Auth::user();
        switch ($op) {
            case 'login.save':
                $key = $data['email'].'|'.$r->ip();
                abort_if(RateLimiter::tooManyAttempts($key, cfg('login_max_attempts')), 429, __('eco.2', ['seconds' => RateLimiter::availableIn($key)]));
                $user = User::whereEmail($data['email'])->first();
                if (! $user || ! Hash::check($data['password'], $user->password) || $user->blocked) {
                    RateLimiter::hit($key, 60);
                    logCity('Отказ во входе', 'users', $user?->id);

                    return back()->withInput($r->only('email'))->withErrors(['email' => __($user?->blocked && Hash::check($data['password'], $user->password) ? 'eco.3' : 'eco.1')]);
                }
                RateLimiter::clear($key);
                Auth::login($user, $r->boolean('remember'));
                $r->session()->regenerate();
                logCity('Вход', 'users', $user->id);

                return redirect()->intended('/');
            case 'logout':
                Auth::logout();
                $r->session()->invalidate();
                $r->session()->regenerateToken();

                return redirect('/');
            case 'register.save':
                Auth::login(User::forceCreate($data));
                $r->session()->regenerate();

                return redirect()->intended('/');
            case 'profile.save':$u->forceFill($data)->save();
                break;
            case 'password.save':
                $u->forceFill(['password' => Hash::make($data['password']), 'temporary' => false, 'remember_token' => Str::random(60)])->save();
                tbl('sessions')->whereUserId($u->id)->where('id', '!=', session()->getId())->delete();

                return redirect('/profile');
            case 'volunteer.save':
                if (! $r->filled('website')) {
                    abort_if(RateLimiter::tooManyAttempts('form'.$r->ip(), cfg('volunteer_form_rate_limit')), 429);
                    failIf(tbl('applications')->whereActive($data['email'])->exists(), 'Заявка уже на рассмотрении.');
                    RateLimiter::hit('form'.$r->ip(), 3600);
                    unset($data['format'],$data['consent']);
                    $data['times'] = json_encode($data['times']);
                    $id = tbl('applications')->insertGetId($data);
                    notice(tbl('users')->whereAdmin(1)->pluck('id'), "Новая заявка №$id", '/applications');
                }

                return redirect('/volunteer/thanks')->with('number', $id ?: random_int(10, 99));
            case 'approve':case 'reject':
                $a = tbl('applications')->lockForUpdate()->find($id);
                abort_unless($a, 404);
                failIf($a->status != 'pending', 19, ['id' => $id]);
                if ($op === 'approve') {
                    failIf(User::whereEmail($a->email)->exists(), 0);
                    failIf(User::wherePhone($a->phone)->exists(), 'Телефон уже занят.');
                    $pass = Str::password(12);
                    $new = User::forceCreate(['email' => $a->email, 'name' => $a->name, 'phone' => $a->phone, 'temporary' => true, 'password' => $pass]);
                    $data = ['status' => 'approved', 'user_id' => $new->id];
                    if ($a->team) {
                        $team = tbl('teams')->whereName($a->team)->whereNull('dissolved_at')->first();
                        if ($team && roster($team->id)->count() < cfg('max_team_size')) {
                            tbl('requests')->insert(['team_id' => $team->id, 'user_id' => $new->id, 'status' => 'pending']);
                            notice($team->captain_id, 'Новая заявка', '/teams/'.$team->id);
                        } else {
                            session()->flash('warning', 'Команда не найдена или заполнена.');
                        }
                    }
                    $message = "Заявка одобрена. Ваш временный пароль: $pass";
                } else {
                    $data['status'] = 'rejected';
                    $message = 'Заявка отклонена. '.$data['reason'];
                }
                tbl('applications')->whereId($id)->update($data);
                logCity($op, 'applications', $id, $a, $data);
                DB::afterCommit(fn () => Mail::to($a->email)->send(new Letter($message)));
                break;
            case 'block':case 'unblock':
                $target = row('users', $id);
                abort_if($target->admin, 403);
                if ($op === 'block' && ($t = teamOf($id))) {
                    app(Teams::class)->leave($t, $id, 'Заблокирован');
                }
                $update = ['blocked' => $data['reason'] ?? null];
                tbl('users')->whereId($id)->update($update);
                logCity($op, 'users', $id, $target, $update);
                break;
            case 'read':case 'readAll':
                $q = tbl('notices')->whereUserId($u->id);
                if ($id) {
                    $q->whereId($id);
                    abort_unless($q->exists(),404);
                }$q->update(['seen' => true]);
                break;
        }

        return back();
    }
}
