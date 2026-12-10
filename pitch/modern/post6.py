import sys, json, zipfile, re
from xml.sax.saxutils import escape
src, out, mf = sys.argv[1:4]
M = json.load(open(mf)); ANIM, TRANS, HIDDEN = M['ANIM'], M['TRANS'], set(map(str, M.get('HIDDEN', [])))
P14 = 'xmlns:p14="http://schemas.microsoft.com/office/powerpoint/2010/main"'
def trans(k):
    if k == 'none': return ''
    if k == 'fadeBlack': return f'<p:transition spd="slow" p14:dur="1400" {P14}><p:fade thruBlk="1"/></p:transition>'
    if k in ('curl', 'curlSingle'):
        prst = 'pageCurlDouble' if k == 'curl' else 'pageCurlSingle'
        return ('<mc:AlternateContent xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"><mc:Choice xmlns:p15="http://schemas.microsoft.com/office/powerpoint/2012/main" Requires="p15">'
            f'<p:transition spd="slow" p14:dur="1600" {P14}><p15:prstTrans prst="{prst}"/></p:transition></mc:Choice><mc:Fallback><p:transition spd="slow"><p:fade/></p:transition></mc:Fallback></mc:AlternateContent>')
    if k == 'morphQuick':
        return ('<mc:AlternateContent xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"><mc:Choice xmlns:p159="http://schemas.microsoft.com/office/powerpoint/2015/09/main" Requires="p159">'
            f'<p:transition spd="fast" p14:dur="450" {P14}><p159:morph option="byObject"/></p:transition></mc:Choice><mc:Fallback><p:transition spd="fast"><p:fade/></p:transition></mc:Fallback></mc:AlternateContent>')
    if k == 'morph': return ('<mc:AlternateContent xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"><mc:Choice xmlns:p159="http://schemas.microsoft.com/office/powerpoint/2015/09/main" Requires="p159">'
        f'<p:transition spd="slow" p14:dur="1300" {P14}><p159:morph option="byObject"/></p:transition></mc:Choice><mc:Fallback><p:transition spd="slow"><p:fade/></p:transition></mc:Fallback></mc:AlternateContent>')
    return f'<p:transition spd="med" p14:dur="700" {P14}><p:fade/></p:transition>'
