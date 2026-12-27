#!/usr/bin/env python3
# python3 import/querverweise.py -> data/querverweise.sqlite
# Braucht quellen/cross_references.txt (openbible.info, CC BY) und die TAHOT-Dateien (quellen/TAHOT*)
import re,sqlite3,glob,os,collections as C
os.chdir(os.path.dirname(os.path.abspath(__file__))+'/..')
OSIS="Gen Exod Lev Num Deut Josh Judg Ruth 1Sam 2Sam 1Kgs 2Kgs 1Chr 2Chr Ezra Neh Esth Job Ps Prov Eccl Song Isa Jer Lam Ezek Dan Hos Joel Amos Obad Jonah Mic Nah Hab Zeph Hag Zech Mal Matt Mark Luke John Acts Rom 1Cor 2Cor Gal Eph Phil Col 1Thess 2Thess 1Tim 2Tim Titus Phlm Heb Jas 1Pet 2Pet 1John 2John 3John Jude Rev".split()
TA="Gen Exo Lev Num Deu Jos Jdg Rut 1Sa 2Sa 1Ki 2Ki 1Ch 2Ch Ezr Neh Est Job Psa Pro Ecc Sng Isa Jer Lam Ezk Dan Hos Jol Amo Oba Jon Mic Nam Hab Zep Hag Zec Mal".split()
# Englische -> hebräische Zählung (in Klammern steht die hebräische)
heb={}
for f in glob.glob('quellen/TAHOT*'):
    for l in open(f,encoding='utf-8-sig'):
        m=re.match(r'(\w{3})\.(\d+)\.(\d+)\((\d+)\.(\d+)\)#',l)
        if m and m[1] in TA: heb[TA.index(m[1]),int(m[2]),int(m[3])]=(int(m[4]),int(m[5]))
assert len(heb)>1000,'TAHOT-Zählung fehlt'
def ref(s):
    b,c,v=s.split('.'); i=OSIS.index(b); c,v=heb.get((i,int(c),int(v)),(int(c),int(v)))
    return i,c,v
rows=C.defaultdict(list)
for l in list(open('quellen/cross_references.txt',encoding='utf-8'))[1:]:
    a,z,n=l.split('\t')[:3]
    if int(n)<1: continue
    z=z.split('-'); i,c,v=ref(a); t=ref(z[0]); e=ref(z[-1])
    rows[i*10**6+c*1000+v].append((int(n),t,e[1]*1000+e[2]))
if os.path.exists('data/querverweise.sqlite'): os.remove('data/querverweise.sqlite')
d=sqlite3.connect('data/querverweise.sqlite')
d.execute('CREATE TABLE refs(src INT, rank INT, book INT, chapter INT, verse INT, last INT, PRIMARY KEY(src, rank)) WITHOUT ROWID')
for s,r in rows.items():
    d.executemany('INSERT INTO refs VALUES(?,?,?,?,?,?)',[(s,k,*t,e) for k,(n,t,e) in enumerate(sorted(r,key=lambda x:-x[0])[:15])])
d.commit(); print(len(rows),'Verse',d.execute('select count(*) from refs').fetchone()[0],'Verweise')
