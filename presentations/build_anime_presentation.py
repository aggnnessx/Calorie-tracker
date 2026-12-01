#!/usr/bin/env python3
"""Build the 12-slide class presentation 'Why do young people like anime?'

Visual system: black field, heavy poster titles, a side illustration, and a
short white text column — the layout of the Studio Ghibli reference boards —
plus manga frames, a vermillion cut, and power-level figures.
Illustrations are original. No film stills, logos, or existing characters.
"""

from __future__ import annotations

import struct
from pathlib import Path

from lxml import etree
from PIL import ImageFont
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.oxml.ns import qn
from pptx.util import Emu, Inches, Pt

ROOT = Path(__file__).resolve().parent
ASSETS = ROOT / "assets"
FONTS = ROOT / "fonts"
OUT = ROOT / "why-young-people-like-anime.pptx"

DISPLAY = "Archivo Black"
SANS = "Inter"
DISPLAY_FILE = FONTS / "ArchivoBlack-Regular.ttf"

SLIDE_W = 13.333
SLIDE_H = 7.5

# Text column stops before the illustration.
TEXT_R = 7.48
FULL_R = 12.88
LEFT = 0.46


def rgb(hex_color: str) -> RGBColor:
    return RGBColor.from_string(hex_color)


def inches_width(text: str, pt: int) -> float:
    """Approximate PowerPoint width of Archivo Black at `pt`."""
    px = max(8, int(round(pt * 96 / 72)))
    font = ImageFont.truetype(str(DISPLAY_FILE), px)
    box = font.getbbox(text)
    return (box[2] - box[0]) / 96.0


def fit_display(text: str, max_inches: float, start: int = 64, minimum: int = 36) -> int:
    for size in range(start, minimum - 1, -1):
        if inches_width(text, size) <= max_inches * 0.96:
            return size
    return minimum


def kill_shadow(shape) -> None:
    sp_pr = shape._element.spPr
    existing = sp_pr.find(qn("a:effectLst"))
    if existing is not None:
        sp_pr.remove(existing)
    etree.SubElement(sp_pr, qn("a:effectLst"))


def style_run(run, font_name, size, color, bold=False, italic=False, outline=None, outline_pt=1.5):
    run.font.name = font_name
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.italic = italic
    r_pr = run._r.get_or_add_rPr()
    for tag in ("a:latin", "a:ea", "a:cs"):
        node = r_pr.find(qn(tag))
        if node is None:
            node = etree.SubElement(r_pr, qn(tag))
        node.set("typeface", font_name)
    for tag in ("a:solidFill", "a:noFill", "a:ln", "a:gradFill"):
        for node in r_pr.findall(qn(tag)):
            r_pr.remove(node)
    ns = "http://schemas.openxmlformats.org/drawingml/2006/main"
    if color is None:
        r_pr.append(etree.fromstring(f'<a:noFill xmlns:a="{ns}"/>'))
    else:
        r_pr.append(
            etree.fromstring(
                f'<a:solidFill xmlns:a="{ns}"><a:srgbClr val="{color}"/></a:solidFill>'
            )
        )
    if outline:
        width = int(outline_pt * 12700)
        r_pr.append(
            etree.fromstring(
                f'<a:ln xmlns:a="{ns}" w="{width}" cap="rnd" cmpd="sng">'
                f'<a:solidFill><a:srgbClr val="{outline}"/></a:solidFill>'
                f'<a:prstDash val="solid"/></a:ln>'
            )
        )


def add_text(slide, x, y, w, h, paragraphs, align="left", anchor="top"):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    kill_shadow(box)
    tf = box.text_frame
    tf.word_wrap = True
    tf.auto_size = None
    tf.margin_left = Inches(0.02)
    tf.margin_right = Inches(0.02)
    tf.margin_top = Inches(0.0)
    tf.margin_bottom = Inches(0.0)
    tf._txBody.bodyPr.set("anchor", {"top": "t", "middle": "ctr", "bottom": "b"}[anchor])
    align_map = {"left": PP_ALIGN.LEFT, "center": PP_ALIGN.CENTER, "right": PP_ALIGN.RIGHT}
    for index, para in enumerate(paragraphs):
        p = tf.paragraphs[0] if index == 0 else tf.add_paragraph()
        p.alignment = align_map[para.get("align", align)]
        p.space_before = Pt(para.get("before", 0))
        p.space_after = Pt(para.get("after", 0))
        if "leading" in para:
            p.line_spacing = para["leading"]
        for spec in para["runs"]:
            run = p.add_run()
            run.text = spec["text"]
            style_run(
                run,
                spec.get("font", SANS),
                spec.get("size", 16),
                spec.get("color", "FFFFFF"),
                bold=spec.get("bold", False),
                italic=spec.get("italic", False),
                outline=spec.get("outline"),
                outline_pt=spec.get("outline_pt", 1.35),
            )
    return box


def rect(slide, x, y, w, h, fill=None, line=None, lw=1.25):
    shape = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
    kill_shadow(shape)
    shape.shadow.inherit = False
    if fill is None:
        shape.fill.background()
    else:
        shape.fill.solid()
        shape.fill.fore_color.rgb = rgb(fill)
    if line is None:
        shape.line.fill.background()
    else:
        shape.line.color.rgb = rgb(line)
        shape.line.width = Pt(lw)
    return shape


