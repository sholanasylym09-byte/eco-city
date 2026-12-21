<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $d = fn ($n, $h = 0) => now('Asia/Almaty')->startOfDay()->addDays($n)->addHours($h)->utc();
        foreach (['Уборка парков и скверов' => 'park', 'Очистка берегов водоёмов' => 'river', 'Уборка городских улиц' => 'street', 'Озеленение территорий' => 'greening'] as $name => $pic) {
            DB::table('areas')->insert(['name' => $name, 'picture' => "/images/event-$pic.jpg"]);
        }
        $password = Hash::make('userpass1');
        foreach (range(1, 32) as $i) {
            $name = match ($i) {
                31 => 'Администратор EcoCity',32 => 'Второй администратор',default => ['Алия', 'Илья', 'София', 'Арман', 'Дана', 'Тимур'][($i - 1) % 6].' '.['Ким', 'Ли', 'Пак', 'Цой', 'Чен'][intdiv($i - 1, 6)]
            };
            $email = match ($i) {
                31 => 'admin',32 => 'admin2',default => sprintf('user%02d', $i)
            }.'@ecocity.wsk';
            DB::table('users')->insert(compact('name', 'email') + ['password' => $i <= 30 ? $password : Hash::make($i == 31 ? 'adminpass' : 'adminpass2'), 'admin' => $i > 30, 'phone' => '+770100000'.sprintf('%02d', $i), 'blocked' => $i == 30 ? 'Нарушение правил сообщества' : null, 'created_at' => $d(-60), 'updated_at' => now()]);
        }
        foreach ([['Зелёный патруль', 1, 5], ['Чистый берег', 6, 12], ['Эко-десант', 13, 20], ['Листопад', 21, 23], ['Городские садовники', 24, 25], ['Одиночка', 26, 26], ['Старая гвардия', 27, 27]] as [$name,$a,$b]) {
            $t = DB::table('teams')->insertGetId(['name' => $name, 'description' => 'Вместе заботимся о природе Астаны.', 'captain_id' => $a == 27 ? null : $a, 'dissolved_at' => $a == 27 ? $d(-30) : null, 'created_at' => $d(-40)]);
            foreach (range($a, $b) as $i) {
                DB::table('members')->insert(['team_id' => $t, 'user_id' => $i, 'created_at' => $d($i == 5 ? -10 : -40), 'left_at' => $i == 27 ? $d(-30) : null, 'reason' => $i == 27 ? 'Команда расформирована' : null]);
            }
        }
        foreach ([[27, 4], [28, 1], [28, 3], [29, 2]] as [$u,$t]) {
            DB::table('requests')->insert(['user_id' => $u, 'team_id' => $t, 'status' => $u == 29 ? 'rejected' : 'pending', 'updated_at' => now()->subHours(2)]);
        }
        foreach ([1, 2] as $i) {
            DB::table('invites')->insert(['team_id' => 2, 'digest' => hash('sha256', 'TESTINVITE000000000000000000000000000000'.$i), 'expires' => now()->addHours($i == 1 ? config('ecocity.invite_ttl_hours') : -1)]);
        }
        foreach ([
            ['Субботник в Центральном парке', 1, 7, 10, 14, -5, 5, 20, 'open', 'Центральный парк'],
            ['Очистка берега реки Есиль', 2, 7, 13, 17, -5, 6, 15, 'open', 'Набережная Есиля'],
            ['Чистые улицы Старого города', 3, 12, 9, 12, -3, 10, 10, 'open', 'ул. Кенесары, 40'],
            ['Высадка деревьев в сквере Победы', 4, 2, 10, 15, -10, -1, 30, 'closed', 'Сквер Победы'],
            ['Весенняя уборка набережной', 2, -20, 10, 13, -35, -22, 25, 'done', 'Набережная Есиля'],
            ['Эко-марафон', 3, 15, 8, 12, -10, 10, 50, 'cancelled', 'пр. Республики, 10'],
            ['Озеленение школьного двора', 4, 30, 10, 13, 5, 25, 20, 'draft', 'Школа № 5'],
            ['Уборка лесопарка', 1, 25, 10, 14, 2, 20, 40, 'open', 'Лесопарк'],
        ] as [$name,$area_id,$day,$start,$end,$a,$b,$capacity,$status,$address]) {
            $reason = $status == 'cancelled' ? 'Неблагоприятный прогноз погоды: штормовое предупреждение' : null;
            $id = DB::table('events')->insertGetId(compact('name', 'area_id', 'capacity', 'status', 'address', 'reason') + ['description' => $name.'. Встречаемся у входа за десять минут до начала. Координатор выдаст перчатки и инвентарь, проведёт инструктаж и распределит участки.', 'starts' => $d($day, $start), 'ends' => $d($day, $end), 'opens' => $d($a), 'closes' => $d($b)]);
            foreach (match ($status) {
                'closed' => ['draft', 'open', 'closed'],'done' => ['draft', 'open', 'closed', 'done'],'cancelled' => ['draft', 'open', 'cancelled'],'draft' => ['draft'],default => ['draft', 'open']
            } as $s) {
                DB::table('history')->insert(['event_id' => $id, 'user_id' => 31, 'status' => $s, 'created_at' => match ($s) {
                    'draft' => $d($a - 1),'open' => $d($a),'closed' => $d($b),'done' => $d($day, $end),default => now()
                }, 'reason' => $s == 'cancelled' ? $reason : null]);
            }
        }
        foreach ([[1, 1], [1, 2], [2, 3], [3, 3], [3, 1], [4, 4], [4, 5], [5, 1], [5, 3], [6, 2]] as [$e,$t]) {
            $ids = DB::table('members')->whereTeamId($t)->when($e == 5, fn ($q) => $q->where('user_id', '!=', 5))->pluck('user_id');
            $s = $e == 6 ? 'cancelled' : ($e == 3 && $t == 1 ? 'waiting' : 'confirmed');
            $r = DB::table('registrations')->insertGetId(['event_id' => $e, 'team_id' => $t, 'size' => $ids->count(), 'status' => $s]);
            if ($s == 'confirmed') {
                foreach ($ids as $i) {
                    DB::table('participants')->insert(['registration_id' => $r, 'user_id' => $i, 'present' => $e == 5 && $i < 19]);
                }
            }
        }
        foreach ([null, 'Листопад', 'Новые лица', null, null] as $k => $team) {
            DB::table('applications')->insert(['name' => $k == 3 ? 'Дана Чен' : 'Мира '.['Ли', 'Пак', 'Ким', 'Цой', 'Чен'][$k], 'email' => $k == 3 ? 'user29@ecocity.wsk' : "guest$k@ecocity.wsk", 'phone' => $k == 3 ? '+77010000029' : "+7702111111$k", 'area_id' => 1, 'team' => $team, 'times' => '["Выходные дни"]', 'user_id' => $k == 3 ? 29 : null, 'status' => ['pending', 'pending', 'pending', 'approved', 'rejected'][$k], 'reason' => $k == 4 ? 'Контактные данные неверны' : null]);
        }
        foreach (['Получена заявка', 'Регистрация подтверждена', 'Добро пожаловать'] as $k => $message) {
            DB::table('notices')->insert(['message' => $message, 'user_id' => 1, 'seen' => $k == 2, 'url' => '/teams/1']);
        }
    }
}
