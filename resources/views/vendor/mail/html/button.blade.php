@props(['url', 'color' => 'primary'])
<table class="action" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:24px auto; text-align:center;">
<tr>
<td align="center">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" target="_blank" rel="noopener" style="display:inline-block; background-color:#166534; border:1px solid #166534; border-radius:10px; color:#FFFFFF; font-size:15px; font-weight:700; padding:12px 24px; text-decoration:none;">{{ $slot }}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