def timing(seq, ids):
    cid = [2]
    def nid():
        cid[0] += 1; return cid[0]
    tgt = lambda sp: f'<p:tgtEl><p:spTgt spid="{sp}"/></p:tgtEl>'
    def setvis(sp):
        return f'<p:set><p:cBhvr><p:cTn id="{nid()}" dur="1" fill="hold"><p:stCondLst><p:cond delay="0"/></p:stCondLst></p:cTn>{tgt(sp)}<p:attrNameLst><p:attrName>style.visibility</p:attrName></p:attrNameLst></p:cBhvr><p:to><p:strVal val="visible"/></p:to></p:set>'
    def anim(sp, attr, vals, dur, decel=False):
        tav = ''.join(f'<p:tav tm="{tm}"><p:val><p:strVal val="{v}"/></p:val></p:tav>' for tm, v in vals)
        return f'<p:anim calcmode="lin" valueType="num"><p:cBhvr><p:cTn id="{nid()}" dur="{dur}"{" decel=\"100000\"" if decel else ""} fill="hold"/>{tgt(sp)}<p:attrNameLst><p:attrName>{attr}</p:attrName></p:attrNameLst></p:cBhvr><p:tavLst>{tav}</p:tavLst></p:anim>'
    WIPE = {'up': (4, 'wipe(up)'), 'down': (1, 'wipe(down)'), 'right': (8, 'wipe(right)'), 'left': (2, 'wipe(left)')}
    def effect(e, sp, nt):
        fx, dur = e['fx'], e.get('dur', 700)
        head = lambda pid, cls, sub: f'<p:par><p:cTn id="{nid()}" presetID="{pid}" presetClass="{cls}" presetSubtype="{sub}" fill="hold" nodeType="{nt}"><p:stCondLst><p:cond delay="{e.get("delay", 0)}"/></p:stCondLst><p:childTnLst>'
        tail = '</p:childTnLst></p:cTn></p:par>'
        if fx == 'appear':
            return head(1, 'entr', 0) + setvis(sp) + tail
        if fx == 'float':
            h = head(42, 'entr', 0)
            return (h + setvis(sp) + f'<p:animEffect transition="in" filter="fade"><p:cBhvr><p:cTn id="{nid()}" dur="{dur}"/>{tgt(sp)}</p:cBhvr></p:animEffect>'
                    + anim(sp, 'ppt_x', [(0, '#ppt_x'), (100000, '#ppt_x')], dur, True) + anim(sp, 'ppt_y', [(0, '#ppt_y+.05'), (100000, '#ppt_y')], dur, True) + tail)
        if fx == 'wipe':
            sub, flt = WIPE[e['dir']]
            return head(22, 'entr', sub) + setvis(sp) + f'<p:animEffect transition="in" filter="{flt}"><p:cBhvr><p:cTn id="{nid()}" dur="{dur}"/>{tgt(sp)}</p:cBhvr></p:animEffect>' + tail
        if fx == 'pop':
            return (head(53, 'entr', 16) + setvis(sp)
                    + anim(sp, 'ppt_w', [(0, '0'), (70000, '#ppt_w*1.12'), (100000, '#ppt_w')], dur) + anim(sp, 'ppt_h', [(0, '0'), (70000, '#ppt_h*1.12'), (100000, '#ppt_h')], dur)
                    + f'<p:animEffect transition="in" filter="fade"><p:cBhvr><p:cTn id="{nid()}" dur="{dur // 2}"/>{tgt(sp)}</p:cBhvr></p:animEffect>' + tail)
        if fx == 'path':
            return (head(0, 'path', 0) + f'<p:animMotion origin="layout" path="{e["path"]}" pathEditMode="relative" rAng="0" ptsTypes=""><p:cBhvr><p:cTn id="{nid()}" dur="{dur}" decel="40000" fill="hold"/>{tgt(sp)}'
                    '<p:attrNameLst><p:attrName>ppt_x</p:attrName><p:attrName>ppt_y</p:attrName></p:attrNameLst></p:cBhvr><p:rCtr x="0" y="0"/></p:animMotion>' + tail)
        if fx == 'wobble':
            rep = e['n'] if e['n'] == 'indefinite' else str(int(e['n']) * 1000)
            return head(6, 'emph', 0) + f'<p:animScale><p:cBhvr><p:cTn id="{nid()}" dur="{dur}" autoRev="1" repeatCount="{rep}" fill="hold"/>{tgt(sp)}</p:cBhvr><p:by x="108000" y="93000"/></p:animScale>' + tail
        if fx == 'pulse':
            return head(6, 'emph', 0) + f'<p:animScale><p:cBhvr><p:cTn id="{nid()}" dur="{dur}" autoRev="1" repeatCount="indefinite" fill="hold"/>{tgt(sp)}</p:cBhvr><p:by x="118000" y="118000"/></p:animScale>' + tail
        if fx == 'disappear':
            return head(1, 'exit', 0) + f'<p:set><p:cBhvr><p:cTn id="{nid()}" dur="1" fill="hold"><p:stCondLst><p:cond delay="0"/></p:stCondLst></p:cTn>{tgt(sp)}<p:attrNameLst><p:attrName>style.visibility</p:attrName></p:attrNameLst></p:cBhvr><p:to><p:strVal val="hidden"/></p:to></p:set>' + tail
        if fx == 'spin':
            return head(8, 'emph', 0) + f'<p:animRot by="21600000"><p:cBhvr><p:cTn id="{nid()}" dur="{dur}" fill="hold"/>{tgt(sp)}<p:attrNameLst><p:attrName>r</p:attrName></p:attrNameLst></p:cBhvr></p:animRot>' + tail
        raise ValueError(fx)
    def length(e):
        d = e.get('dur', 700)
        if e['fx'] == 'wobble': d = 0 if e['n'] == 'indefinite' else d * 2 * int(e['n'])
        if e['fx'] in ('pulse', 'disappear'): d = 1
        if e['fx'] == 'appear': d = 1
        return e.get('delay', 0) + d
    groups = []  # [auto, [steps]]  step = [start, [(e, nt)]]
    for e, sp in zip(seq, ids):
        t = e['t']
        if t == 'click' or not groups:
            groups.append([t != 'click', []])
        steps = groups[-1][1]
        if t == 'with' and steps:
            steps[-1][1].append((e, 'withEffect'))
        else:
            start = max([st + max(length(x) for x, _ in its) for st, its in steps], default=0)
            steps.append([start, [(e, {'click': 'clickEffect', 'after': 'afterEffect', 'with': 'withEffect'}[t])]])
    xml = ''
    for auto, steps in groups:
        cond = '<p:cond delay="indefinite"/>' + ('<p:cond evt="onBegin" delay="0"><p:tn val="2"/></p:cond>' if auto else '')
        inner = ''
        for start, its in steps:
            inner += f'<p:par><p:cTn id="{nid()}" fill="hold"><p:stCondLst><p:cond delay="{start}"/></p:stCondLst><p:childTnLst>' + ''.join(effect(x, ids[seq.index(x)], nt) for x, nt in its) + '</p:childTnLst></p:cTn></p:par>'
        xml += f'<p:par><p:cTn id="{nid()}" fill="hold"><p:stCondLst>{cond}</p:stCondLst><p:childTnLst>{inner}</p:childTnLst></p:cTn></p:par>'
    return ('<p:timing><p:tnLst><p:par><p:cTn id="1" dur="indefinite" restart="never" nodeType="tmRoot"><p:childTnLst>'
            '<p:seq concurrent="1" nextAc="seek"><p:cTn id="2" dur="indefinite" nodeType="mainSeq"><p:childTnLst>' + xml +
            '</p:childTnLst></p:cTn><p:prevCondLst><p:cond evt="onPrev" delay="0"><p:tgtEl><p:sldTgt/></p:tgtEl></p:cond></p:prevCondLst>'
            '<p:nextCondLst><p:cond evt="onNext" delay="0"><p:tgtEl><p:sldTgt/></p:tgtEl></p:cond></p:nextCondLst></p:seq></p:childTnLst></p:cTn></p:par></p:tnLst></p:timing>')
zin = zipfile.ZipFile(src); zout = zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED)
for it in zin.infolist():
    d = zin.read(it.filename)
    m = re.fullmatch(r'ppt/slides/slide(\d+)\.xml', it.filename)
    if m:
        k = m.group(1); s = d.decode('utf8'); add = trans(TRANS.get(k, 'fade'))
        if k in ANIM:
            ids = []
            for e in ANIM[k]:
                mm = re.search(r'<p:cNvPr id="(\d+)" name="' + re.escape(escape(e['name'])) + '"', s)
                assert mm, (k, e['name']); ids.append(mm.group(1))
            add += timing(ANIM[k], ids)
        assert '<p:timing' not in s
        s = s.replace('</p:clrMapOvr>', '</p:clrMapOvr>' + add, 1)
        if k in HIDDEN: s = s.replace('<p:sld ', '<p:sld show="0" ', 1)
        d = s.encode('utf8')
    zout.writestr(it, d)
zout.close()
