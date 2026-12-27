#!/usr/bin/env python3
# python3 import/at_rest.py -> at2..at4.sqlite, uebersetzungen2.sqlite (Josua–Maleachi, hebräische Zählung)
import re,json,sqlite3,html,glob,os,collections as C,xml.etree.ElementTree as ET
os.chdir(os.path.dirname(os.path.abspath(__file__))+'/..')
NAMES="Josua|Richter|Rut|1. Samuel|2. Samuel|1. Könige|2. Könige|1. Chronik|2. Chronik|Esra|Nehemia|Ester|Hiob|Psalmen|Sprüche|Prediger|Hoheslied|Jesaja|Jeremia|Klagelieder|Hesekiel|Daniel|Hosea|Joel|Amos|Obadja|Jona|Micha|Nahum|Habakuk|Zefanja|Haggai|Sacharja|Maleachi".split('|')
CODES="jos ri rut 1sam 2sam 1koen 2koen 1chr 2chr esr neh est hi ps spr pred hl jes jer klgl hes dan hos joel am ob jona mi nah hab zef hag sach mal".split()
OSIS="Josh Judg Ruth 1Sam 2Sam 1Kgs 2Kgs 1Chr 2Chr Ezra Neh Esth Job Ps Prov Eccl Song Isa Jer Lam Ezek Dan Hos Joel Amos Obad Jonah Mic Nah Hab Zeph Hag Zech Mal".split()
JS="Joshua|Judges|Ruth|I Samuel|II Samuel|I Kings|II Kings|I Chronicles|II Chronicles|Ezra|Nehemiah|Esther|Job|Psalms|Proverbs|Ecclesiastes|Song of Solomon|Isaiah|Jeremiah|Lamentations|Ezekiel|Daniel|Hosea|Joel|Amos|Obadiah|Jonah|Micah|Nahum|Habakkuk|Zephaniah|Haggai|Zechariah|Malachi".split('|')
FILES=[glob.glob(f'quellen/TOTHT_{p}*')[0] for p in ('Jos-Est','Job-Sng','Isa-Mal')]
# TOTHT zählt: hebräische Stelle#Wort (englische Stelle#Wort)=Textart
ref=re.compile(r'^([1-3A-Z][A-Za-z]{2})\.(\d+)\.(\d+)#\d+(?: *\((\d+)\.(\d+)[^)]*\))?[^=\t]*=([^\t]+)')
lexd,lexe={},{}
for l in open('quellen/tbesh.txt',encoding='utf-8-sig'):
    c=l.rstrip('\r\n').split('\t')
    if len(c)>=8 and re.match(r'H\d',c[0]): lexd.setdefault(c[1].split(' ')[0],c); lexe.setdefault(c[0],c)
books=[];rows=[];e2h=C.defaultdict(C.Counter);a2h=C.defaultdict(C.Counter);skipped=C.Counter();bad=C.Counter()
for f in FILES:
    for l in open(f,encoding='utf-8-sig'):
        m=ref.match(l)
        if not m:
            if re.match(r'[1-3A-Z][A-Za-z]{2}\.\d+\.\d+\S*#\d',l): skipped['ref']+=1
            continue
        if m[6].startswith('LXX') or not l.split('\t')[1].strip(): continue
        b,hc,hv,ec,ev,ed=m.groups();c=l.rstrip('\r\n').split('\t')
        if b not in books: books.append(b)
        i=books.index(b);hc,hv=int(hc),int(hv);alt=ec is not None;ec,ev=int(ec or hc),int(ev or hv)
        (a2h if alt else e2h)[i,ec,ev][hc,hv]+=1
        parts=c[4].split('/');main=None
        for k,p in enumerate(parts):
            s=re.search(r'\{(H\d{4}[A-Za-z]?)',p)
            if s: main=k;break
        mo=c[5][1:].split('/')
        if main is None: skipped['wort '+l[:20]]+=1;continue
        code=mo.pop(min(main,len(mo)-1));v=code[:1]
        if v=='V' and code[2:3] not in set('pqiwuhjvrsac') or v not in 'VNAPSTCcDR': bad[code]+=1
        code=('ARC:' if c[5][0]=='A' else 'H')+'+'.join([code]+mo)
        st=s[1];L=lexd.get(st) or lexe.get(st) or lexe.get(st.rstrip('ABCDEFGHIJKLMNOPQRSTUVWXYZ'))
        if not L: skipped['lex '+st]+=1;continue
        rows.append((i,hc,hv,re.sub(r'[/\\]','',c[1]),c[2].replace('/',''),st,code,c[3],ed,L))