def brackets(slide, x, y, w, h, arm=0.26, weight=0.028, color="FFFFFF"):
    def bar(bx, by, bw, bh):
        rect(slide, bx, by, bw, bh, fill=color)

    bar(x, y, arm, weight)
    bar(x, y, weight, arm)
    bar(x + w - arm, y, arm, weight)
    bar(x + w - weight, y, weight, arm)
    bar(x, y + h - weight, arm, weight)
    bar(x, y + h - arm, weight, arm)
    bar(x + w - arm, y + h - weight, arm, weight)
    bar(x + w - weight, y + h - arm, weight, arm)


def speed_lines(slide, x, y, count=8):
    for i in range(count):
        length = 0.55 + (i % 3) * 0.22
        shape = slide.shapes.add_shape(
            MSO_SHAPE.RECTANGLE,
            Inches(x + i * 0.015),
            Inches(y + i * 0.07),
            Inches(length),
            Emu(int(0.018 * 914400)),
        )
        kill_shadow(shape)
        shape.rotation = -38.0 - i * 3.2
        shape.fill.solid()
        shape.fill.fore_color.rgb = rgb("FFFFFF")
        shape.line.fill.background()


def new_slide(prs):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    fill = slide.background.fill
    fill.solid()
    fill.fore_color.rgb = rgb("000000")
    return slide


def add_picture(slide, name):
    """Right-hand illustration, 3:4, bleeding off the right edge."""
    height = SLIDE_H
    width = height * 0.75
    left = SLIDE_W - width
    pic = slide.shapes.add_picture(str(ASSETS / name), Inches(left), Inches(0), Inches(width), Inches(height))
    # Manga panel inset so the stroke stays on the slide.
    rect(slide, left + 0.14, 0.16, width - 0.32, height - 0.32, line="FFFFFF", lw=1.75)
    return left


def header(slide, kicker, strong, minutes, right):
    add_text(
        slide,
        LEFT,
        0.30,
        right - LEFT - 1.7,
        0.36,
        [
            {
                "runs": [
                    {"text": kicker.upper(), "size": 13, "color": "C8C8C8"},
                    {"text": "   " + strong, "size": 13, "bold": True, "color": "FFFFFF"},
                ]
            }
        ],
    )
    add_text(
        slide,
        right - 1.65,
        0.30,
        1.6,
        0.36,
        [
            {
                "align": "right",
                "runs": [
                    {"text": minutes, "size": 13, "bold": True, "color": "FFFFFF"},
                ],
            }
        ],
    )


def poster_title(slide, text, right, y=0.78, start=68):
    size = fit_display(text, right - LEFT - 0.08, start=start)
    # Hollow echo above the solid word — the reference title treatment.
    add_text(
        slide,
        LEFT,
        y - 0.16,
        right - LEFT,
        1.15,
        [
            {
                "runs": [
                    {
                        "text": text,
                        "font": DISPLAY,
                        "size": size,
                        "color": None,
                        "outline": "FFFFFF",
                        "outline_pt": 1.5,
                    }
                ]
            }
        ],
    )
    add_text(
        slide,
        LEFT,
        y,
        right - LEFT,
        1.15,
        [{"runs": [{"text": text, "font": DISPLAY, "size": size, "color": "FFFFFF"}]}],
    )
    rect(slide, LEFT, y + 1.08, 1.55, 0.045, fill="FF3B24")
    return y + 1.22


def subtitle(slide, text, y, right):
    add_text(
        slide,
        LEFT,
        y,
        right - LEFT,
        0.40,
        [{"runs": [{"text": text, "size": 18, "color": "FFFFFF"}]}],
    )
    return y + 0.46


def body(slide, y, w, h, paragraphs):
    add_text(slide, LEFT, y, w, h, paragraphs)


def question_card(slide, y, w, text, h=1.15):
    add_text(
        slide,
        LEFT,
        y - 0.28,
        w,
        0.26,
        [{"runs": [{"text": "MAIN QUESTION", "size": 12, "bold": True, "color": "FF3B24"}]}],
    )
    shape = rect(slide, LEFT, y, w, h, fill="FFFFFF")
    rect(slide, LEFT, y, 0.08, h, fill="FF3B24")
    tf = shape.text_frame
    tf.word_wrap = True
    tf.auto_size = None
    tf.margin_left = Inches(0.22)
    tf.margin_right = Inches(0.16)
    tf.margin_top = Inches(0.08)
    tf.margin_bottom = Inches(0.06)
    tf._txBody.bodyPr.set("anchor", "ctr")
    p = tf.paragraphs[0]
    p.alignment = PP_ALIGN.LEFT
    run = p.add_run()
    run.text = text
    style_run(run, SANS, 16, "111111", bold=True)
    return shape


def notes(slide, text):
    slide.notes_slide.notes_text_frame.text = text.strip()


def run(text, size=16, color="FFFFFF", bold=False, italic=False, font=SANS):
    return {"text": text, "size": size, "color": color, "bold": bold, "italic": italic, "font": font}


def para(runs, after=8, before=0, align="left", leading=1.0):
    return {"runs": runs, "after": after, "before": before, "align": align, "leading": leading}


