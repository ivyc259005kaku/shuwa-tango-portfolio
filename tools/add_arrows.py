#!/usr/bin/env python3
"""
手話イラストの仕上げツール
  Geminiで生成した元画像（raw）を切り取り・正方形にそろえ、矢印を描き足す。

使い方:
  python3 tools/add_arrows.py database/seeders/data/signs.json
    → raw/NN.png を読み、images/NN.png に書き出す（"checked": true のものだけ）
  python3 tools/add_arrows.py database/seeders/data/signs.json --only 01
    → 01 だけ処理する
  python3 tools/add_arrows.py database/seeders/data/signs.json --grid 出力先フォルダ
    → 矢印の位置を決めるための下見用画像（切り取り後の画像に 0.1 ごとの目盛りを付けたもの）を書き出す

signs.json の設定（1語ぶん）:
  "id"       : "01"                       … 出力ファイル名（images/01.png）
  "crop"     : [左, 上, 右, 下]            … 元画像に対する割合。切り取ったあと白い余白で正方形にする
  "frames"   : ["05", "05b"]              … 2コマにするとき。raw の画像を左から順に並べる（1600×800 など）
                                            省略すると 1コマ（raw/<id>.png）
  "crops"    : [[...], [...]]             … コマごとに切り取り範囲を変えるとき（省略時は "crop" を共通で使う）
  "whiteout" : {"01": [[左, 上, 右, 下]]}  … 元画像のうち、白で塗りつぶす範囲（人物以外に写り込んだ文字などを消す）
  "arrows"   : [...]                      … 矢印（下記）。"frame": 0 で 1コマ目（①）に描く（省略時 0）
  "manual"   : true                       … 作者が手作業で仕上げた画像（images/<id>.png をそのまま使う）。
                                            このツールでは書き出さない（上書きしない）。"frames" には元にした raw の名前を記録しておく

矢印の座標はすべて「切り取って正方形にしたあとのコマ」に対する割合（0.0〜1.0、左上が (0, 0)）。
  {"type": "straight", "from": [x, y], "to": [x, y]}           … 1回動く
  {"type": "both", ...}                                          … 往復（両端に矢じり）
  {"type": "arc", "center": [x, y], "radius": r, "start": 度, "end": 度}  … 円弧（0度=右、90度=下、時計回り）
  {"type": "path", "points": [[x, y], ...]}                     … 折れ線（"smooth": true でなめらかな曲線にする）
  "count": 2 … 2回以上くり返す動き。同じ向きの矢印を平行に並べる（"gap" で間隔）
  "stack": 2 … 2回以上くり返す動き。同じ線の上に矢印を縦一列に続けて並べる（"stack_gap" で矢印の間のすき間。省略時 0.02）
  "width": 16 … 線の太さ(px)。省略時は標準（12px）
  "head_width": 4 … 矢じりの幅を「線の太さの◯倍」で指定（"width" と組み合わせる）
  "head_length": 0.5 … 矢じりの長さを「矢印1つの長さの◯倍」で指定
  （"width"・"head_width"・"head_length" を省略すると、これまでと同じ標準の形）

必要なもの: Python 3 と Pillow（sudo apt install python3-pil など）
"""
import argparse
import json
import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

SIZE = 800                    # 1コマの一辺(px)
PINK = (232, 70, 124, 255)    # 矢印の色 #E8467C
WHITE = (255, 255, 255, 255)  # 矢印のふち
LABEL = (58, 72, 89, 255)     # コマ番号 ①② の色 #3A4859（濃い灰色）
LABEL_R = 48                  # コマ番号の丸の半径(px)。直径 96px（スマホのクイズ画面で約21pxに見える）
LABEL_MARGIN = 16             # コマの左上から丸までの余白(px)
DIVIDER = (225, 225, 225)     # コマの区切り線の色
SS = 3                        # なめらかに描くための拡大倍率


# ---------------------------------------------------------------- 画像の読み込み

