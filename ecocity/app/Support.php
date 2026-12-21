<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function tbl($table)
{
    return DB::table($table);
}
function row($table, $id)
{
    return tbl($table)->where('id', $id)->firstOrFail();
}
function cfg($key)
{
    return config("ecocity.$key");
}
function cityTime($value, $format = 'd.m.Y H:i')
{
    return Carbon::parse($value, 'UTC')->setTimezone('Asia/Almaty')->format($format);
}
function phoneText($phone)
{
    return preg_replace('/^\+7(\d{3})(\d{3})(\d\d)(\d\d)$/', '+7 ($1) $2-$3-$4', $phone);
}
function failIf($condition, $text, $params = [])
{
    if ($condition) {
        throw ValidationException::withMessages(['operation' => is_int($text) ? __("eco.$text", $params) : $text]);
    }
}
function teamOf($id)
{
    return $id ? tbl('members')->where('active', $id)->value('team_id') : null;
}
function roster($id)
{
    return tbl('members')->whereTeamId($id)->whereNull('left_at')->pluck('user_id');
}
function notice($ids, $message, $url)
{
    foreach (collect($ids) as $user_id) {
        if ($user_id) {
            tbl('notices')->insert(compact('message', 'url', 'user_id'));
        }
    }
}
function logCity($action, $entity, $object_id = null, $before = [], $after = [])
{
    $clean = fn ($v) => collect($v)->except(['password', 'remember_token', 'digest', 'temporary', 'token', '_token', 'current_password', 'password_confirmation', 'image'])->all();
    tbl('audit')->insert(compact('action', 'entity', 'object_id') + ['ip' => request()->ip(), 'user_id' => auth()->id(), 'changes' => json_encode([$clean($before), $clean($after)], JSON_UNESCAPED_UNICODE)]);
}
function inviteFor($token)
{
    $i = tbl('invites')->whereDigest(hash('sha256', $token))->whereRevoked(false)->where('expires', '>', now())->where('uses', '<', cfg('invite_max_uses'))->first();
    abort_unless($i,404,__('eco.8'));

    return $i;
}
