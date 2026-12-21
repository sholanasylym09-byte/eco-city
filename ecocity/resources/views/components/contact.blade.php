@props(['person'=>null])
<x-field name="name" label="Имя и фамилия" :value="$person?->name"/>
<x-field name="email" type="email" label="Электронная почта" :value="$person?->email"/>
<x-field name="phone" type="tel" label="Телефон · +7 (701) 123-45-67" :value="phoneText($person?->phone??'')"/>