def load_square(raw_path, crop, whiteout=None):
    """元画像を読み、白で塗る → 切り取る → 白い余白で正方形にする → SIZE に縮小"""
    im = Image.open(raw_path).convert("RGB")
    w, h = im.size
    if whiteout:
        d = ImageDraw.Draw(im)
        for r in whiteout:
            d.rectangle((r[0] * w, r[1] * h, r[2] * w, r[3] * h), fill=(255, 255, 255))
    if crop:  # [左, 上, 右, 下] を元画像に対する割合で
        im = im.crop((int(crop[0] * w), int(crop[1] * h), int(crop[2] * w), int(crop[3] * h)))
    w, h = im.size
    side = max(w, h)
    canvas = Image.new("RGB", (side, side), (255, 255, 255))
    canvas.paste(im, ((side - w) // 2, (side - h) // 2))
    return canvas.resize((SIZE, SIZE), Image.LANCZOS)


def frame_ids(entry):
    return entry.get("frames") or [entry["id"]]


def load_frames(entry, base):
    """コマごとの正方形画像のリストを返す"""
    ids = frame_ids(entry)
    crops = entry.get("crops") or [entry.get("crop")] * len(ids)
    if len(crops) != len(ids):
        raise ValueError(f"{entry['id']}: \"crops\" の数が \"frames\" と合いません")
    whiteout = entry.get("whiteout", {})
    return [load_square(base / "raw" / f"{fid}.png", crop, whiteout.get(fid))
            for fid, crop in zip(ids, crops)]


# ---------------------------------------------------------------- 矢印

def _head(d, tip, ang, size, col, pad=0, length=None):
    # tip: 矢じりの先端、ang: 進行方向(ラジアン)、size: 矢じりの幅の半分
    # length: 矢じりの長さ（省略時は size の 1.5 倍＝これまでの形）
    s = size + pad
    L = (length + pad * 1.5) if length is not None else s * 1.5
    back = (tip[0] - math.cos(ang) * L, tip[1] - math.sin(ang) * L)
    nx, ny = -math.sin(ang), math.cos(ang)
    d.polygon([(tip[0] + math.cos(ang) * pad, tip[1] + math.sin(ang) * pad),
               (back[0] + nx * s, back[1] + ny * s),
               (back[0] - nx * s, back[1] - ny * s)], fill=col)


def _polyline(d, pts, width, col):
    d.line(pts, fill=col, width=int(width), joint="curve")
    for p in (pts[0], pts[-1]):
        d.ellipse([p[0] - width / 2, p[1] - width / 2, p[0] + width / 2, p[1] + width / 2], fill=col)


def _trim_end(pts, length):
    """線の終わりを length だけ短くする（矢じりと線が重ならないように）。曲線でも向きが崩れない"""
    pts = list(pts)
    while len(pts) > 2 and math.dist(pts[-1], pts[-2]) <= length:
        length -= math.dist(pts[-1], pts[-2])
        pts.pop()
    (x0, y0), (x1, y1) = pts[-2], pts[-1]
    seg = math.dist((x0, y0), (x1, y1)) or 1
    t = max(0.0, 1 - length / seg)
    pts[-1] = (x0 + (x1 - x0) * t, y0 + (y1 - y0) * t)
    return pts


def _end_angle(pts, head):
    """矢じりの向き：先端から矢じりの長さぶん手前の点 → 先端 の向き（曲線でも自然な向きになる）"""
    back = _trim_end(pts, head * 1.5)[-1]
    return math.atan2(pts[-1][1] - back[1], pts[-1][0] - back[0])


def draw_arrow(d, pts, both=False, scale=1.0, lw=None, head_half=None, head_len=None):
    """pts: 線の通り道（2点以上、ピクセル座標）。最後の点が矢じりの先端。
    lw（線の太さ）・head_half（矢じりの幅の半分）・head_len（矢じりの長さ）を省略すると、これまでの標準の形"""
    lw = lw if lw is not None else 12 * SS * scale
    head = head_half if head_half is not None else 20 * SS * scale
    trim = head_len * 0.8 if head_len is not None else head * 1.2   # 線の先を矢じりの中に少し入れる
    a_end = _end_angle(pts, head if head_len is None else head_len / 1.5)
    a_st = _end_angle(pts[::-1], head if head_len is None else head_len / 1.5) if both else None
    for col, w, pad in ((WHITE, lw + 10 * SS * scale, 4 * SS * scale), (PINK, lw, 0)):
        body = _trim_end(pts, trim)
        if both:
            body = _trim_end(body[::-1], trim)[::-1]
        _polyline(d, body, w, col)
        _head(d, pts[-1], a_end, head, col, pad, head_len)
        if both:
            _head(d, pts[0], a_st, head, col, pad, head_len)


def _smooth(pts, n=12):
    """折れ線の点を通るなめらかな曲線（Catmull-Rom）にする"""
    if len(pts) < 3:
        return pts
    ext = [pts[0]] + pts + [pts[-1]]
    out = []
    for i in range(1, len(ext) - 2):
        p0, p1, p2, p3 = ext[i - 1], ext[i], ext[i + 1], ext[i + 2]
        for k in range(n):
            t = k / n
            out.append(tuple(
                0.5 * (2 * p1[j] + (-p0[j] + p2[j]) * t + (2 * p0[j] - 5 * p1[j] + 4 * p2[j] - p3[j]) * t * t
                       + (-p0[j] + 3 * p1[j] - 3 * p2[j] + p3[j]) * t ** 3) for j in (0, 1)))
    out.append(pts[-1])
    return out


def arrow_points(a, W):
    t = a.get("type", "straight")
    P = lambda xy: (xy[0] * W, xy[1] * W)
    if t in ("straight", "both"):
        return [P(a["from"]), P(a["to"])]
    if t == "arc":  # center, radius, start/end 角度(度。0=右、90=下)。時計回りに start→end
        cx, cy = P(a["center"])
        r = a["radius"] * W
        s, e = a["start"], a["end"]
        if e <= s:
            e += 360
        n = max(8, int((e - s) / 6))
        return [(cx + r * math.cos(math.radians(s + (e - s) * i / n)),
                 cy + r * math.sin(math.radians(s + (e - s) * i / n))) for i in range(n + 1)]
    if t == "path":  # 自由な折れ線（"smooth": true で曲線）
        pts = [P(p) for p in a["points"]]
        return _smooth(pts) if a.get("smooth") else pts
    raise ValueError(f"未対応の矢印タイプ: {t}")


def _stack_parts(pts, n, gap):
    """まっすぐな矢印（始点→終点）を、同じ線の上で n 個に分ける（間に gap のすき間）。n=1 ならそのまま"""
    if n <= 1:
        return [pts]
    (x0, y0), (x1, y1) = pts[0], pts[-1]
    total = math.dist((x0, y0), (x1, y1))
    seg = (total - gap * (n - 1)) / n
    ux, uy = (x1 - x0) / total, (y1 - y0) / total
    parts = []
    for i in range(n):
        st = i * (seg + gap)
        parts.append([(x0 + ux * st, y0 + uy * st), (x0 + ux * (st + seg), y0 + uy * (st + seg))])
    return parts


def draw_arrows(frames_count, arrows):
    """全コマぶんの透明レイヤーに矢印を描く（拡大して描き、最後に縮小してなめらかにする）"""
    W = SIZE * SS
    ov = Image.new("RGBA", (W * frames_count, W), (0, 0, 0, 0))
    d = ImageDraw.Draw(ov)
    for a in arrows:
        fx = a.get("frame", 0) * W                     # 何コマ目に描くか
        pts = [(x + fx, y) for x, y in arrow_points(a, W)]
        count = a.get("count", 1)                      # 2回以上くり返す → 同じ向きの矢印を平行に並べる
        gap = a.get("gap", 0.05) * W
        ang = math.atan2(pts[-1][1] - pts[0][1], pts[-1][0] - pts[0][0])
        nx, ny = -math.sin(ang), math.cos(ang)
        lw = a["width"] * SS if "width" in a else None          # 線の太さ(px)
        for i in range(count):
            off = (i - (count - 1) / 2) * gap
            shifted = [(x + nx * off, y + ny * off) for x, y in pts]
            for part in _stack_parts(shifted, a.get("stack", 1), a.get("stack_gap", 0.02) * W):
                seg_len = math.dist(part[0], part[-1])
                head_half = lw * a["head_width"] / 2 if lw and "head_width" in a else None   # 幅＝線の太さの◯倍
                head_len = seg_len * a["head_length"] if "head_length" in a else None        # 長さ＝矢印1つの長さの◯倍
                draw_arrow(d, part, both=(a.get("type") == "both"), scale=a.get("scale", 1.0),
                           lw=lw, head_half=head_half, head_len=head_len)
    return ov.resize((SIZE * frames_count, SIZE), Image.LANCZOS)


# ---------------------------------------------------------------- 2コマ

def _font(size):
    try:
        return ImageFont.load_default(size=size)   # Pillow 10.1 以降
    except TypeError:
        return ImageFont.load_default()


def draw_frame_number(d, n, cx, cy, r=LABEL_R):
    """①② のような丸数字を描く（日本語フォントがなくても描けるよう、円と数字を別々に描く）"""
    d.ellipse((cx - r, cy - r, cx + r, cy + r), outline=LABEL, width=max(3, round(r / 8)), fill=(255, 255, 255, 255))
    d.text((cx, cy + 1), str(n), fill=LABEL, font=_font(int(r * 1.3)), anchor="mm")


def combine(frames):
    """コマを左右に並べ、区切り線と ①② を入れる"""
    out = Image.new("RGBA", (SIZE * len(frames), SIZE), (255, 255, 255, 255))
    for i, f in enumerate(frames):
        out.paste(f.convert("RGBA"), (SIZE * i, 0))
    if len(frames) > 1:
        d = ImageDraw.Draw(out)
        for i in range(1, len(frames)):
            d.line([(SIZE * i, 30), (SIZE * i, SIZE - 30)], fill=DIVIDER, width=3)
        for i in range(len(frames)):
            c = LABEL_MARGIN + LABEL_R                     # 各コマの左上に ①②（イラストにかぶらない位置）
            draw_frame_number(d, i + 1, SIZE * i + c, c)
    return out


# ---------------------------------------------------------------- 実行

def process(entry, base):
    frames = load_frames(entry, base)
    im = combine(frames)
    ov = draw_arrows(len(frames), entry.get("arrows", []))
    out = base / "images" / f"{entry['id']}.png"
    out.parent.mkdir(parents=True, exist_ok=True)
    Image.alpha_composite(im, ov).convert("RGB").save(out, optimize=True)
    print(f"✓ {entry['id']} {entry['words'][0]} → {out}（{im.width}×{im.height}）")


def grid(entry, base, outdir):
    """矢印の位置を決めるための下見用画像：0.1 ごとに線、0.05 ごとに薄い線を引く"""
    frames = load_frames(entry, base)
    font = _font(18)
    for fid, f in zip(frame_ids(entry), frames):
        im = f.convert("RGBA")
        lay = Image.new("RGBA", im.size, (0, 0, 0, 0))
        d = ImageDraw.Draw(lay)
        for k in range(1, 20):
            p = SIZE * k / 20
            col = (255, 0, 0, 140) if k % 2 == 0 else (255, 0, 0, 50)
            d.line([(p, 0), (p, SIZE)], fill=col, width=1)
            d.line([(0, p), (SIZE, p)], fill=col, width=1)
            if k % 2 == 0:
                d.text((p + 2, 2), f"{k / 20:.1f}", fill=(200, 0, 0, 255), font=font)
                d.text((2, p + 2), f"{k / 20:.1f}", fill=(200, 0, 0, 255), font=font)
        outdir.mkdir(parents=True, exist_ok=True)
        Image.alpha_composite(im, lay).convert("RGB").save(outdir / f"grid_{fid}.png")
        print(f"✓ 下見 {fid} → {outdir / f'grid_{fid}.png'}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("json")
    ap.add_argument("--only", help="この id だけ処理する")
    ap.add_argument("--grid", metavar="DIR", help="仕上げずに、目盛り付きの下見用画像を DIR に書き出す")
    args = ap.parse_args()
    path = Path(args.json)
    data = json.loads(path.read_text(encoding="utf-8"))
    for e in data:
        if args.only and e["id"] != args.only:
            continue
        if not e.get("checked"):
            print(f"- {e['id']} {e['words'][0]}: 作者の確認前なのでスキップ")
            continue
        if args.grid:
            grid(e, path.parent, Path(args.grid))
        elif e.get("manual"):
            print(f"- {e['id']} {e['words'][0]}: 手作業で仕上げた画像なのでスキップ（images/{e['id']}.png は変えない）")
        else:
            process(e, path.parent)


if __name__ == "__main__":
    main()
