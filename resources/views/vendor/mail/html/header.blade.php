@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" class="header-link">
<img src="{{ rtrim(config('app.url'), '/') }}/images/brand/bookworm-mark.png" class="logo" width="44" height="44" alt="">
<span class="wordmark">Bookworm</span>
</a>
</td>
</tr>
