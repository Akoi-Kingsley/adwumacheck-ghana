@component('mail::layout')
{{-- Branded AdwumaCheck Ghana Header --}}
@slot('header')
@component('mail::header', ['url' => config('app.url')])
<table role="presentation" align="center" cellspacing="0" cellpadding="0" style="margin:0 auto;">
    <tr>
        <td style="vertical-align:middle; padding-right:10px;">
            <x-logo :size="46" />
        </td>
        <td style="vertical-align:middle; text-align:left;">
            <span style="font-size:20px; font-weight:800; color:#166534; letter-spacing:-0.02em; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
                AdwumaCheck Ghana
            </span>
        </td>
    </tr>
</table>
@endcomponent
@endslot

{{-- Body --}}
{{ $slot }}

{{-- Subcopy --}}
@isset($subcopy)
@slot('subcopy')
@component('mail::subcopy')
{{ $subcopy }}
@endcomponent
@endslot
@endisset

{{-- Footer --}}
@slot('footer')
@component('mail::footer')
© {{ date('Y') }} AdwumaCheck Ghana. ID Checked artisans across Cape Coast, Accra &amp; Central Region.
@endcomponent
@endslot
@endcomponent