def build():
    prs = Presentation()
    prs.slide_width = Inches(SLIDE_W)
    prs.slide_height = Inches(SLIDE_H)
    prs.core_properties.title = "Why Do Young People Like Anime?"
    prs.core_properties.subject = "Class presentation — 12 slides"
    prs.core_properties.category = "Presentation"

    slide_01(prs)
    slide_02(prs)
    slide_03(prs)
    slide_04(prs)
    slide_05(prs)
    slide_06(prs)
    slide_07(prs)
    slide_08(prs)
    slide_09(prs)
    slide_10(prs)
    slide_11(prs)
    slide_12(prs)

    prs.save(OUT)
    embed_fonts(OUT)
    return OUT


def slide_01(prs):
    s = new_slide(prs)
    add_picture(s, "hero-traveler.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Episode 01", "Introduction", "1 MIN", TEXT_R)
    y = poster_title(s, "WHY ANIME?", TEXT_R, start=66)
    y = subtitle(s, "Arc 1 — Why do young people like it?", y, TEXT_R)
    body(
        s,
        y + 0.15,
        TEXT_R - LEFT,
        1.9,
        [
            para([run("Anime is no longer limited to Japan.", 20)], after=12),
            para([run("It is part of youth culture worldwide.", 20)], after=12),
            para([run("Our question: why does it hold so hard?", 20)], after=0),
        ],
    )
    question_card(
        s,
        5.72,
        TEXT_R - LEFT,
        "Why do you think anime is so popular among young people?",
        h=1.22,
    )
    notes(
        s,
        """
One minute. Read the three lines, then stop. Ask the room why they think anime is so popular, and take two or three answers. Do not correct them. Say the next slides will test three theories against what they just said.
""",
    )


def slide_02(prs):
    s = new_slide(prs)
    add_picture(s, "still-life.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Episode 02", "A definition", "1 MIN", TEXT_R)
    y = poster_title(s, "ANIME?", TEXT_R, start=78)
    y = subtitle(s, "Arc 2 — What exactly is anime?", y, TEXT_R)
    body(
        s,
        y,
        TEXT_R - LEFT,
        2.55,
        [
            para([run("Form.  ", 18, bold=True), run("Japanese animation, with a visual language of its own.", 18)], after=10),
            para([run("Industry.  ", 18, bold=True), run("Studios, streams, films, games, and goods.", 18)], after=10),
            para([run("Experience.  ", 18, bold=True), run("What people feel, share, and remake.", 18)], after=0),
        ],
    )
    rect(s, LEFT, 5.05, TEXT_R - LEFT, 0.95, line="FFFFFF", lw=1.25)
    add_text(
        s,
        LEFT + 0.16,
        5.14,
        TEXT_R - LEFT - 0.28,
        0.78,
        [
            para([run("Popular culture", 14, bold=True), run(" — shared culture people use to make meaning.", 14)], after=4),
            para([run("Mass culture", 14, bold=True), run(" — culture manufactured for a large market.", 14)], after=0),
        ],
    )
    shape = rect(s, LEFT, 6.18, TEXT_R - LEFT, 0.92, fill="FFFFFF")
    rect(s, LEFT, 6.18, 0.08, 0.92, fill="FF3B24")
    tf = shape.text_frame
    tf.word_wrap = True
    tf.margin_left = Inches(0.22)
    tf.margin_right = Inches(0.14)
    tf._txBody.bodyPr.set("anchor", "ctr")
    p = tf.paragraphs[0]
    r = p.add_run()
    r.text = "A product can be sold. An experience has to be lived."
    style_run(r, SANS, 16, "111111", bold=True)
    notes(
        s,
        """
One minute. Separate three things: anime as a form of Japanese animation, anime as an industry, and anime as an experience people live. Then define popular culture as shared meaning, and mass culture as an industrial product. That split sets up Adorno on the next slide. The definitions follow John Storey.
""",
    )


def slide_03(prs):
    s = new_slide(prs)
    add_picture(s, "floating-screens.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Arc I", "The culture industry", "1.5 MIN", TEXT_R)
    y = poster_title(s, "THE MARKET", TEXT_R, start=60)
    y = subtitle(s, "Theory 1 — The market makes our taste", y, TEXT_R)
    body(
        s,
        y,
        TEXT_R - LEFT,
        2.35,
        [
            para([run("Adorno and Horkheimer, 1947.", 18, bold=True)], after=8),
            para([run("Entertainment is designed for mass consumption.", 17)], after=8),
            para([run("Streaming carries anime across borders.", 17)], after=8),
            para([run("Merch, films, games, and subscriptions keep it in view.", 17)], after=0),
        ],
    )
    question_card(
        s,
        5.85,
        TEXT_R - LEFT,
        "Do young people choose anime — or do companies make it easy and attractive?",
        h=1.18,
    )
    notes(
        s,
        """
Ninety seconds. Theodor Adorno and Max Horkheimer, in Dialectic of Enlightenment: the culture industry turns entertainment into a product designed for mass consumption. Today that product travels by streaming, merchandise, films, games, and subscriptions. Ask the question and leave it open. Do not answer it yet.
""",
    )


