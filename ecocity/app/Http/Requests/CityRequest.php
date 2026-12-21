<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CityRequest extends FormRequest
{
    protected function prepareForValidation()
    {
        foreach (['team', 'name', 'email', 'phone'] as $key) {
            if (is_string($v = $this->input($key))) {
                $this->merge([$key => match ($key) {
                    'email' => mb_strtolower(trim($v)),'phone' => preg_replace('/^[78]/', '+7', preg_replace('/[\s()+-]/', '', $v)),default => preg_replace('/\s+/u', ' ', trim($v))
                }]);
            }
        }
    }

    public function messages(): array
    {
        return ['email.unique' => __('eco.0'), 'phone.unique' => 'Этот телефон уже используется.', 'required' => 'Заполните поле.', 'email' => 'Проверьте адрес электронной почты.', 'confirmed' => 'Пароли не совпадают.', 'regex' => 'Проверьте формат поля.', 'unique' => 'Такое значение уже занято.', 'min' => 'Минимум :min.', 'max' => 'Максимум :max.', 'current_password' => 'Неверный пароль.', 'accepted' => 'Необходимо согласие.', 'required_if' => 'Заполните поле.'];
    }

    public function rules(): array
    {
        $op = $this->route()->getName();
        $id = $op === 'profile.save' ? $this->user()->id : null;
        $contact = ['email' => ['required', 'email', 'max:160', Rule::unique('users')->ignore($id)], 'phone' => ['required', 'regex:/^\+7\d{10}$/', Rule::unique('users')->ignore($id)], 'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL-]+( [\pL-]+)+$/u']];
        $password = ['password' => 'required|string|min:8|confirmed'];
        $reason = ['reason' => 'required|string|min:10|max:500'];

        return match ($op) {
            'register.save' => $contact + $password,'profile.save' => $contact,'password.save' => $password + ['current_password' => 'required|current_password'],
            'login.save' => ['email' => 'required|email', 'password' => 'required|string', 'remember' => 'sometimes|accepted'],
            'volunteer.save' => $this->filled('website') ? [] : $contact + ['format' => 'required|in:solo,team', 'team' => 'exclude_unless:format,team|required|string|max:50', 'area_id' => 'required|integer|exists:areas,id', 'times' => 'required|array|min:1', 'times.*' => 'in:Будние дни утром,Будние дни вечером,Выходные дни', 'comment' => 'nullable|string|max:1000', 'consent' => 'accepted'],
            'block','reject','remove' => $reason,
            'team.create','team.update' => ['name' => ['required', 'string', 'min:3', 'max:50', Rule::unique('teams')->ignore($this->route('id'))], 'description' => 'nullable|string|max:2000'],
            'transfer' => ['current_password' => 'required|current_password'],
            'decline' => ['comment' => 'nullable|string|max:1000'],
            'status' => ['status' => 'required|in:open,closed,cancelled,draft,done', 'reason' => 'nullable|required_if:status,cancelled|string|min:10|max:500'],
            'present' => ['ids' => 'sometimes|array', 'ids.*' => 'integer'],
            'event.create','event.update' => ['name' => 'required|string|min:5|max:150', 'area_id' => 'required|integer|exists:areas,id', 'description' => 'required|string|min:50|max:10000', 'address' => 'required|string|max:255', 'capacity' => 'required|integer|min:'.cfg('min_team_size').'|max:1000', 'starts' => 'required|date_format:Y-m-d\TH:i', 'ends' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts', function ($a, $v, $fail) {
                if (strtotime($v) - strtotime((string) $this->starts) > 43200) {
                    $fail('Не более 12 часов.');
                }
            }], 'opens' => 'required|date_format:Y-m-d\TH:i', 'closes' => 'required|date_format:Y-m-d\TH:i|after_or_equal:opens|before_or_equal:starts', 'version' => $op === 'event.update' ? 'required|integer' : 'prohibited', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=800,min_height=450', 'delete_image' => 'sometimes|accepted'],
            default => []
        };
    }
}
