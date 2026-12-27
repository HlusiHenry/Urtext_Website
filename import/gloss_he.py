#!/usr/bin/env python3
# Nach jedem AT-Import ausführen: trägt data/gloss_de_he.tsv (KI) in at*.sqlite ein
import sqlite3,os
os.chdir(os.path.dirname(os.path.abspath(__file__))+'/../data')
g=[l.rstrip('\n').split('\t') for l in open('gloss_de_he.tsv',encoding='utf-8')]
for d in ('at','at2','at3','at4'):
    db=sqlite3.connect(d+'.sqlite')
    db.executemany("update lexicon set gloss_de=?, de_status='ki' where strong=?",[(t,s) for s,t in g]);db.commit()
    print(d,db.execute('select count(*) from lexicon where gloss_de is not null').fetchone()[0])