def slide_04(prs):
    s = new_slide(prs)
    add_picture(s, "hero-traveler.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Arc II", "Soft power", "1.5 MIN", TEXT_R)
    y = poster_title(s, "SOFT POWER", TEXT_R, start=54)
    y = subtitle(s, "Theory 2 — Japan exports its culture", y, TEXT_R)
    body(
        s,
        y - 0.02,
        TEXT_R - LEFT,
        2.7,
        [
            para([run("Nye.  ", 16, bold=True), run("Soft power is attraction, not force.", 16)], after=5),
            para([run("McGray, 2002.  ", 16, bold=True), run("Japan’s “Gross National Cool.”", 16)], after=5),
            para([run("Cool Japan.  ", 16, bold=True), run("The state promotes culture abroad.", 16)], after=5),
            para([run("Anime can carry language, food, custom, and daily life.", 16)], after=5),
            para([run("Leheny.  ", 16, bold=True), run("Liking a story is not supporting a state.", 16)], after=0),
        ],
    )
    question_card(
        s,
        5.95,
        TEXT_R - LEFT,
        "Does anime make us curious about Japan — or do we simply enjoy the stories?",
        h=1.12,
    )
    notes(
        s,
        """
Ninety seconds. Joseph Nye: soft power is attraction rather than force. Douglas McGray, in Foreign Policy in 2002, called Japan’s pop-culture image “gross national cool.” Cool Japan, including the 2013 Cool Japan Fund, is the later state project. David Leheny argues that loving anime is not the same as supporting Japanese policy, and that soft power is a weak diplomatic tool. Ask which description fits our own watching.
""",
    )


def slide_05(prs):
    s = new_slide(prs)
    add_picture(s, "fan-portrait.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Arc III", "Participatory culture", "1.5 MIN", TEXT_R)
    y = poster_title(s, "THE FANS", TEXT_R, start=68)
    y = subtitle(s, "Theory 3 — The audience creates meaning", y, TEXT_R)
    body(
        s,
        y,
        TEXT_R - LEFT,
        2.45,
        [
            para([run("Hall.  ", 17, bold=True), run("Studios encode a story. Viewers can accept it, bend it, or refuse it.", 17)], after=8),
            para([run("Jenkins.  ", 17, bold=True), run("Fans do not only watch. They draw, cosplay, edit, argue, and gather.", 17)], after=8),
            para([run("One series can mean comfort to one person and style to another.", 17)], after=0),
        ],
    )
    question_card(
        s,
        5.95,
        TEXT_R - LEFT,
        "Could anime stay this popular if fans only pressed play?",
        h=1.08,
    )
    notes(
        s,
        """
Ninety seconds. Stuart Hall: producers encode a preferred reading, and viewers decode it in their own way. Henry Jenkins: participatory culture — fans produce art, cosplay, edits, arguments, and communities. The same series is not the same story for every viewer. Ask whether anime could stay this popular if fans only pressed play.
""",
    )


def slide_06(prs):
    s = new_slide(prs)
    add_picture(s, "two-friends.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Arc IV", "Close to home", "1.5 MIN", TEXT_R)
    y = poster_title(s, "OUR VERSION", TEXT_R, start=50)
    y = subtitle(s, "Central Asia — not only an import", y, TEXT_R)
    body(
        s,
        y - 0.04,
        TEXT_R - LEFT,
        2.85,
        [
            para([run("Kazakhstan.  ", 15, bold=True), run("A 2024 Kazinform feature describes anime moving from a rare import into everyday youth culture.", 15)], after=6),
            para([run("Kyrgyzstan.  ", 15, bold=True), run("A Bishkek cosplayer told WEproject (2022) the local circle held more than 200 people.", 15)], after=6),
            para([run("The link.  ", 15, bold=True), run("Social media joins local fans to a global fandom — something to share, and a way to be seen.", 15)], after=4),
            para([run("Reporting and interviews, not a census. RFE/RL, Feb 2024, describes the same Kyrgyz trend.", 12, color="D0D0D0")], after=0),
        ],
    )
    question_card(
        s,
        6.05,
        TEXT_R - LEFT,
        "Imported Japanese culture — or a version young people here are making?",
        h=1.02,
    )
    notes(
        s,
        """
Ninety seconds. Stay humble about the evidence. Kazinform, 27 April 2024, is a feature built on interviews, not a national survey. The “more than 200” figure is what one Bishkek cosplayer told WEproject on 22 July 2022, not an official count. Radio Free Europe/Radio Liberty, 3 February 2024, also describes cosplay as a youth trend in Kyrgyzstan. Ask whether this is imported culture or a version made here.
""",
    )