assert len(books)==34,books
heb=C.defaultdict(int);eng=C.defaultdict(int)
for r in rows: heb[r[0],r[1]]=max(heb[r[0],r[1]],r[2])
e2h.update(a2h)
for (i,c,v) in e2h: eng[i,c]=max(eng[i,c],v)
odd=C.defaultdict(list)
def renumber(tr,i,src):  # src: {(ch,v):text} -> hebräische Zählung
    top=C.defaultdict(int);out={}
    for c,v in src: top[c]=max(top[c],v)
    for (c,v),t in sorted(src.items()):
        k=(c,v)
        if top[c]!=heb.get((i,c)):
            if top[c]==eng.get((i,c)):
                if (i,c,v) in e2h: k=e2h[i,c,v].most_common(1)[0][0]
            elif v==top[c]: odd[tr].append(f'{CODES[i]} {c} ({top[c]}/{heb.get((i,c))})')
        out[k]=(out[k]+' ' if k in out else '')+t
    return out
tr={'lut1912':C.defaultdict(dict)}
for el in ET.parse('quellen/deu-luther1912.osis.xml').iter():
    if el.tag.endswith('verse') and el.get('osisID'):
        b,c,v=el.get('osisID').split('.');t=' '.join(''.join(el.itertext()).split())
        if b in OSIS and t: tr['lut1912'][OSIS.index(b)][int(c),int(v)]=t
for code,fn in (('elb1905','GerElb1905'),('menge','GerMenge'),('textbibel','GerTextbibel')):
    by={b['name']:b for b in json.load(open(f'quellen/{fn}.json',encoding='utf-8'))['books']};tr[code]={}
    for i,n in enumerate(JS):
        tr[code][i]={}
        for c in by[n]['chapters']:
            for v in c['verses']:
                t=re.sub(r'^\(H\d+:\d+\)','',' '.join(v['text'].split())).strip()
                if t: tr[code][i][int(c['chapter']),int(v['verse'])]=t
def new(path):
    if os.path.exists(path): os.remove(path)
    return sqlite3.connect(path)
old=sqlite3.connect('data/at.sqlite')
schema=[s for s, in old.execute("select sql from sqlite_master where sql is not null")]
u=new('data/uebersetzungen2.sqlite');u.execute('CREATE TABLE verse_texts(tr TEXT, book_id INT, chapter INT, verse INT, text TEXT, PRIMARY KEY(tr, book_id, chapter, verse))')
for name,lo,hi in (('at2',0,12),('at3',12,17),('at4',17,34)):
    d=new(f'data/{name}.sqlite')
    for s in schema: d.execute(s)
    for i in range(lo,hi):
        d.execute("insert into books values(?,?,?,'AT',?,?)",(106+i,CODES[i],NAMES[i],106+i-140,max(c for b,c in heb if b==i)))
    ids={};pos=C.Counter()
    for i,c,v,sf,tl,st,code,en,ed,L in rows:
        if not lo<=i<hi: continue
        k=(i,c,v)
        if k not in ids: ids[k]=d.execute('insert into verses(book_id,chapter,verse) values(?,?,?)',(106+i,c,v)).lastrowid
        pos[k]+=1;d.execute('insert into words values(?,?,?,?,?,?,?,?,?)',(ids[k],pos[k],sf,tl,L[3],st,code,en,ed))
        df=html.unescape(re.sub(r'<[^>]+>','',re.sub(r'<br\s*/?>','\n',L[7]))).strip()
        d.execute('insert or ignore into lexicon values(?,?,?,?,?,null,null,null)',(st,L[3],L[4],L[6],df))
    for code,data in tr.items():
        miss=0
        for i in range(lo,hi):
            out=renumber(code,i,data[i])
            miss+=sum(1 for k in ids if k[0]==i and k[1:] not in out)
            for (c,v),t in out.items():
                if code=='lut1912': d.execute('insert into verse_texts values(1,?,?,?,?)',(106+i,c,v,t))
                else: u.execute('insert into verse_texts values(?,?,?,?,?)',(code,106+i,c,v,t))
        print(name,code,'ohne Text:',miss,'von',len(ids))
    d.commit();d.execute('vacuum');d.close();print(name,'Wörter',sum(pos.values()))
u.commit()
print('übersprungen',skipped.most_common(6),'codes',bad.most_common(6))
for k,v in odd.items(): print(k,len(v),v[:10])
