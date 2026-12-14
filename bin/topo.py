#!/usr/bin/env python3
"""
The background of the services page: a mesa seen from above, as contour lines
on a surveyor's map. The footer draws the mesa side on; this draws it from the
sky, the way the Observatoire's background is a star chart.

Generated rather than drawn by hand, and from a fixed seed, so that the same
command writes the same file: python3 bin/topo.py > assets/topo.svg

A height field (a plateau with steep sides, a smaller butte beside it, rolling
ground around both) is cut at regular heights by marching squares; the
segments are joined into lines, every fifth one drawn heavier, as index
contours are on a real map. The standard library only: nothing to install.
"""

import math
import random

SIZE = 1000          # viewBox, in units
GRID = 170           # samples per side
LEVELS = 34          # contour heights between the lowest and highest ground
SEED = 1919          # any number; this one draws a mesa that reads well

random.seed(SEED)

# Value noise: a lattice of random heights, smoothly interpolated, summed over
# a few octaves.
LATTICE = 64
values = [[random.random() for _ in range(LATTICE)] for _ in range(LATTICE)]


def smooth(t):
    return t * t * (3 - 2 * t)


def noise(x, y):
    xi, yi = int(math.floor(x)), int(math.floor(y))
    xf, yf = x - xi, y - yi
    a = values[yi % LATTICE][xi % LATTICE]
    b = values[yi % LATTICE][(xi + 1) % LATTICE]
    c = values[(yi + 1) % LATTICE][xi % LATTICE]
    d = values[(yi + 1) % LATTICE][(xi + 1) % LATTICE]
    u, v = smooth(xf), smooth(yf)
    return a + (b - a) * u + (c - a) * v + (a - b - c + d) * u * v


def fbm(x, y, octaves=4):
    total, amp, freq, norm = 0.0, 1.0, 1.0, 0.0
    for _ in range(octaves):
        total += amp * noise(x * freq, y * freq)
        norm += amp
        amp *= 0.5
        freq *= 2.0
    return total / norm


def butte(x, y, cx, cy, radius, height, ragged):
    """A flat top with steep sides: a sigmoid of the distance to a ragged edge."""
    dx, dy = x - cx, y - cy
    angle = math.atan2(dy, dx)
    # The edge wanders with the angle, so the cliff line has bays and spurs.
    edge = radius * (1 + ragged * (fbm(math.cos(angle) * 2.2 + cx * 3, math.sin(angle) * 2.2 + cy * 3, 3) - 0.5))
    d = math.hypot(dx, dy)
    return height / (1 + math.exp((d - edge) * 22))


def height(x, y):
    ground = 0.30 * fbm(x * 3.2 + 7, y * 3.2 + 3)
    top = 0.06 * fbm(x * 6 + 20, y * 6 + 20)
    return (ground
            + butte(x, y, 0.58, 0.42, 0.25, 0.85, 0.75) * (1 + top)
            + butte(x, y, 0.20, 0.78, 0.09, 0.55, 0.9))


field = [[height(i / (GRID - 1), j / (GRID - 1)) for i in range(GRID)] for j in range(GRID)]
low = min(min(r) for r in field)
high = max(max(r) for r in field)

# Marching squares: for each cell, where the level crosses its edges.
def crossings(level):
    segs = []
    for j in range(GRID - 1):
        for i in range(GRID - 1):
            corners = [(i, j), (i + 1, j), (i + 1, j + 1), (i, j + 1)]
            h = [field[cy][cx] for cx, cy in corners]
            pts = []
            for k in range(4):
                h0, h1 = h[k], h[(k + 1) % 4]
                if (h0 < level) != (h1 < level):
                    t = (level - h0) / (h1 - h0)
                    (x0, y0), (x1, y1) = corners[k], corners[(k + 1) % 4]
                    pts.append((x0 + (x1 - x0) * t, y0 + (y1 - y0) * t))
            if len(pts) == 2:
                segs.append((pts[0], pts[1]))
            elif len(pts) == 4:
                segs.append((pts[0], pts[1]))
                segs.append((pts[2], pts[3]))
    return segs


def key(p):
    return (round(p[0], 5), round(p[1], 5))


def chain(segs):
    """Join segments sharing an end into lines."""
    ends = {}
    for s in segs:
        for p in s:
            ends.setdefault(key(p), []).append(s)
    used, lines = set(), []
    for s in segs:
        if id(s) in used:
            continue
        used.add(id(s))
        line = [s[0], s[1]]
        for forward in (True, False):
            while True:
                tip = line[-1] if forward else line[0]
                nxt = None
                for t in ends.get(key(tip), []):
                    if id(t) not in used:
                        nxt = t
                        break
                if nxt is None:
                    break
                used.add(id(nxt))
                other = nxt[1] if key(nxt[0]) == key(tip) else nxt[0]
                if forward:
                    line.append(other)
                else:
                    line.insert(0, other)
        lines.append(line)
    return lines


scale = SIZE / (GRID - 1)
paths = {True: [], False: []}
for n in range(1, LEVELS):
    level = low + (high - low) * n / LEVELS
    for line in chain(crossings(level)):
        if len(line) < 4:
            continue
        pts = line[::2] + ([line[-1]] if len(line) % 2 == 0 else [])
        d = 'M' + ' '.join(f'{x * scale:.1f} {y * scale:.1f}' for x, y in pts)
        paths[n % 5 == 0].append(d)

print('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" fill="none" stroke="#000" stroke-linecap="round" stroke-linejoin="round">' % (SIZE, SIZE))
print('<path stroke-width="1" d="%s"/>' % ' '.join(paths[False]))
print('<path stroke-width="2.2" d="%s"/>' % ' '.join(paths[True]))
# A survey mark on the plateau, and two spot heights, as a surveyor leaves them.
print('<g stroke-width="1.6"><path d="M568 404h24M580 392v24"/><circle cx="580" cy="404" r="5"/></g>')
print('<g fill="#000" stroke="none"><circle cx="200" cy="780" r="3.5"/><circle cx="830" cy="170" r="3.5"/></g>')
print('</svg>')