def slide_07(prs):
    s = new_slide(prs)
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Episode 07", "Evidence, not guesses", "1.5 MIN", FULL_R)
    y = poster_title(s, "WHY WATCH?", FULL_R, y=0.72, start=64)
    y = subtitle(s, "Five motives — and where the evidence stops", y, FULL_R)
    rows = [
        ("01", "ENTERTAINMENT", "Enjoyment ranks first among fans.", "Anime Research Project, 2021"),
        ("02", "ESCAPE", "It ranks second. Polygon, 2024: 3 in 4 young fans step away.", "Mostly English-speaking adult fans"),
        ("03", "IDENTITY", "Stronger for Gen Z. Polygon: 61% of Gen Z. NRG: nearly 40% of teen fans.", "NRG, 2025, paid for by Crunchyroll"),
        ("04", "BELONGING", "Belonging best predicts who joins other fans.", "Anime Research Project, 2021"),
        ("05", "JAPAN", "Curiosity about the culture appears. It is not the engine.", "Open — not a settled result"),
    ]
    top = y + 0.02
    row_h = 0.78
    for i, (num, title, claim, source) in enumerate(rows):
        yy = top + i * (row_h + 0.06)
        rect(s, LEFT, yy, FULL_R - LEFT, row_h, line="FFFFFF", lw=1.15)
        add_text(
            s,
            LEFT + 0.12,
            yy + 0.1,
            0.7,
            0.46,
            [{"runs": [run(num, 20, color="FF3B24", font=DISPLAY)]}],
        )
        add_text(
            s,
            LEFT + 0.9,
            yy + 0.06,
            FULL_R - LEFT - 1.1,
            0.30,
            [{"runs": [run(title, 15, bold=True)]}],
        )
        add_text(
            s,
            LEFT + 0.9,
            yy + 0.36,
            FULL_R - LEFT - 1.1,
            0.36,
            [{"runs": [run(claim + "   ", 14), run(source, 13, color="D0D0D0")]}],
        )
    notes(
        s,
        """
Ninety seconds. Walk the five motives and name the source each time. The International Anime Research Project — Reysen, Plante, Chadborn, Roberts, and Gerbasi, 2021 — found entertainment first and escape second, among adult fans who were mostly English-speaking. Belonging was the strongest predictor of identifying with other fans. Polygon’s 2024 survey of more than 4,000 people: more than 3 in 4 Gen Z and millennial fans use anime as an escape, and 61 percent of Gen Z say it affects how they see themselves. The 2025 NRG study was commissioned by Crunchyroll, fielded in seven countries, none of them in Central Asia: nearly 40 percent of teen fans called anime a meaningful part of who they are. Interest in Japan itself is possible. It is not proven. Say clearly that these samples are not this classroom.
""",
    )


def slide_08(prs):
    s = new_slide(prs)
    add_picture(s, "power-slash.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Boss fight", "The evidence", "1 MIN", TEXT_R)
    y = poster_title(s, "THE PROOF", TEXT_R, start=60)
    y = subtitle(s, "What the figures can and cannot do", y, TEXT_R)
    stats = [
        ("LV.01", "¥3.84tn", "2024 broad market", "What audiences spent. Not studio profit."),
        ("LV.02", "56%", "Outside Japan", "¥2.17tn overseas. Larger than the home market."),
        ("LV.03", "+14.8%", "One year", "A new record. AJA, report for 2024."),
    ]
    for i, (level, number, label, detail) in enumerate(stats):
        yy = y + i * 0.78
        add_text(s, LEFT, yy, 1.15, 0.24, [{"runs": [run(level, 11, bold=True, color="FF3B24")]}])
        add_text(s, LEFT, yy + 0.18, 2.55, 0.48, [{"runs": [run(number, 28, font=DISPLAY, color="FFD15C")]}])
        rect(s, LEFT, yy + 0.64, 1.7, 0.035, fill="FF3B24")
        add_text(
            s,
            LEFT + 2.7,
            yy + 0.16,
            TEXT_R - LEFT - 2.75,
            0.55,
            [
                para([run(label, 15, bold=True)], after=1),
                para([run(detail, 12, color="E6E6E6")], after=0),
            ],
        )
    qy = y + 2.45
    half = (TEXT_R - LEFT - 0.12) / 2
    rect(s, LEFT, qy, half, 1.55, line="FFFFFF", lw=1.25)
    rect(s, LEFT + half + 0.12, qy, half, 1.55, line="FFFFFF", lw=1.25)
    add_text(
        s,
        LEFT + 0.1,
        qy + 0.08,
        half - 0.18,
        1.38,
        [
            para([run("CAN SHOW", 12, bold=True, color="FFD15C")], after=2),
            para([run("Reach and money. Story, escape, identity, friends. Local scenes, in reporting.", 12)], after=0),
        ],
    )
    add_text(
        s,
        LEFT + half + 0.22,
        qy + 0.08,
        half - 0.18,
        1.38,
        [
            para([run("CANNOT SHOW", 12, bold=True, color="FF3B24")], after=2),
            para([run("That the market caused your taste, that anime means love of Japan, or that a survey is this class.", 12)], after=0),
        ],
    )
    notes(
        s,
        """
One minute. Read the three figures slowly. The Association of Japanese Animations, in its 2025 industry report, puts the broad 2024 anime market at 3.8407 trillion yen, up 14.8 percent. Overseas sales were 2.1702 trillion yen, about 56 percent, larger than the domestic 1.6705 trillion. This is audience spending, including merchandise and overseas sales, not what studios earn. Studio revenue was a much smaller 466 billion yen. The figures show reach. Surveys suggest motives. Central Asian reporting shows local scenes. None of this proves why the person next to you presses play, or that liking anime means liking Japan.
""",
    )


