#!/usr/bin/env python3
"""Create independent dialect tests, checked by the public Rust regex API."""
import argparse,json,random,subprocess
from pathlib import Path
parser=argparse.ArgumentParser(description=__doc__);parser.add_argument('oracle',type=Path);args=parser.parse_args()
r=random.Random(1515)
patterns=[
 '', '.', '(?s).', '(?R).', '(?mR)^a$', '^a$', '\\Aa\\z', 'a|ab', '(?:a|ab)+',
 'a**','a++a','a?+a','a*+a','a???','a{2}{2}', 'a{1,3}?', 'a{1,}', 'a{0}',
 '(?i)a','(?i)k','(?i)σ','(?i)ß','(?i:Ab)(?-i:c)', '(?i)[a--A]', '(?i)[^a]',
 '(?U)a+?', '(?x)a b', '(?x)[a b]', '(?x)a#comment', '(?x)a\\ b',
 '(?-u:[0-9])', '(?-u:\\w+)', '(?-u:\\b)a(?-u:\\b)', '(?-u:\\W)', '(?-u:.)',
 '(?P<name>a)', '(?<name>a)', '(?<é.a[]>a)', '(?<a>a)(?<a>b)', '(?=a)', '(?!a)', '(?<=a)b',
 '(?>a)', '(?R)', '(?ii)a', '(?i-i)a', '(?J)a', '(?i-)a', '(?q)a', '(*ACCEPT)',
 '\\1','\\0','\\k<name>','\\g{1}','\\K','\\G','\\Z','\\Qabc\\E','\\v','\\cA',
 '\\x41','\\x{000041}','\\u0041','\\u{41}','\\U00000041','\\U{41}', '\\x{110000}','\\uD800',
 '\\pL','\\PL','\\p{Letter}','\\p{sc:Greek}','\\p{Sc=Grek}','\\p{scx=Grek}',
 '\\p{IsGreek}','\\p{Alphabetic}','\\p{Join_Control}','\\p{White_Space}','\\p{Assigned}',
 '\\p{Any}','\\p{ASCII}','\\p{Age=3.2}','\\p{Age=16.0}','\\p{Age=17.0}',
 '\\p{gc!=Letter}','\\P{gc!=Letter}', '\\p{wb:ALetter}', '\\p{gcb=Extend}', '\\p{sb:STerm}',
 '\\p{Alphabetic=Yes}','\\p{UnknownBogus}','\\p{Script=UnknownBogus}',
 '\\d+','\\D+','\\w+','\\W+','\\s+','\\S+','[\\D\\S]','[\\d-a]','[a-\\d]',
 '\\b','\\B','\\<a\\>','\\b{start}a\\b{end}','\\b{start-half}a','a\\b{end-half}',
 '[a-z]','[a-z-]','[--a]','[]a]','[^]]','[]','[^]','[a[b]]','[a&&b]', '[a&&]', '[&&a]', '[~~a]',
 '[a-g~~b-h]','[a-z--[aeiou]]','[\\pL&&\\p{Greek}]','[^a-z&&b]', '[a-cd&&b-d~~x--y]',
 '[[:alpha:]]','[[:^alpha:]]','[[:digit:][:upper:]]','[[:bogus:]]', '[\\s\\S]',
 'a{','a}','a{,2}','a{2,1}','*a','a(', 'a)', '[', '\\',
]
for name in ['ASCII_Hex_Digit','Case_Ignorable','Cased','Changes_When_Casefolded','Default_Ignorable_Code_Point','Emoji','Emoji_Presentation','Emoji_Modifier','Emoji_Modifier_Base','Emoji_Component','Extended_Pictographic','Grapheme_Base','Grapheme_Extend','ID_Continue','ID_Start','Lowercase','Noncharacter_Code_Point','Pattern_Syntax','Regional_Indicator','Uppercase','XID_Continue','XID_Start']:
 patterns.append('\\p{'+name+'}')
texts=['','a','A','aa','ab','aaa','b','1','42','é','α','σ','ς','Σ','K','ß','ẞ','日','🍺','\n','\r','\r\n','a\n','a\r\n',' ','a b','\u0301','\u200c']
cases=[{'pattern':p,'text':t} for p in patterns for t in texts]
leaves=['a','b','k','é','σ','[a-z]','[a-f--bc]','[a-d~~c-f]','\\w','\\d','\\pL','\\p{Greek}', '[]a]']
for i in range(800):
 a=r.choice(leaves);b=r.choice(leaves)
 p=r.choice([f'(?:{a}|{b})+',f'(?i:{a}){b}',f'{a}{{0,3}}{b}*',f'{a}+?{b}',f'[{a}[{b}]]'])
 cases.append({'pattern':p,'text':r.choice(texts)})
input=''.join(json.dumps(c,ensure_ascii=False)+'\n' for c in cases)
result=subprocess.run([str(args.oracle.resolve())],input=input,text=True,capture_output=True,check=True)
rows=result.stdout.splitlines()
if len(rows)!=len(cases):raise SystemExit('Oracle output length differs')
for case,line in zip(cases,rows):
 response=json.loads(line);case['valid']=response['valid']
 if response['valid']:case['matches']=response['matches']
output=Path(__file__).resolve().parents[1]/'tests/fixtures/regex.json'
output.write_text(json.dumps({'oracle':'regex 1.12.2 with the TIN full-term wrapper','unicode':'16.0.0','seed':1515,'cases':cases},ensure_ascii=False,separators=(',',':'))+'\n')
print(f'Generated {len(cases)} independently authored Rust-regex comparisons.')
