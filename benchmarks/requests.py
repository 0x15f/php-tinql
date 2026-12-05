#!/usr/bin/env python3
"""Measure genuinely fresh PHP request state using the built-in web server.

The first request also records interpreter/server startup. OPcache shared memory
survives subsequent requests, while PHP statics and userland allocations do not.
This approximates request lifecycle, not FPM throughput or production networking.
"""
import argparse
import json
import socket
import statistics
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--mode', choices=['request', 'process'], default='request')
parser.add_argument('--opcache', choices=['0', '1'], required=True)
parser.add_argument('--requests', type=int, default=25)
parser.add_argument('--php', default='php')
parser.add_argument('--ini', action='append', default=[])
args = parser.parse_args()
router = Path(__file__).resolve().with_name('request.php')
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
command = [args.php, '-d', 'opcache.enable='+args.opcache, '-d', 'opcache.enable_cli='+args.opcache, '-d', 'opcache.file_update_protection=0']
for setting in args.ini:
    command += ['-d', setting]
if args.mode == 'process':
    samples = []
    for iteration in range(args.requests + 1):
        start = time.perf_counter_ns()
        sample = json.loads(subprocess.check_output(command + [str(router)]))
        sample['process_wall_us'] = (time.perf_counter_ns() - start) / 1000
        samples.append(sample)
    if len({sample['checksum'] for sample in samples}) != 1:
        raise RuntimeError('Unstable process checksum')
    print(json.dumps({'command': command + [str(router)], 'mode': 'fresh_process', 'summary': {key: {'median': statistics.median(sample[key] for sample in samples), 'min': min(sample[key] for sample in samples), 'max': max(sample[key] for sample in samples)} for key in ['work_us', 'process_wall_us', 'memory_delta_bytes', 'peak_memory_bytes']}, 'samples': samples}, indent=2))
    raise SystemExit(0)
command += ['-S', '127.0.0.1:'+str(port), str(router)]
with tempfile.TemporaryFile() as logs:
    start = time.perf_counter_ns()
    server = subprocess.Popen(command, stdout=logs, stderr=logs)
    samples = []
    try:
        for iteration in range(args.requests + 1):
            request_start = time.perf_counter_ns()
            for attempt in range(100):
                try:
                    with urllib.request.urlopen('http://127.0.0.1:'+str(port), timeout=10) as response:
                        result = json.load(response)
                    break
                except urllib.error.URLError:
                    if server.poll() is not None:
                        logs.seek(0)
                        raise RuntimeError(logs.read().decode())
                    time.sleep(0.01)
            else:
                raise RuntimeError('Server did not become ready')
            result['request_wall_us'] = (time.perf_counter_ns() - request_start) / 1000
            samples.append(result)
            if iteration == 0:
                samples[0]['startup_to_first_response_us'] = (time.perf_counter_ns() - start) / 1000
    finally:
        server.terminate()
        server.wait(timeout=10)
checksums = {sample['checksum'] for sample in samples}
if len(checksums) != 1:
    raise RuntimeError('Unstable request checksum')
warm = samples[1:]
print(json.dumps({'command': command, 'cold': samples[0], 'warm': {key: {'median': statistics.median(sample[key] for sample in warm), 'min': min(sample[key] for sample in warm), 'max': max(sample[key] for sample in warm)} for key in ['work_us', 'request_wall_us', 'memory_delta_bytes', 'peak_memory_bytes']}, 'checksum': samples[-1]['checksum'], 'warm_opcache': samples[-1]['opcache'], 'samples': samples}, indent=2))