def slide_09(prs):
    s = new_slide(prs)
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Counterattack", "The objection", "1 MIN", FULL_R)
    y = poster_title(s, "OBJECTION", FULL_R, y=0.70, start=64)
    y = subtitle(s, "The strongest case against our own freedom", y, FULL_R)
    band = rect(s, LEFT, y, FULL_R - LEFT, 1.42, fill="FFFFFF")
    rect(s, LEFT, y, 0.08, 1.42, fill="FF3B24")
    tf = band.text_frame
    tf.word_wrap = True
    tf.margin_left = Inches(0.24)
    tf.margin_right = Inches(0.2)
    tf.margin_top = Inches(0.1)
    tf._txBody.bodyPr.set("anchor", "ctr")
    lines = [
        ("Perhaps the choice is thinner than it feels.", True),
        ("Algorithms recommend the next title. Companies promote it. Friends reward you for keeping up.", False),
    ]
    for i, (text, bold) in enumerate(lines):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.space_after = Pt(4)
        r = p.add_run()
        r.text = text
        style_run(r, SANS, 16 if bold else 15, "111111", bold=bold)
    replies = [
        ("01", "Availability is not popularity.", "Most titles never become a phenomenon."),
        ("02", "People read differently.", "Genres split. One story, many meanings."),
        ("03", "Fans go further.", "Edits, clubs, and jokes no company planned."),
    ]
    card_w = (FULL_R - LEFT - 0.24) / 3
    top = y + 1.62
    for i, (num, title, detail) in enumerate(replies):
        x = LEFT + i * (card_w + 0.12)
        rect(s, x, top, card_w, 1.85, line="FFFFFF", lw=1.25)
        add_text(s, x + 0.14, top + 0.12, card_w - 0.28, 0.4, [{"runs": [run(num, 22, font=DISPLAY, color="FF3B24")]}])
        add_text(
            s,
            x + 0.14,
            top + 0.58,
            card_w - 0.28,
            1.15,
            [
                para([run(title, 15, bold=True)], after=4),
                para([run(detail, 14)], after=0),
            ],
        )
    add_text(
        s,
        LEFT,
        6.95,
        FULL_R - LEFT,
        0.32,
        [{"runs": [run("A Bangkok interview study: the feed introduces a title. Close friends decide the watch. 23 people, 2026 — not the world.", 12, color="D0D0D0")]}],
    )
    notes(
        s,
        """
One minute. State the objection fairly: algorithms, company promotion, and social pressure. Then the three replies. If you want a study, mention Krongbooncho, Boonchutima, and Mazahir, 2026: in 23 interviews in Bangkok, TikTok raised awareness, but close friends decided what people actually watched. Many fans also only lurk. Do not treat 23 people as the world. Do not sneer at the objection. It is the strongest one.
""",
    )


def slide_10(prs):
    s = new_slide(prs)
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Final form", "Our answer", "1.5 MIN", FULL_R)
    y = poster_title(s, "TOGETHER", FULL_R, y=0.70, start=66)
    y = subtitle(s, "Arc 10 — Who makes anime popular?", y, FULL_R)
    columns = [
        ("01", "MARKET", "Access", "Streams, goods, and a title that is easy to find."),
        ("02", "STATE", "Visibility", "Cool Japan, and the idea of a national “cool.”"),
        ("03", "AUDIENCE", "Meaning", "Identity, friendship, and readings of their own."),
    ]
    card_w = (FULL_R - LEFT - 0.28) / 3
    for i, (num, name, role, detail) in enumerate(columns):
        x = LEFT + i * (card_w + 0.14)
        rect(s, x, y, card_w, 2.35, line="FFFFFF", lw=1.35)
        add_text(s, x + 0.16, y + 0.12, card_w - 0.3, 0.32, [{"runs": [run(num, 14, bold=True, color="FF3B24")]}])
        add_text(s, x + 0.16, y + 0.44, card_w - 0.3, 0.5, [{"runs": [run(name, 26, font=DISPLAY)]}])
        add_text(
            s,
            x + 0.16,
            y + 1.1,
            card_w - 0.3,
            1.05,
            [
                para([run(role, 16, bold=True, color="FFD15C")], after=4),
                para([run(detail, 14)], after=0),
            ],
        )
    band = rect(s, LEFT, y + 2.55, FULL_R - LEFT, 1.55, fill="FFFFFF")
    rect(s, LEFT, y + 2.55, 0.08, 1.55, fill="FF3B24")
    tf = band.text_frame
    tf.word_wrap = True
    tf.margin_left = Inches(0.24)
    tf.margin_right = Inches(0.2)
    tf._txBody.bodyPr.set("anchor", "ctr")
    chunks = [
        ("These forces reinforce one another. Audiences are not a passive last step.", False),
        ("Popularity is produced where industry, cultural visibility, and active audiences meet.", True),
    ]
    for i, (text, bold) in enumerate(chunks):
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.space_after = Pt(6)
        r = p.add_run()
        r.text = text
        style_run(r, SANS, 16 if not bold else 18, "111111", bold=True)
    notes(
        s,
        """
Ninety seconds. Put the three forces on the table. The market provides access. The Japanese state contributes cultural visibility. Young people provide meaning, identity, and community. They reinforce one another. The position to land on: anime’s popularity is produced by that interaction, and audiences are not merely passive consumers.
""",
    )


