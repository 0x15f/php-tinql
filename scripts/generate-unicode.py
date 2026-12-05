#!/usr/bin/env python3
"""Generate compact Unicode 16.0 sets from the official UCD (no engine source)."""
import argparse, hashlib, json, re, zipfile
from collections import defaultdict
from pathlib import Path

VERSION='16.0.0'

def norm(value): return re.sub(r'[\s_-]', '', value).lower()
def merge(ranges):
 out=[]
 for lo,hi in sorted(ranges):
  if out and lo<=out[-1][1]+1: out[-1][1]=max(out[-1][1],hi)
  else: out.append([lo,hi])
 return out

def subtract(a,b):
 out=[];j=0
 for lo,hi in a:
  while j<len(b) and b[j][1]<lo:j+=1
  k=j
  while k<len(b) and b[k][0]<=hi:
   if b[k][0]>lo:out.append([lo,b[k][0]-1])
   lo=max(lo,b[k][1]+1)
   if lo>hi:break
   k+=1
  if lo<=hi:out.append([lo,hi])
 return out

parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument('ucd',type=Path,help='Official UCD.zip for Unicode 16.0.0')
parser.add_argument('--output',type=Path,default=Path(__file__).resolve().parents[1]/'resources/unicode')
args=parser.parse_args()
if hashlib.sha256(args.ucd.read_bytes()).hexdigest()!='c86dd81f2b14a43b0cc064aa5f89aa7241386801e35c59c7984e579832634eb2':raise SystemExit('Expected the official Unicode 16.0.0 UCD.zip checksum')
archive=zipfile.ZipFile(args.ucd)
args.output.mkdir(parents=True,exist_ok=True)
def lines(name):
 for line in archive.read(name).decode('utf-8-sig').splitlines():
  line=line.split('#',1)[0].strip()
  if line:yield [x.strip() for x in line.split(';')]
def interval(text):
 a=text.split('..');return [int(a[0],16),int(a[-1],16)]

property_aliases={};value_aliases=defaultdict(dict)
for fields in lines('PropertyAliases.txt'):
 for value in fields:property_aliases[norm(value)]=fields[0]
for fields in lines('PropertyValueAliases.txt'):
 for value in fields[1:]:
  if value:value_aliases[fields[0]][norm(value)]=fields[1]

sets=defaultdict(list);pending=None;lowercase={};decomposition={}
for f in lines('UnicodeData.txt'):
 cp=int(f[0],16)
 if f[13]:lowercase[str(cp)]=chr(int(f[13],16))
 if f[5] and not f[5].startswith('<'):decomposition[cp]=[int(x,16) for x in f[5].split()]
 if f[1].endswith(', First>'):pending=(cp,f[2]);continue
 if f[1].endswith(', Last>'):lo,gc=pending;sets['gc:'+gc].append([lo,cp]);pending=None
 else:sets['gc:'+f[2]].append([cp,cp])
for key in list(sets):sets[key]=merge(sets[key])
universe=[[0,0xD7FF],[0xE000,0x10FFFF]]
for key in list(sets):sets[key]=subtract(sets[key],[[0xD800,0xDFFF]])
sets['gc:Cn']=subtract(universe,merge([r for key,rs in sets.items() if key!='gc:Cn' for r in rs]))
for major in 'LMNPSZC':sets['gc:'+major]=merge([r for key,rs in sets.items() if len(key)==5 and key[3]==major for r in rs])
sets['gc:LC']=merge(sets['gc:Lu']+sets['gc:Ll']+sets['gc:Lt'])
for f in lines('Scripts.txt'):sets['sc:'+value_aliases['sc'][norm(f[1])]].append(interval(f[0]))
sc_keys=[k for k in sets if k.startswith('sc:')]
for k in sc_keys:sets[k]=merge(sets[k])
sets['sc:Zzzz']=subtract(universe,merge([r for k in sc_keys for r in sets[k]]))
explicit=defaultdict(list)
for f in lines('ScriptExtensions.txt'):
 for script in f[1].split():explicit[script].append(interval(f[0]))
covered=merge([r for rs in explicit.values() for r in rs])
for k in [k for k in sets if k.startswith('sc:')]:
 script=k[3:];sets['scx:'+script]=merge(subtract(sets[k],covered)+explicit[script])
ages=defaultdict(list)
for f in lines('DerivedAge.txt'):ages[f[1]].append(interval(f[0]))
acc=[]
for age in sorted(ages,key=lambda v:tuple(map(int,v.split('.')))):
 acc=merge(acc+ages[age]);sets['age:'+age]=subtract(acc,[[0xD800,0xDFFF]])

binary='ASCII_Hex_Digit Alphabetic Bidi_Control Case_Ignorable Cased Changes_When_Casefolded Changes_When_Casemapped Changes_When_Lowercased Changes_When_Titlecased Changes_When_Uppercased Dash Default_Ignorable_Code_Point Deprecated Diacritic Emoji Emoji_Presentation Emoji_Modifier Emoji_Modifier_Base Emoji_Component Extended_Pictographic Extender Grapheme_Base Grapheme_Extend Hex_Digit IDS_Binary_Operator IDS_Trinary_Operator ID_Continue ID_Start Join_Control Logical_Order_Exception Lowercase Math Noncharacter_Code_Point Pattern_Syntax Pattern_White_Space Prepended_Concatenation_Mark Quotation_Mark Radical Regional_Indicator Sentence_Terminal Soft_Dotted Terminal_Punctuation Unified_Ideograph Uppercase Variation_Selector White_Space XID_Continue XID_Start'.split()
allowed={property_aliases[norm(x)] for x in binary}
for filename in ['PropList.txt','DerivedCoreProperties.txt','DerivedNormalizationProps.txt','emoji/emoji-data.txt']:
 for f in lines(filename):
  prop=property_aliases.get(norm(f[1]))
  if prop in allowed:sets['binary:'+prop].append(interval(f[0]))
