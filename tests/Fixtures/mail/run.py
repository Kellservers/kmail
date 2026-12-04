#!/usr/bin/env python3
"""Run disposable certificate-verified GreenMail checks; no production credentials."""
import os
import hashlib
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.request

ROOT = Path(__file__).resolve().parents[3]
VERSION = '2.1.16'
SHA256 = '457ce02000c5094bb429ff0e6c3fe8ab9e67e4e44ca99821117609d94037a7c0'

def run():
    if not shutil.which('java') or not shutil.which('openssl'):
        raise SystemExit('Java 17+ and OpenSSL are required for the disposable mail fixture.')
    with tempfile.TemporaryDirectory(prefix='kmail-mail-') as directory:
        base = Path(directory)
        jar = Path('/private/tmp/kmail-greenmail-' + VERSION + '.jar')
        if not jar.is_file():
            jar = base / 'greenmail.jar'
            urllib.request.urlretrieve(f'https://repo.maven.apache.org/maven2/com/icegreen/greenmail-standalone/{VERSION}/greenmail-standalone-{VERSION}.jar', jar)
        if hashlib.sha256(jar.read_bytes()).hexdigest() != SHA256:
            raise SystemExit('GreenMail artifact checksum mismatch. Refusing to run the fixture.')
        subprocess.run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', str(base/'key.pem'), '-out', str(base/'cert.pem'), '-days', '1', '-subj', '/CN=localhost', '-addext', 'subjectAltName=DNS:localhost,IP:127.0.0.1', '-addext', 'basicConstraints=critical,CA:TRUE'], check=True, capture_output=True)
        subprocess.run(['openssl', 'pkcs12', '-export', '-inkey', str(base/'key.pem'), '-in', str(base/'cert.pem'), '-out', str(base/'mail.p12'), '-passout', 'pass:fixture-only'], check=True, capture_output=True)
        ports = {}
        for protocol in ['imap', 'imaps', 'smtp', 'smtps']:
            with socket.socket() as sock:
                sock.bind(('127.0.0.1', 0))
                ports[protocol] = sock.getsockname()[1]
        arguments = ['java']
        for protocol, port in ports.items():
            arguments.extend([f'-Dgreenmail.{protocol}.hostname=127.0.0.1', f'-Dgreenmail.{protocol}.port={port}'])
        arguments.extend(['-Dgreenmail.users=fixture:fixture-password@localhost', '-Dgreenmail.users.login=email', f'-Dgreenmail.tls.keystore.file={base/"mail.p12"}', '-Dgreenmail.tls.keystore.password=fixture-only', '-jar', str(jar)])
        log = (base/'greenmail.log').open('w')
        server = subprocess.Popen(arguments, stdout=log, stderr=subprocess.STDOUT)
        try:
            ready = False
            for attempt in range(100):
                if server.poll() is not None:
                    break
                try:
                    with socket.create_connection(('127.0.0.1', ports['imaps']), timeout=.2):
                        ready = True
                        break
                except OSError:
                    time.sleep(.1)
            if not ready:
                log.flush()
                raise SystemExit((base/'greenmail.log').read_text())
            environment = os.environ.copy()
            environment.update({'KMAIL_MAIL_INTEGRATION':'1', 'KMAIL_FIXTURE_CA':str(base/'cert.pem'), **{'KMAIL_FIXTURE_'+name.upper():str(port) for name,port in ports.items()}})
            result = subprocess.run(['vendor/bin/phpunit', 'tests/Integration'], cwd=ROOT, env=environment)
            if result.returncode:
                log.flush()
                print((base/'greenmail.log').read_text()[-6000:])
            return result.returncode
        finally:
            server.terminate()
            try:
                server.wait(timeout=10)
            except subprocess.TimeoutExpired:
                server.kill()
                server.wait()
            log.close()

if __name__ == '__main__':
    raise SystemExit(run())
