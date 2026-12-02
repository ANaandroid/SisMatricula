"""Reemplaza las capturas de pantalla del informe (Figuras 19 a 36) por las de la interfaz v1.4.
Uso: python3 figuras_v14.py <carpeta del docx descomprimido> <carpeta con 19.png ... 36.png>
Conserva el ancho de cada figura en el documento y ajusta el alto a la proporción de la nueva imagen."""
import re
import shutil
import sys
from pathlib import Path

from PIL import Image

DOCX, NUEVAS = Path(sys.argv[1]), Path(sys.argv[2])
doc = DOCX / 'word' / 'document.xml'
rels = (DOCX / 'word' / '_rels' / 'document.xml.rels').read_text(encoding='utf8')
x = doc.read_text(encoding='utf8')

rid_de = {}
for rel in re.findall(r'<Relationship [^>]*/>', rels):
    rid = re.search(r'Id="([^"]+)"', rel).group(1)
    destino = re.search(r'Target="([^"]+)"', rel).group(1)
    rid_de[destino] = rid

for n in range(19, 37):
    nueva = NUEVAS / f'{n}.png'
    destino = f'media/image{n}.png'
    rid = rid_de[destino]
    usos = [m for m in re.finditer(r'<w:drawing>.*?</w:drawing>', x, re.S) if f'r:embed="{rid}"' in m.group(0)]
    assert len(usos) == 1, f'Figura {n}: {len(usos)} dibujos con {rid}'
    m = usos[0]
    dibujo = m.group(0)
    cx = int(re.search(r'<wp:extent cx="(\d+)"', dibujo).group(1))
    w, h = Image.open(nueva).size
    cy = round(cx * h / w)
    dibujo = re.sub(r'(<wp:extent cx="\d+" cy=")\d+(")', rf'\g<1>{cy}\2', dibujo)
    dibujo = re.sub(r'(<a:ext cx="\d+" cy=")\d+(")', rf'\g<1>{cy}\2', dibujo)
    x = x[:m.start()] + dibujo + x[m.end():]
    shutil.copyfile(nueva, DOCX / 'word' / destino)
    print(f'Figura {n}: {w}x{h} -> {cx}x{cy} EMU')

doc.write_text(x, encoding='utf8')