for prop,filename in [('WB','auxiliary/WordBreakProperty.txt'),('SB','auxiliary/SentenceBreakProperty.txt'),('GCB','auxiliary/GraphemeBreakProperty.txt')]:
 used=[]
 for f in lines(filename):
  value=value_aliases[prop][norm(f[1])];r=interval(f[0]);sets[prop+':'+value].append(r);used.append(r)
 sets[prop+':XX']=subtract(universe,merge(used))
for k in list(sets):sets[k]=subtract(merge(sets[k]),[[0xD800,0xDFFF]])
sets['special:Any']=universe;sets['special:ASCII']=[[0,127]];sets['special:Assigned']=subtract(universe,sets['gc:Cn'])

parents={}
def find(cp):
 parents.setdefault(cp,cp)
 if parents[cp]!=cp:parents[cp]=find(parents[cp])
 return parents[cp]
for f in lines('CaseFolding.txt'):
 if f[1] in ['C','S']:
  a=int(f[0],16);b=int(f[2],16);parents[find(a)]=find(b)
groups=defaultdict(list)
for cp in parents:groups[find(cp)].append(cp)
folds=[sorted(g) for g in groups.values() if len(g)>1]

def php(value):
 if isinstance(value,dict):return '['+','.join(php(k)+'=>'+php(v) for k,v in value.items())+']'
 if isinstance(value,list):return '['+','.join(php(v) for v in value)+']'
 if isinstance(value,str):return "'"+value.replace('\\','\\\\').replace("'","\\'")+"'"
 if isinstance(value,int):return str(value)
 raise TypeError(type(value))
def write(name,value):
 (args.output/name).write_text(json.dumps(value,ensure_ascii=False,separators=(',',':'))+'\n')
 if name!='manifest.json':
  header="<?php\n\n// Generated from official Unicode 16.0.0 UCD data; see LICENSE and manifest.json.\n// Rebuild with scripts/generate-unicode.py. Do not edit.\nreturn "
  (args.output/Path(name).with_suffix('.php')).write_text(header+php(value)+';\n')
for f in lines('SpecialCasing.txt'):
 if len(f)>4 and not f[4]:lowercase[str(int(f[0],16))]=''.join(chr(int(c,16)) for c in f[1].split())
def decompose(cp):
 return [n for part in decomposition.get(cp,[cp]) for n in (decompose(part) if part!=cp and part in decomposition else [part])]
write('normalization.json',{'lowercase':lowercase,'decomposition':{str(cp):''.join(chr(n) for n in decompose(cp)) for cp in decomposition}})
incb=defaultdict(list)
for f in lines('DerivedCoreProperties.txt'):
 if f[1]=='InCB':incb[f[2]].append(interval(f[0]))
gcb=[[a,b,k[4:]] for k,rs in sets.items() if k.startswith('GCB:') and k!='GCB:XX' for a,b in rs]
write('analysis.json',{'wordBreak':{k[3:]:v for k,v in sets.items() if k.startswith('WB:')},'wordBreakAliases':value_aliases['WB'],'extendedPictographic':sets['binary:ExtPict'],'regionalIndicator':sets['binary:RI'],'lettersNumbers':merge(sets['gc:L']+sets['gc:N']),'symbolsMarks':merge(sets['gc:S']+sets['gc:M']),'marks':sets['gc:M'],'graphemeBreak':sorted(gcb),'indicConjunctBreak':{k:merge(v) for k,v in incb.items()}})
write('properties.json',{'version':VERSION,'properties':property_aliases,'values':value_aliases,'sets':sets,'binary':sorted(allowed)})
write('case-folding.json',sorted(folds))
def segmentation_tests(filename):
 tests=[]
 for line in archive.read(filename).decode('utf-8-sig').splitlines():
  raw=line.split('#',1)[0].strip()
  if not raw:continue
  segments=[];current=''
  for part in raw.split():
   if part=='÷':
    if current:segments.append(current);current=''
   elif part!='×':current+=chr(int(part,16))
  if current:segments.append(current)
  tests.append({'text':''.join(segments),'segments':segments})
 return tests
fixture=args.output.parent.parent/'tests/fixtures'
fixture.mkdir(parents=True,exist_ok=True)
for name,filename in [('graphemes','auxiliary/GraphemeBreakTest.txt'),('word-breaks','auxiliary/WordBreakTest.txt')]:
 (fixture/(name+'.json')).write_text(json.dumps({'unicode':VERSION,'source':filename,'cases':segmentation_tests(filename)},ensure_ascii=False,separators=(',',':'))+'\n')
write('manifest.json',{'version':VERSION,'ucdSha256':hashlib.sha256(args.ucd.read_bytes()).hexdigest(),'files':{name:hashlib.sha256((args.output/name).read_bytes()).hexdigest() for name in [stem+suffix for stem in ['properties','case-folding','analysis','normalization'] for suffix in ['.json','.php']]}})
print(f'Generated {len(sets)} sets, {len(folds)} simple-fold groups from Unicode {VERSION}.')
