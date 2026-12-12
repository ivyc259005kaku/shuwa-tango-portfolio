#!/usr/bin/env python3
"""
手話イラストの仕上げツール
  Geminiで生成した元画像（raw）を切り取り・正方形にそろえ、矢印を描き足す。

使い方:
  python3 tools/add_arrows.py database/seeders/data/signs.json
    → raw/NN.png を読み、images/NN.png に書き出す（signs.json の "processed" 設定に従う）
  python3 tools/add_arrows.py database/seeders/data/signs.json --only 01
    → 01 だけ処理する

座標はすべて「切り取り後・正方形にした画像」に対する割合（0.0〜1.0）で指定する。
必要なもの: Python 3 と Pillow（sudo apt install python3-pil など）
"""
import json, math, sys, argparse
from pathlib import Path
from PIL import Image, ImageDraw

SIZE = 800                    # 出力画像の一辺(px)
PINK = (232, 70, 124, 255)    # 矢印の色 #E8467C
WHITE = (255, 255, 255, 255)  # 矢印のふち
SS = 3                        # なめらかに描くための拡大倍率

def load_square(raw_path, crop):
    im = Image.open(raw_path).convert("RGB")
    w, h = im.size
    if crop:  # [左, 上, 右, 下] を元画像に対する割合で
        im = im.crop((int(crop[0]*w), int(crop[1]*h), int(crop[2]*w), int(crop[3]*h)))
    w, h = im.size
    side = max(w, h)
    canvas = Image.new("RGB", (side, side), (255, 255, 255))
    canvas.paste(im, ((side - w) // 2, (side - h) // 2))
    return canvas.resize((SIZE, SIZE), Image.LANCZOS)

def _head(d, tip, ang, size, col, pad=0):
    # tip: 矢じりの先端、ang: 進行方向(ラジアン)
    s = size + pad
    back = (tip[0] - math.cos(ang) * s * 1.5, tip[1] - math.sin(ang) * s * 1.5)
    nx, ny = -math.sin(ang), math.cos(ang)
    d.polygon([(tip[0] + math.cos(ang) * pad, tip[1] + math.sin(ang) * pad),
               (back[0] + nx * s, back[1] + ny * s),
               (back[0] - nx * s, back[1] - ny * s)], fill=col)

def _polyline(d, pts, width, col):
    d.line(pts, fill=col, width=int(width), joint="curve")
    for p in (pts[0], pts[-1]):
        d.ellipse([p[0]-width/2, p[1]-width/2, p[0]+width/2, p[1]+width/2], fill=col)

def draw_arrow(d, pts, both=False, scale=1.0):
    """pts: 線の通り道（2点以上、ピクセル座標）。最後の点が矢じりの先端。"""
    lw, head = 12 * SS * scale, 20 * SS * scale
    for col, w, pad in ((WHITE, lw + 10 * SS * scale, 4 * SS * scale), (PINK, lw, 0)):
        a_end = math.atan2(pts[-1][1] - pts[-2][1], pts[-1][0] - pts[-2][0])
        end = (pts[-1][0] - math.cos(a_end) * head * 1.2, pts[-1][1] - math.sin(a_end) * head * 1.2)
        body = pts[:-1] + [end]
        if both:
            a_st = math.atan2(pts[0][1] - pts[1][1], pts[0][0] - pts[1][0])
            st = (pts[0][0] - math.cos(a_st) * head * 1.2, pts[0][1] - math.sin(a_st) * head * 1.2)
            body = [st] + body[1:]
        _polyline(d, body, w, col)
        _head(d, pts[-1], a_end, head, col, pad)
        if both:
            _head(d, pts[0], a_st, head, col, pad)

def arrow_points(a, W):
    t = a.get("type", "straight")
    P = lambda xy: (xy[0] * W, xy[1] * W)
    if t in ("straight", "both"):
        return [P(a["from"]), P(a["to"])]
    if t == "arc":  # center, radius, start/end 角度(度。0=右、90=下)。時計回りに start→end
        cx, cy = P(a["center"]); r = a["radius"] * W
        s, e = a["start"], a["end"]
        if e <= s: e += 360
        n = max(8, int((e - s) / 6))
        return [(cx + r * math.cos(math.radians(s + (e - s) * i / n)),
                 cy + r * math.sin(math.radians(s + (e - s) * i / n))) for i in range(n + 1)]
    if t == "path":  # 自由な折れ線
        return [P(p) for p in a["points"]]
    raise ValueError(f"未対応の矢印タイプ: {t}")

def process(entry, base):
    raw = base / "raw" / f"{entry['id']}.png"
    out = base / "images" / f"{entry['id']}.png"
    im = load_square(raw, entry.get("crop"))
    W = SIZE * SS
    ov = Image.new("RGBA", (W, W), (0, 0, 0, 0))
    d = ImageDraw.Draw(ov)
    for a in entry.get("arrows", []):
        pts = arrow_points(a, W)
        count = a.get("count", 1)            # 2回以上くり返す → 同じ向きの矢印を平行に並べる
        gap = a.get("gap", 0.05) * W
        ang = math.atan2(pts[-1][1] - pts[0][1], pts[-1][0] - pts[0][0])
        nx, ny = -math.sin(ang), math.cos(ang)
        for i in range(count):
            off = (i - (count - 1) / 2) * gap
            shifted = [(x + nx * off, y + ny * off) for x, y in pts]
            draw_arrow(d, shifted, both=(a.get("type") == "both"), scale=a.get("scale", 1.0))
    ov = ov.resize((SIZE, SIZE), Image.LANCZOS)
    out.parent.mkdir(parents=True, exist_ok=True)
    Image.alpha_composite(im.convert("RGBA"), ov).convert("RGB").save(out)
    print(f"✓ {entry['id']} {entry['words'][0]} → {out}")

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("json")
    ap.add_argument("--only")
    args = ap.parse_args()
    path = Path(args.json)
    data = json.loads(path.read_text(encoding="utf-8"))
    for e in data:
        if args.only and e["id"] != args.only:
            continue
        if not e.get("checked"):
            print(f"- {e['id']} {e['words'][0]}: 作者の確認前なのでスキップ")
            continue
        process(e, path.parent)

if __name__ == "__main__":
    main()