def slide_11(prs):
    s = new_slide(prs)
    add_picture(s, "hero-traveler.jpg")
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Epilogue", "Discussion", "1 MIN", TEXT_R)
    y = poster_title(s, "YOUR TURN", TEXT_R, start=58)
    y = subtitle(s, "Back to the question", y, TEXT_R)
    add_text(
        s,
        LEFT,
        y,
        TEXT_R - LEFT,
        0.4,
        [{"runs": [run("So — why do young people like anime?", 18, italic=True)]}],
    )
    prompts = [
        ("01", "If anime vanished from the big platforms tomorrow, would you find another way to watch?"),
        ("02", "Can you love anime and not care about Japan?"),
    ]
    yy = y + 0.5
    for num, text in prompts:
        rect(s, LEFT, yy, TEXT_R - LEFT, 1.15, line="FFFFFF", lw=1.35)
        rect(s, LEFT, yy, 0.08, 1.15, fill="FF3B24")
        add_text(s, LEFT + 0.2, yy + 0.1, 0.6, 0.36, [{"runs": [run(num, 16, font=DISPLAY, color="FF3B24")]}])
        add_text(s, LEFT + 0.85, yy + 0.16, TEXT_R - LEFT - 1.05, 0.85, [{"runs": [run(text, 16)]}])
        yy += 1.3
    add_text(
        s,
        LEFT,
        yy + 0.02,
        TEXT_R - LEFT,
        0.4,
        [{"runs": [run("One reason. Your own. Half a minute.", 16, bold=True)]}],
    )
    notes(
        s,
        """
One minute. Return to the opening question, then ask the two prompts. If anime disappeared from the major streaming platforms tomorrow, would young people find another way to watch? Can someone enjoy anime without caring about Japanese culture? Leave a short pause, then take answers from classmates. Thank the room. Do not deliver a second lecture.
""",
    )


def slide_12(prs):
    s = new_slide(prs)
    brackets(s, 0.18, 0.16, SLIDE_W - 0.36, SLIDE_H - 0.32)
    header(s, "Credits", "Not spoken", "—", FULL_R)
    y = poster_title(s, "SOURCES", FULL_R, y=0.68, start=64)
    y = subtitle(s, "Theories, industry figures, audience studies, local reporting", y, FULL_R)
    left_items = [
        ("THEORIES", True),
        ("Adorno & Horkheimer (1947). Dialectic of Enlightenment.", False),
        ("Nye (2004). Soft Power. PublicAffairs.", False),
        ("McGray (2002). Japan’s gross national cool. Foreign Policy.", False),
        ("Leheny (2006). In Beyond Japan. Cornell University Press.", False),
        ("Leheny (2015). Naruto’s limits. Nippon.com.", False),
        ("Hall (1980). Encoding/decoding. Culture, Media, Language.", False),
        ("Jenkins (2006). Convergence Culture. NYU Press.", False),
        ("Storey (2018). Cultural Theory and Popular Culture.", False),
    ]
    right_items = [
        ("INDUSTRY AND AUDIENCES", True),
        ("Association of Japanese Animations (2025). Anime Industry Report 2025. Figures for 2024.", False),
        ("Reysen, Plante, Chadborn, Roberts & Gerbasi (2021). Transported to Another World. International Anime Research Project.", False),
        ("Polygon (2024, Jan 22). The Anime Opportunity. 4,000+ viewers.", False),
        ("National Research Group (2025). Commissioned by Crunchyroll. Seven markets, March 2025.", False),
        ("Krongbooncho, Boonchutima & Mazahir (2026). Cogent Arts & Humanities. Bangkok, 23 interviews.", False),
        ("CENTRAL ASIA", True),
        ("Kazinform (2024, Apr 27). Anime and manga in Kazakhstan.", False),
        ("WEproject (2022, Jul 22). Cosplay communities in Central Asia.", False),
        ("RFE/RL (2024, Feb 3). Kyrgyzstan’s cosplay craze.", False),
    ]
    col_w = (FULL_R - LEFT - 0.3) / 2

    def column(items, x, top):
        paras = []
        for text, head in items:
            if head:
                paras.append(para([run(text, 14, bold=True, color="FFD15C")], before=8 if paras else 0, after=3))
            else:
                paras.append(para([run(text, 14)], after=4))
        add_text(s, x, top, col_w, 4.85, paras)

    column(left_items, LEFT, y)
    column(right_items, LEFT + col_w + 0.3, y)
    notes(
        s,
        """
Do not read this slide. Leave it up for questions. If someone asks, point to the International Anime Research Project for motives, the Association of Japanese Animations for the market figures, and Kazinform, WEproject, and RFE/RL for the Central Asian scenes. Remind the room that the big surveys do not include this classroom.
""",
    )


def _u16(text: str) -> bytes:
    raw = text.encode("utf-16le")
    return struct.pack("<H", len(raw)) + raw


