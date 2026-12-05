@props(['url'])
<tr>
<td class="header" style="padding: 28px 0 18px; text-align: center;">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none; color: #4a2e1b;">
<img src="{{ asset('images/kelana/logo-kelana.png') }}" class="logo" alt="{{ config('app.name') }}" style="height: 68px; max-height: 68px; width: auto; margin: 0 auto 8px; display: block;">
<span style="display: block; font-size: 18px; font-weight: 700; letter-spacing: 0.4px; color: #4a2e1b;">{!! $slot !!}</span>
</a>
</td>
</tr>
