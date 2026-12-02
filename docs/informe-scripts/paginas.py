"""Actualiza los números cacheados de los campos PAGEREF (índice general, de tablas y de figuras) según el PDF.
Uso: python3 paginas.py <document.xml> <pdf>"""
import re, subprocess, sys
RUTA, PDF = sys.argv[1], sys.argv[2]
x = open(RUTA, encoding='utf8').read()
n = int(re.search(r'Pages:\s+(\d+)', subprocess.run(['pdfinfo', PDF], capture_output=True, text=True).stdout).group(1))
norm = lambda s: re.sub(r'\s+', ' ', s).strip()
paginas = {p: [norm(l) for l in subprocess.run(['pdftotext', '-layout', '-f', str(p), '-l', str(p), PDF, '-'], capture_output=True, text=True).stdout.splitlines() if l.strip()] for p in range(1, n + 1)}
# primera página del cuerpo: la que empieza el Capítulo I
inicio = next(p for p in range(1, n + 1) if any(l.startswith('CAPÍTULO I.') for l in paginas[p]) and not any('....' in l for l in paginas[p]))

def objetivo(nombre):
    i = x.find(f'w:name="{nombre}"')
    t = norm(re.sub(r'<[^>]+>', ' ', x[i:i + 4000]).replace('w:name="' + nombre + '"/>', ''))
    m = re.match(r'(Tabla|Figura) (\d+)', t)
    if m and nombre.startswith('_Lista'):
        return 'cap', f'{m.group(1)} {m.group(2)}'
    j = x.rfind('<w:p', 0, i); k = x.find('</w:p>', i)
    return 'tit', norm(''.join(re.findall(r'<w:t(?: [^>]*)?>([^<]*)</w:t>', x[j:k])))

def buscar(tipo, txt, desde):
    for p in range(desde, n + 1):
        for l in paginas[p]:
            if (tipo == 'cap' and l == txt) or (tipo == 'tit' and l.startswith(txt[:40])):
                return p
    return None

cambios, faltan = 0, []
ultimo = {'_Toc': inicio, '_ListaTabla': inicio, '_ListaFigura': inicio}
def reemplazo(m):
    global cambios
    nombre = m.group(1)
    grupo = '_Toc' if nombre.startswith('_Toc') else ('_ListaTabla' if 'Tabla' in nombre else '_ListaFigura')
    tipo, txt = objetivo(nombre)
    p = buscar(tipo, txt, ultimo[grupo])
    if p is None:
        faltan.append((nombre, txt)); return m.group(0)
    ultimo[grupo] = p
    if m.group(3) != str(p): cambios += 1
    return 'PAGEREF ' + nombre + ' \\h </w:instrText>' + m.group(2) + str(p) + m.group(4)

x = re.sub(r'PAGEREF (\S+) \\h </w:instrText>(.*?<w:t>)(\d+)(</w:t>)', lambda m: reemplazo(m), x, flags=re.S)
open(RUTA, 'w', encoding='utf8').write(x)
print('cuerpo desde la pág.', inicio, '| números cambiados:', cambios, '| no encontrados:', faltan[:10])
