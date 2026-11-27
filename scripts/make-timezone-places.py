"""Builds resources/js/timezone-places.json: each time zone -> [latitude, longitude] of its main city.
Source: the IANA time zone database (zone.tab, zone1970.tab and tzdata.zi links)."""
import json, re

def coord(s):
    m = re.match(r'([+-])(\d{2})(\d{2})(\d{2})?([+-])(\d{3})(\d{2})(\d{2})?$', s)
    lat = int(m[2]) + int(m[3]) / 60 + int(m[4] or 0) / 3600
    lon = int(m[6]) + int(m[7]) / 60 + int(m[8] or 0) / 3600
    return [round(lat if m[1] == '+' else -lat, 1), round(lon if m[5] == '+' else -lon, 1)]

places = {}
for f in ['/usr/share/zoneinfo/zone.tab', '/usr/share/zoneinfo/zone1970.tab']:
    for line in open(f):
        if line.startswith('#') or not line.strip():
            continue
        parts = line.rstrip('\n').split('\t')
        places[parts[2]] = coord(parts[1])
# Old names browsers sometimes report (Asia/Calcutta, US/Eastern...)
for line in open('/usr/share/zoneinfo/tzdata.zi'):
    if line.startswith('L '):
        _, target, alias = line.split()
        if target in places and alias not in places:
            places[alias] = places[target]
json.dump(places, open('resources/js/timezone-places.json', 'w'), separators=(',', ':'), sort_keys=True)
print(len(places), 'zones')
