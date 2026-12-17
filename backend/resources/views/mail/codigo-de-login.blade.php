<x-mail::message>
# Seu código de acesso

Use este código para entrar no {{ config('app.name') }}:

<x-mail::panel>
<div style="font-size: 32px; font-weight: 700; letter-spacing: 8px; text-align: center;">{{ $codigo }}</div>
</x-mail::panel>

Ele vale por {{ $validade }} minutos e só pode ser usado uma vez.

Se não foi você que pediu, pode ignorar este e-mail: ninguém entra na sua conta sem o código.

{{ config('app.name') }}
</x-mail::message>
