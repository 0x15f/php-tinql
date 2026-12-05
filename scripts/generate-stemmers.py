#!/usr/bin/env python3
"""Reproduce the bundled BSD Snowball PHP stemmers from pinned upstream inputs."""
import argparse, hashlib, json, re, shutil, subprocess, tarfile, tempfile, urllib.request
from pathlib import Path

INPUTS = {
 'compiler': ('https://snowballstem.org/dist/snowball-3.2.1.tar.gz', '5b5b72c845d3af4a2b7ed3c7f14dcb7a9dbe597bbfec60d819205994cad1299e'),
 'algorithms': ('https://codeload.github.com/snowballstem/snowball/tar.gz/refs/tags/v2.0.0', 'f047a33f3bcaf12f3ab06ce3f1237a911e21a510035dca9016f9140f4041b006'),
 'runtime': ('https://snowballstem.org/dist/libstemmer_php-3.2.1.tar.gz', '35d43636aa88badc0eb51991ebc5d6130fa88b2ce3c74a7192afd8f7f171d768'),
 'french': ('https://raw.githubusercontent.com/snowballstem/snowball/697c2944b54301a5984b1b86c1b48dc10dfdcbb7/algorithms/french.sbl', 'c88a10c42052203b35d79473b399fa23d70506695819ab85f4972193bba0a461'),
 'russian': ('https://raw.githubusercontent.com/snowballstem/snowball/5c72f83b84443b9fca04feaa9bc69382694dd4c9/algorithms/russian/stem_Unicode.sbl', 'f41d4d0ca300fc5d45f8bfacbc4443d47fa498aed07106e617c99191c9b51204'),
}
LANGUAGES = 'arabic danish dutch english finnish french german greek hungarian italian norwegian portuguese romanian russian spanish swedish tamil turkish'.split()
ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--cache', type=Path, default=Path(tempfile.gettempdir())/'php-tinql-upstream')
parser.add_argument('--check', action='store_true', help='Compare fresh output with the committed files')
args = parser.parse_args()
args.cache.mkdir(parents=True, exist_ok=True)

def digest(path): return hashlib.sha256(path.read_bytes()).hexdigest()
def obtain(name):
 url, expected = INPUTS[name]
 path = args.cache/name
 if not path.exists():
  with urllib.request.urlopen(url) as response: path.write_bytes(response.read())
 if digest(path) != expected: raise SystemExit(f'Checksum mismatch for {name}; remove {path} and investigate')
 return path

def adapt(source):
 source = source.replace('<?php\n', '<?php\n\nnamespace TinQL\\Vendor\\Snowball;\n', 1)
 return re.sub(r'\bconst (?:array|string|int) ', 'const ', source)

with tempfile.TemporaryDirectory(prefix='php-tinql-snowball-') as temporary:
 work = Path(temporary)
 for name in ['compiler','algorithms','runtime']:
  with tarfile.open(obtain(name)) as archive:
   # These archives are checksum-pinned. Still refuse paths escaping the build directory.
   for member in archive.getmembers():
    target=(work/member.name).resolve()
    if not target.is_relative_to(work.resolve()) or member.issym() or member.islnk(): raise SystemExit('Unsafe archive entry')
   archive.extractall(work, filter='data')
 compiler = work/'snowball-3.2.1'
 algorithms = work/'snowball-2.0.0/algorithms'
 runtime = work/'libstemmer_php-3.2.1'
 for name in ['french','russian']: shutil.copyfile(obtain(name),algorithms/(name+'.sbl'))
 subprocess.run(['cc','-O2','-o',str(compiler/'snowball'),*[str(p) for p in sorted((compiler/'compiler').glob('*.c'))]], check=True)
 generated = work/'generated'; generated.mkdir()
 expected_files = {}
 for language in LANGUAGES:
  output=generated/(language+'-stemmer.php')
  subprocess.run([str(compiler/'snowball'),str(algorithms/(language+'.sbl')),'-php','-o',str(output)], check=True, capture_output=True)
  text=adapt(output.read_text()); name=re.search(r'class (\w+)',text).group(1)+'.php'
  expected_files[name]=text
 expected_files['SnowballStemmer.php']=adapt((runtime/'php/base-stemmer.php').read_text())
 expected_files['COPYING']=(runtime/'COPYING').read_text()
 manifest={'algorithmRelease':'2.0.0','compilerRelease':'3.2.1','frenchRevision':'697c2944b54301a5984b1b86c1b48dc10dfdcbb7','russianRevision':'5c72f83b84443b9fca04feaa9bc69382694dd4c9','inputs':{name:{'url':url,'sha256':sha} for name,(url,sha) in INPUTS.items()},'modifications':['namespace isolation','remove PHP 8.3 typed class constants for PHP 8.2 support'],'sha256':{name[:-4]:hashlib.sha256(text.encode()).hexdigest() for name,text in sorted(expected_files.items()) if name.endswith('.php')}}
 expected_files['manifest.json']=json.dumps(manifest,indent=2)+'\n'
 destination=ROOT/'resources/snowball'; destination.mkdir(parents=True,exist_ok=True)
 differences=[]
 for name,text in expected_files.items():
  path=destination/name
  if args.check:
   if not path.exists() or path.read_text()!=text: differences.append(name)
  else: path.write_text(text)
 if differences: raise SystemExit('Generated Snowball files differ: '+', '.join(differences))
 print(f'{len(LANGUAGES)} Snowball languages '+('verified' if args.check else 'generated')+' from pinned official sources.')