def ttf_to_eot(ttf: bytes, family: str, style: str, full: str, weight: int, italic: int) -> bytes:
    """Minimal Embedded OpenType wrapper. PowerPoint expects EOT in .fntdata."""
    names = b"".join(
        [
            _u16(family),
            _u16(style),
            _u16("Version 1.0"),
            _u16(full),
            struct.pack("<H", 0),  # no root string
            struct.pack("<I", 0),  # root checksum
            struct.pack("<I", 0),  # eudc code page
            struct.pack("<H", 0),  # padding
            struct.pack("<I", 0),  # eudc flags
            struct.pack("<I", 0),  # eudc font size
        ]
    )
    header_len = 82 + len(names)
    total = header_len + len(ttf)
    header = b"".join(
        [
            struct.pack("<I", total),
            struct.pack("<I", len(ttf)),
            struct.pack("<I", 0x00020002),
            struct.pack("<I", 0),
            bytes(10),  # PANOSE
            struct.pack("<B", 1),  # charset: default
            struct.pack("<B", italic),
            struct.pack("<I", weight),
            struct.pack("<H", 0),  # fsType: installable
            struct.pack("<H", 0x504C),
            struct.pack("<IIII", 0, 0, 0, 0),
            struct.pack("<II", 0, 0),
            struct.pack("<I", 0),
            struct.pack("<IIII", 0, 0, 0, 0),
            struct.pack("<H", 0),
        ]
    )
    if len(header) != 82:
        raise RuntimeError(f"EOT fixed header is {len(header)}, expected 82")
    return header + names + ttf


def embed_fonts(pptx_path: Path) -> None:
    import zipfile

    faces = [
        ("Archivo Black", FONTS / "ArchivoBlack-Regular.ttf", "regular", 400, 0, "Regular", "Archivo Black"),
        ("Inter", FONTS / "Inter-Regular.ttf", "regular", 400, 0, "Regular", "Inter"),
        ("Inter", FONTS / "Inter-Bold.ttf", "bold", 700, 0, "Bold", "Inter Bold"),
        ("Inter", FONTS / "Inter-Italic.ttf", "italic", 400, 1, "Italic", "Inter Italic"),
    ]
    with zipfile.ZipFile(pptx_path, "r") as zin:
        parts = {name: zin.read(name) for name in zin.namelist()}

    ns_ct = "http://schemas.openxmlformats.org/package/2006/content-types"
    ns_pr = "http://schemas.openxmlformats.org/package/2006/relationships"
    ns_p = "http://schemas.openxmlformats.org/presentationml/2006/main"
    ns_r = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"

    ct = etree.fromstring(parts["[Content_Types].xml"])
    if not any(el.get("Extension") == "fntdata" for el in ct):
        ct.append(etree.Element(f"{{{ns_ct}}}Default", Extension="fntdata", ContentType="application/x-fontdata"))
    parts["[Content_Types].xml"] = etree.tostring(ct, xml_declaration=True, encoding="UTF-8", standalone=True)

    rels = etree.fromstring(parts["ppt/_rels/presentation.xml.rels"])
    used = []
    for rel in rels:
        rid = rel.get("Id", "")
        if rid.startswith("rId") and rid[3:].isdigit():
            used.append(int(rid[3:]))
    next_id = max(used or [0]) + 1

    pres = etree.fromstring(parts["ppt/presentation.xml"])
    pres.set("embedTrueTypeFonts", "1")
    if "saveSubsetFonts" in pres.attrib:
        del pres.attrib["saveSubsetFonts"]

    # Group faces by family, in regular/bold/italic order.
    by_family: dict[str, dict[str, str]] = {}
    font_index = 1
    for family, path, slot, weight, italic, style, full in faces:
        blob = ttf_to_eot(path.read_bytes(), family, style, full, weight, italic)
        part_name = f"ppt/fonts/font{font_index}.fntdata"
        parts[part_name] = blob
        rid = f"rId{next_id}"
        next_id += 1
        font_index += 1
        etree.SubElement(
            rels,
            f"{{{ns_pr}}}Relationship",
            Id=rid,
            Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/font",
            Target=f"fonts/font{font_index - 1}.fntdata",
        )
        by_family.setdefault(family, {})[slot] = rid

    lst = pres.find(qn("p:embeddedFontLst"))
    if lst is not None:
        pres.remove(lst)
    lst = etree.Element(qn("p:embeddedFontLst"))
    # CT_Presentation wants embeddedFontLst before the style lists when possible.
    # Append at the end; PowerPoint accepts it there.
    for family, slots in by_family.items():
        entry = etree.SubElement(lst, qn("p:embeddedFont"))
        etree.SubElement(entry, qn("p:font"), typeface=family, pitchFamily="2", charset="0")
        for slot in ("regular", "bold", "italic", "boldItalic"):
            if slot in slots:
                node = etree.SubElement(entry, qn(f"p:{slot}"))
                node.set(qn("r:id"), slots[slot])
    pres.append(lst)
    parts["ppt/presentation.xml"] = etree.tostring(pres, xml_declaration=True, encoding="UTF-8", standalone=True)
    parts["ppt/_rels/presentation.xml.rels"] = etree.tostring(rels, xml_declaration=True, encoding="UTF-8", standalone=True)

    tmp = pptx_path.with_suffix(".tmp.pptx")
    with zipfile.ZipFile(tmp, "w", compression=zipfile.ZIP_DEFLATED) as zout:
        for name, data in parts.items():
            zout.writestr(name, data)
    tmp.replace(pptx_path)


if __name__ == "__main__":
    path = build()
    print(path)
