{{--
    Weather seen through a window: the northern lights over the sky and rain
    falling outside, with drops running down the glass. Expects $weather
    (a list of 'aurora' and/or 'rain'). Fills its (positioned) parent.
--}}
@if (in_array('aurora', $weather, true))
    <span class="decor-weather__aurora"></span>
    <span class="decor-weather__aurora decor-weather__aurora--violet"></span>
@endif
@if (in_array('rain', $weather, true))
    <span class="decor-weather__rain"></span>
    <span class="decor-weather__rain decor-weather__rain--far"></span>
    <span class="decor-weather__glass">
        @foreach (range(0, 7) as $i)
            <i style="left: {{ 6 + ($i * 41) % 88 }}%; --dur: {{ 5 + ($i * 7) % 6 }}s; --delay: -{{ ($i * 1.7) % 9 }}s;"></i>
        @endforeach
    </span>
@endif
