@props(['url'])
<tr>
<td class="header" style="padding:24px 0 16px 0; text-align:center;">
<a href="{{ $url }}" style="display:inline-block; text-decoration:none;">
{{ $slot }}
</a>
</td>
</tr>
