from __future__ import annotations

import os
import textwrap
from pathlib import Path

from docx import Document
from docx.enum.section import WD_ORIENT
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor
from PIL import Image, ImageDraw, ImageFont


ROOT = Path(r"C:\Users\HP\Documents\Blossom Clinic")
OUT = ROOT / "output"
ASSETS = OUT / "report_assets"
DIAGRAMS = ASSETS / "diagrams"
SHOTS = ASSETS / "screenshots"
DOCX = OUT / "Blossom_Clinic_Updated_Project_Report.docx"

PINK = "E91E63"
PINK_DARK = "AD1457"
PINK_LIGHT = "FCE4EC"
INK = "111827"
MUTED = "667085"
LINE = "F3B4CC"
FILL = "FFF7FA"
GREEN = "DFF7EA"


def font(name="arial", size=28, bold=False):
    candidates = [
        rf"C:\Windows\Fonts\{'arialbd.ttf' if bold else 'arial.ttf'}",
        rf"C:\Windows\Fonts\{'calibrib.ttf' if bold else 'calibri.ttf'}",
    ]
    for candidate in candidates:
        if Path(candidate).exists():
            return ImageFont.truetype(candidate, size)
    return ImageFont.load_default()


FONT_TITLE = font(size=42, bold=True)
FONT_H = font(size=28, bold=True)
FONT_B = font(size=23)
FONT_S = font(size=19)
FONT_XS = font(size=16)
FONT_ERD = font(size=24)
FONT_ERD_S = font(size=20)


def wrap_text(draw, text, max_width, fnt):
    words = text.split()
    lines = []
    current = ""
    for word in words:
        trial = f"{current} {word}".strip()
        if draw.textbbox((0, 0), trial, font=fnt)[2] <= max_width:
            current = trial
        else:
            if current:
                lines.append(current)
            current = word
    if current:
        lines.append(current)
    return lines


def centered_text(draw, box, text, fnt, fill=INK, spacing=5):
    x1, y1, x2, y2 = box
    lines = []
    for raw in text.split("\n"):
        lines.extend(wrap_text(draw, raw, x2 - x1 - 28, fnt))
    heights = [draw.textbbox((0, 0), line, font=fnt)[3] for line in lines]
    total_h = sum(heights) + spacing * max(0, len(lines) - 1)
    y = y1 + ((y2 - y1) - total_h) / 2
    for i, line in enumerate(lines):
        bbox = draw.textbbox((0, 0), line, font=fnt)
        x = x1 + ((x2 - x1) - (bbox[2] - bbox[0])) / 2
        draw.text((x, y), line, font=fnt, fill=f"#{fill}")
        y += heights[i] + spacing


def box(draw, xy, text, fill=FILL, outline=LINE, radius=24, fnt=FONT_B):
    draw.rounded_rectangle(xy, radius=radius, fill=f"#{fill}", outline=f"#{outline}", width=3)
    centered_text(draw, xy, text, fnt)


def ellipse(draw, xy, text, fill="FFFFFF", outline=LINE, fnt=FONT_S):
    draw.ellipse(xy, fill=f"#{fill}", outline=f"#{outline}", width=3)
    centered_text(draw, xy, text, fnt)


def arrow(draw, start, end, color=PINK_DARK, width=4):
    draw.line([start, end], fill=f"#{color}", width=width)
    sx, sy = start
    ex, ey = end
    dx, dy = ex - sx, ey - sy
    if abs(dx) > abs(dy):
        direction = 1 if dx > 0 else -1
        points = [(ex, ey), (ex - 16 * direction, ey - 9), (ex - 16 * direction, ey + 9)]
    else:
        direction = 1 if dy > 0 else -1
        points = [(ex, ey), (ex - 9, ey - 16 * direction), (ex + 9, ey - 16 * direction)]
    draw.polygon(points, fill=f"#{color}")


def actor(draw, x, y, label):
    draw.ellipse((x - 22, y, x + 22, y + 44), outline=f"#{PINK_DARK}", width=4)
    draw.line((x, y + 44, x, y + 122), fill=f"#{PINK_DARK}", width=4)
    draw.line((x - 52, y + 76, x + 52, y + 76), fill=f"#{PINK_DARK}", width=4)
    draw.line((x, y + 122, x - 46, y + 180), fill=f"#{PINK_DARK}", width=4)
    draw.line((x, y + 122, x + 46, y + 180), fill=f"#{PINK_DARK}", width=4)
    bbox = draw.textbbox((0, 0), label, font=FONT_B)
    draw.text((x - (bbox[2] - bbox[0]) / 2, y + 194), label, font=FONT_B, fill=f"#{INK}")


def draw_use_case(path):
    img = Image.new("RGB", (1400, 1100), "#FFFFFF")
    d = ImageDraw.Draw(img)
    d.text((55, 40), "Blossom Clinic Use Case Diagram", font=FONT_TITLE, fill=f"#{PINK_DARK}")
    d.rounded_rectangle((245, 120, 1155, 1010), radius=30, outline=f"#{LINE}", width=4, fill="#FFFDFE")
    d.text((505, 145), "Blossom Clinic Web Application", font=FONT_H, fill=f"#{INK}")

    actor(d, 115, 310, "Patient")
    actor(d, 1285, 235, "Doctor")
    actor(d, 1285, 705, "Admin")

    patient_cases = [
        ((320, 235, 650, 315), "Register / Login"),
        ((320, 340, 650, 420), "Book Appointment & Symptom Pre-Check"),
        ((320, 445, 650, 525), "Make FPX Payment"),
        ((320, 550, 650, 630), "Receive Queue Number"),
        ((320, 655, 650, 735), "View Queue, History & Report"),
    ]
    doctor_cases = [
        ((760, 245, 1090, 325), "View Appointment List"),
        ((760, 360, 1090, 440), "View Patient Queue"),
        ((760, 475, 1090, 555), "Call Next Patient"),
        ((760, 590, 1090, 670), "Update Medical Record"),
    ]
    admin_cases = [
        ((760, 770, 1090, 850), "Manage User Accounts"),
        ((760, 880, 1090, 960), "Manage Appointments, Queue & Payments"),
        ((760, 990, 1090, 1070), "Generate Clinic Reports"),
    ]
    for xy, text in patient_cases + doctor_cases + admin_cases:
        ellipse(d, xy, text, fnt=FONT_S)

    for xy, _ in patient_cases:
        arrow(d, (215, 450), (xy[0], (xy[1] + xy[3]) // 2), color=MUTED, width=2)
    for xy, _ in doctor_cases:
        arrow(d, (1210, 390), (xy[2], (xy[1] + xy[3]) // 2), color=MUTED, width=2)
    for xy, _ in admin_cases:
        arrow(d, (1210, 850), (xy[2], (xy[1] + xy[3]) // 2), color=MUTED, width=2)
    arrow(d, (650, 485), (760, 400), color=PINK, width=3)
    arrow(d, (925, 670), (925, 770), color=PINK, width=3)
    img.save(path)


def entity(draw, xy, title, fields):
    x1, y1, x2, y2 = xy
    draw.rounded_rectangle(xy, radius=18, fill="#FFFFFF", outline=f"#{LINE}", width=3)
    draw.rounded_rectangle((x1, y1, x2, y1 + 60), radius=18, fill=f"#{PINK_LIGHT}", outline=f"#{LINE}", width=3)
    draw.text((x1 + 18, y1 + 15), title, font=FONT_ERD, fill=f"#{PINK_DARK}")
    y = y1 + 78
    for field in fields:
        draw.text((x1 + 18, y), field, font=FONT_ERD_S, fill=f"#{INK}")
        y += 34


def draw_erd(path):
    img = Image.new("RGB", (1500, 1800), "#FFFFFF")
    d = ImageDraw.Draw(img)
    d.text((55, 40), "Blossom Clinic Entity Relationship Diagram", font=FONT_TITLE, fill=f"#{PINK_DARK}")
    entities = {
        "users": ((560, 130, 940, 390), ["PK id", "name", "email", "role", "password"]),
        "patients": ((70, 500, 450, 800), ["PK id", "FK user_id", "patient_name", "ic_number", "phone_number", "gender", "address"]),
        "doctors": ((560, 500, 940, 800), ["PK id", "FK user_id", "doctor_name", "specialization", "phone_number", "email", "room"]),
        "admin_profiles": ((1050, 500, 1430, 760), ["PK id", "FK user_id", "admin_name", "email", "phone_number"]),
        "appointments": ((415, 925, 1085, 1255), ["PK id", "FK patient_id", "FK doctor_id (nullable)", "appointment_date", "appointment_time", "symptom_details", "reason", "appointment_status"]),
        "payments": ((70, 1400, 450, 1695), ["PK id", "FK appointment_id", "payment_amount", "payment_method", "payment_status", "payment_date", "expires_at"]),
        "clinic_queues": ((560, 1400, 940, 1695), ["PK id", "FK appointment_id", "queue_number", "queue_status", "check_in_time", "called_at", "room"]),
        "medical_records": ((1050, 1400, 1430, 1695), ["PK id", "FK appointment_id", "FK patient_id", "FK doctor_id", "diagnosis", "treatment", "medicine", "follow_up_at"]),
    }
    for name, (xy, fields) in entities.items():
        entity(d, xy, name, fields)
    arrow(d, (640, 390), (270, 500), color=MUTED, width=4)
    d.text((260, 430), "1 user : 1 patient profile", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (750, 390), (750, 500), color=MUTED, width=4)
    d.text((790, 430), "1 user : 1 doctor profile", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (860, 390), (1240, 500), color=MUTED, width=4)
    d.text((1040, 430), "1 user : 1 admin profile", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (450, 740), (600, 925), color=PINK_DARK, width=4)
    d.text((185, 850), "1 patient books many appointments", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (720, 800), (720, 925), color=PINK_DARK, width=4)
    d.text((755, 850), "doctor may handle many appointments", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (610, 1255), (270, 1400), color=PINK_DARK, width=4)
    d.text((165, 1320), "1 appointment : 1 payment", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (750, 1255), (750, 1400), color=PINK_DARK, width=4)
    d.text((790, 1320), "1 appointment : 1 queue", font=FONT_S, fill=f"#{MUTED}")
    arrow(d, (900, 1255), (1240, 1400), color=PINK_DARK, width=4)
    d.text((1010, 1320), "1 appointment : 1 medical record", font=FONT_S, fill=f"#{MUTED}")
    img.save(path)


def draw_flowchart(path, title, steps):
    img = Image.new("RGB", (1500, 1800), "#FFFFFF")
    d = ImageDraw.Draw(img)
    d.text((70, 50), title, font=FONT_TITLE, fill=f"#{PINK_DARK}")
    x1, x2 = 360, 1140
    y = 155
    prev_bottom = None
    for item in steps:
        kind, text = item
        h = 120 if kind != "decision" else 145
        if prev_bottom:
            arrow(d, ((x1 + x2) // 2, prev_bottom + 8), ((x1 + x2) // 2, y - 8), color=PINK_DARK, width=4)
        if kind == "start":
            ellipse(d, (x1 + 110, y, x2 - 110, y + h), text, fill=PINK_LIGHT, fnt=FONT_B)
        elif kind == "decision":
            cx = (x1 + x2) // 2
            diamond = [(cx, y), (x2, y + h // 2), (cx, y + h), (x1, y + h // 2)]
            d.polygon(diamond, fill="#FFFFFF", outline=f"#{LINE}")
            d.line(diamond + [diamond[0]], fill=f"#{LINE}", width=3)
            centered_text(d, (x1 + 70, y + 18, x2 - 70, y + h - 18), text, FONT_S)
        elif kind == "end":
            ellipse(d, (x1 + 110, y, x2 - 110, y + h), text, fill=GREEN, fnt=FONT_B)
        else:
            box(d, (x1, y, x2, y + h), text, fnt=FONT_B)
        prev_bottom = y + h
        y += h + 72
    img.save(path)


def generate_diagrams():
    DIAGRAMS.mkdir(parents=True, exist_ok=True)
    draw_use_case(DIAGRAMS / "use_case.png")
    draw_erd(DIAGRAMS / "erd.png")
    draw_flowchart(
        DIAGRAMS / "flow_patient.png",
        "Patient Flowchart",
        [
            ("start", "Start"),
            ("process", "Register or sign in with Gmail-format email and password"),
            ("process", "Open dashboard or clinic menu"),
            ("process", "Book same-day appointment and select symptom pre-check details"),
            ("decision", "Is selected time slot available?"),
            ("process", "Create appointment and pending payment record"),
            ("process", "Complete FPX-style payment verification"),
            ("process", "System automatically assigns queue number"),
            ("process", "Patient monitors live queue status"),
            ("process", "Doctor completes consultation and medical record"),
            ("end", "Patient views history, receipt, and consultation report"),
        ],
    )
    draw_flowchart(
        DIAGRAMS / "flow_doctor.png",
        "Doctor Flowchart",
        [
            ("start", "Start"),
            ("process", "Doctor signs in"),
            ("process", "View dashboard, appointment list, and patient queue"),
            ("decision", "Is a paid patient waiting or called?"),
            ("process", "Call next patient and assign room"),
            ("process", "Review symptom pre-check and payment status"),
            ("process", "Enter diagnosis, treatment, medicine, notes, and follow-up"),
            ("process", "Save medical record and complete queue"),
            ("end", "Consultation history/report becomes available"),
        ],
    )
    draw_flowchart(
        DIAGRAMS / "flow_admin.png",
        "Admin Flowchart",
        [
            ("start", "Start"),
            ("process", "Admin signs in"),
            ("process", "Review dashboard metrics and graph"),
            ("process", "Manage patient and doctor accounts"),
            ("process", "Manage appointment details, queue records, and payment records"),
            ("decision", "Is clinic report required?"),
            ("process", "Generate income, doctor workload, and consultation reports"),
            ("process", "Print or download report output"),
            ("end", "Clinic records remain updated for operations"),
        ],
    )


def set_font(run, name="Calibri", size=None, color=None, bold=None, italic=None):
    run.font.name = name
    run._element.rPr.rFonts.set(qn("w:ascii"), name)
    run._element.rPr.rFonts.set(qn("w:hAnsi"), name)
    if size:
        run.font.size = Pt(size)
    if color:
        run.font.color.rgb = RGBColor.from_string(color)
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill)
    tc_pr.append(shd)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for m, v in [("top", top), ("start", start), ("bottom", bottom), ("end", end)]:
        node = tc_mar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def style_table(table, widths=None):
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    if widths:
        for row in table.rows:
            for i, width in enumerate(widths):
                row.cells[i].width = Inches(width)
    for row_idx, row in enumerate(table.rows):
        for cell in row.cells:
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            set_cell_margins(cell)
            for p in cell.paragraphs:
                p.paragraph_format.space_after = Pt(2)
                for run in p.runs:
                    set_font(run, size=10.2)
            if row_idx == 0:
                set_cell_shading(cell, "FCE4EC")
                for p in cell.paragraphs:
                    for run in p.runs:
                        run.bold = True
                        run.font.color.rgb = RGBColor.from_string(PINK_DARK)


def add_caption(doc, text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(10)
    r = p.add_run(text)
    set_font(r, size=10, italic=True, color=MUTED)


def add_body(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(8)
    p.paragraph_format.line_spacing = 1.333
    p.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    r = p.add_run(text)
    set_font(r, size=11)
    return p


def add_bullets(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Bullet")
        p.paragraph_format.space_after = Pt(4)
        r = p.add_run(item)
        set_font(r, size=11)


def add_heading(doc, text, level=1):
    p = doc.add_heading(text, level=level)
    for run in p.runs:
        set_font(run, size=16 if level == 1 else 13 if level == 2 else 12, color="2E74B5" if level <= 2 else "1F4D78", bold=True)
    p.paragraph_format.space_before = Pt(18 if level == 1 else 12 if level == 2 else 8)
    p.paragraph_format.space_after = Pt(10 if level == 1 else 6 if level == 2 else 4)
    return p


def add_module_table(doc, title, rows):
    add_heading(doc, title, 2)
    table = doc.add_table(rows=1, cols=2)
    table.style = "Table Grid"
    table.rows[0].cells[0].text = "Module"
    table.rows[0].cells[1].text = "Implemented Functions"
    for module, functions in rows:
        cells = table.add_row().cells
        cells[0].text = module
        cells[1].text = functions
    style_table(table, widths=[1.7, 4.8])


def add_picture_figure(doc, image_path, caption, width=6.25):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run()
    run.add_picture(str(image_path), width=Inches(width))
    add_caption(doc, caption)


def add_page_number(paragraph):
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = "PAGE"
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.append(fld_begin)
    run._r.append(instr)
    run._r.append(fld_end)


def prepare_doc():
    doc = Document()
    section = doc.sections[0]
    section.orientation = WD_ORIENT.PORTRAIT
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.paragraph_format.space_after = Pt(8)
    normal.paragraph_format.line_spacing = 1.333
    for name in ["Heading 1", "Heading 2", "Heading 3"]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")

    header = section.header.paragraphs[0]
    header.text = "Blossom Clinic Updated Project Report"
    header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    for run in header.runs:
        set_font(run, size=9, color=MUTED)
    footer = section.footer.paragraphs[0]
    footer.add_run("Page ")
    add_page_number(footer)
    for run in footer.runs:
        set_font(run, size=9, color=MUTED)
    return doc


def add_cover(doc):
    doc.add_paragraph()
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("ITT626: BACK-END TECHNOLOGY")
    set_font(r, size=13, bold=True, color=PINK_DARK)
    p.paragraph_format.space_after = Pt(6)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("Semester March - August 2026")
    set_font(r, size=11, color=MUTED)
    p.paragraph_format.space_after = Pt(46)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("BACK-END TECHNOLOGY Case Study Report")
    set_font(r, size=18, bold=True, color=INK)
    p.paragraph_format.space_after = Pt(12)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("Blossom Clinic: Clinic Queue, Appointment, Symptom Pre-Check, Payment, and Consultation Record Web Application")
    set_font(r, size=20, bold=True, color=PINK_DARK)
    p.paragraph_format.space_after = Pt(34)

    table = doc.add_table(rows=5, cols=2)
    table.style = "Table Grid"
    rows = [
        ("Prepared by", "MUHAMAD ARIF HAZIQ BIN MOHD YAZIHASMAWI"),
        ("Student ID", "2025117261"),
        ("Prepared for", "TS. DR. NORKHUSHAINI BT AWANG"),
        ("Project", "Blossom Clinic Web Application"),
        ("Report version", "Updated based on current development as of 30 June 2026"),
    ]
    for row, data in zip(table.rows, rows):
        row.cells[0].text = data[0]
        row.cells[1].text = data[1]
    style_table(table, widths=[1.7, 4.8])
    doc.add_paragraph()
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("(Leave this part blank. For lecturer's comments only)")
    set_font(r, size=10, italic=True, color=MUTED)
    doc.add_page_break()


def add_toc(doc):
    add_heading(doc, "TABLE OF CONTENT", 1)
    toc_rows = [
        ("1.0 Introduction", "Project background, problem statement, objectives"),
        ("2.0 Module For Each User", "Patient, doctor, and admin modules"),
        ("3.0 Use Case Diagram", "Current role-based use cases"),
        ("4.0 Flow Chart", "Patient, doctor, and admin workflows"),
        ("5.0 Entity Relationship Diagram (ERD)", "Current data model"),
        ("6.0 User Interface", "Authentication, patient, doctor, and admin screens"),
        ("References", "Research and implementation references"),
    ]
    table = doc.add_table(rows=1, cols=2)
    table.style = "Table Grid"
    table.rows[0].cells[0].text = "Section"
    table.rows[0].cells[1].text = "Content"
    for row in toc_rows:
        cells = table.add_row().cells
        cells[0].text = row[0]
        cells[1].text = row[1]
    style_table(table, widths=[2.3, 4.2])
    add_body(doc, "The headings in this editable DOCX use Word heading styles, so the table of contents can be updated in Microsoft Word after any future edits.")
    doc.add_page_break()


def add_intro(doc):
    add_heading(doc, "1.0 INTRODUCTION", 1)
    add_heading(doc, "1.1 Project Background", 2)
    add_body(doc, "Blossom Clinic is the clinic web application developed for this ITT626 project. The latest version supports same-day appointment booking, symptom pre-check, FPX-style payment, live queue monitoring, medical record handling, and admin reporting. The system was implemented with Laravel 10, Blade views, MySQL, role-based login, and separate dashboards for patient, doctor, and admin users.")
    add_body(doc, "The project focuses on a common outpatient clinic situation: patients often come to the clinic without clear information about their queue position, while staff must handle booking, payment, patient details, doctor assignment, and reports manually. Studies on clinic queue management show that clearer queue information and more organized service flow can improve patient satisfaction and reduce staff workload (Hassan et al., 2022; Susilo et al., 2024).")
    add_body(doc, "In the current Blossom Clinic development, the workflow assigns the queue number automatically after successful payment. This makes the patient flow simpler because the patient can book, pay, and monitor the queue directly from the web application.")

    add_heading(doc, "1.2 Problem Statement", 2)
    add_body(doc, "A manual clinic process can make simple tasks feel slow. A patient may not know whether an appointment slot is already taken, whether payment is still pending, or how many patients are ahead in the queue. At the same time, clinic staff need to keep patient accounts, doctor records, payment records, queue records, and reports consistent.")
    add_body(doc, "Blossom Clinic solves this by connecting the main clinic activities in one web application. Patients can register, book a same-day appointment, select symptoms, pay, receive a queue number, and later view their consultation report. Doctors can see the patient pre-check details, call the next queue number, and record diagnosis, treatment, medicine, and follow-up. Admin users can manage accounts, appointments, queues, payments, and clinic reports from the admin module.")

    add_heading(doc, "1.3 Objective", 2)
    add_bullets(doc, [
        "To design a clinic queue, appointment, symptom pre-check, payment, and consultation record web application.",
        "To develop role-based modules for patient, doctor, and admin users using Laravel and MySQL.",
        "To evaluate whether the implemented system supports appointment booking, automatic queue assignment, payment tracking, medical record generation, and administrative reporting.",
    ])
    doc.add_page_break()


def add_modules(doc):
    add_heading(doc, "2.0 MODULE FOR EACH USER", 1)
    add_module_table(doc, "2.1 Patient Module", [
        ("Account Access", "Register account, login, logout, forgot password verification, update profile, upload profile picture, and change password."),
        ("Clinic Menu", "View clinic services, available doctors, opening hours, address, map, and clinic announcements."),
        ("Appointment & Symptom Pre-Check", "Book a same-day appointment, choose available time slot, select symptoms, and provide consultation reason."),
        ("Payment", "View payment summary, complete simulated FPX online banking payment, verify payment with OTP/TAC screen, view payment records, and print receipt."),
        ("Queue", "Receive queue number automatically after successful payment, view live queue, queue status, patients ahead, room, and now-serving number."),
        ("History & Records", "View booking/payment history, consultation records, detailed consultation report, medicine, treatment, and follow-up information."),
    ])
    add_module_table(doc, "2.2 Doctor Module", [
        ("Doctor Workspace", "Login/logout, view dashboard metrics, appointment list, and queue workload."),
        ("Appointment Review", "View patient pre-check appointment list with symptoms, payment status, queue number, and appointment status."),
        ("Patient Queue", "View waiting/called/completed queue, call next patient, open queue detail, and assign consultation room."),
        ("Medical Record", "Update diagnosis, treatment, medicine, prescription record, doctor notes, and follow-up date."),
        ("History Report", "View consultation history, print report, download report, and update doctor profile."),
    ])
    add_module_table(doc, "2.3 Admin Module", [
        ("Dashboard", "View income today/month/year, patient count, doctor count, active queue, completed consultations, and profit graph."),
        ("Account Management", "Create, view, update, delete, and search patient and doctor accounts."),
        ("Appointment Management", "View, edit, delete, and search appointment details including symptoms, doctor, payment, queue, and status."),
        ("Queue & Payment Management", "View and update patient queue records, manage payment records, payment status, amount, method, and date."),
        ("Report Management", "Generate clinic income report, doctor payment report, patient-handling report, consultation report list, and print/download reports."),
        ("Profile", "Update admin profile, profile picture, and account security settings."),
    ])
    doc.add_page_break()


def add_diagrams(doc):
    add_heading(doc, "3.0 USE CASE", 1)
    add_body(doc, "The use case diagram shows the latest role-based functions implemented in the Blossom Clinic web application. The workflow is centered on appointment booking, payment, automatic queue activation, consultation records, and admin reporting.")
    add_picture_figure(doc, DIAGRAMS / "use_case.png", "Figure 3.0.1: Blossom Clinic Use Case Diagram")
    doc.add_page_break()

    add_heading(doc, "4.0 FLOW CHART", 1)
    add_heading(doc, "4.1 Patient Flowchart", 2)
    add_picture_figure(doc, DIAGRAMS / "flow_patient.png", "Figure 4.1.1: Patient Flowchart", width=5.2)
    doc.add_page_break()
    add_heading(doc, "4.2 Doctor Flowchart", 2)
    add_picture_figure(doc, DIAGRAMS / "flow_doctor.png", "Figure 4.2.1: Doctor Flowchart", width=5.2)
    doc.add_page_break()
    add_heading(doc, "4.3 Admin Flowchart", 2)
    add_picture_figure(doc, DIAGRAMS / "flow_admin.png", "Figure 4.3.1: Admin Flowchart", width=5.2)
    doc.add_page_break()

    add_heading(doc, "5.0 ENTITY RELATIONSHIP DIAGRAM (ERD)", 1)
    add_body(doc, "The ERD below summarizes the active data entities used by the current Blossom Clinic workflow. The design links authenticated users to role profiles, appointments, payments, queues, and medical records.")
    add_picture_figure(doc, DIAGRAMS / "erd.png", "Figure 5.0.1: Blossom Clinic Entity Relationship Diagram (ERD)")
    doc.add_page_break()


def add_interfaces(doc):
    add_heading(doc, "6.0 USER INTERFACE", 1)
    add_body(doc, "The interface screenshots below were captured from the current local Blossom Clinic Laravel application using the implemented patient, doctor, and admin demo accounts. They reflect the latest automatic queue workflow and current role modules.")
    figures = [
        ("6.1 Authentication", [
            ("00-login.png", "Figure 6.1.1: Sign-In Page"),
            ("01-register.png", "Figure 6.1.2: Register Page"),
            ("02-forgot-password.png", "Figure 6.1.3: Forgot Password Page"),
        ]),
        ("6.2 Patient Interface", [
            ("patient-01-dashboard.png", "Figure 6.2.1: Patient Dashboard"),
            ("patient-02-clinic-menu.png", "Figure 6.2.2: Clinic Menu"),
            ("patient-03-book-appointment.png", "Figure 6.2.3: Book Appointment and Symptom Pre-Check"),
            ("patient-04-appointment-list.png", "Figure 6.2.4: Patient Appointment List"),
            ("patient-05-payment-summary.png", "Figure 6.2.5: Payment Summary"),
            ("patient-06-payment-checkout.png", "Figure 6.2.6: FPX Payment Checkout"),
            ("patient-07-payment-verification.png", "Figure 6.2.7: Online Banking Verification"),
            ("patient-08-payments.png", "Figure 6.2.8: Patient Payment Records"),
            ("patient-09-receipt.png", "Figure 6.2.9: Official Payment Receipt"),
            ("patient-10-queue.png", "Figure 6.2.10: Patient Live Queue"),
            ("patient-11-queue-status.png", "Figure 6.2.11: Patient Queue Status"),
            ("patient-12-history.png", "Figure 6.2.12: Booking and Payment History"),
            ("patient-13-records.png", "Figure 6.2.13: Patient Consultation Records"),
            ("patient-14-consultation-report.png", "Figure 6.2.14: Detailed Consultation Report"),
            ("patient-15-profile.png", "Figure 6.2.15: Patient Profile"),
        ]),
        ("6.3 Doctor Interface", [
            ("doctor-01-dashboard.png", "Figure 6.3.1: Doctor Dashboard"),
            ("doctor-02-appointments.png", "Figure 6.3.2: Doctor Appointment List"),
            ("doctor-03-queue.png", "Figure 6.3.3: Doctor Patient Queue"),
            ("doctor-04-queue-detail.png", "Figure 6.3.4: Doctor Queue Detail and Medical Record Form"),
            ("doctor-05-records.png", "Figure 6.3.5: Doctor Consultation History"),
            ("doctor-06-profile.png", "Figure 6.3.6: Doctor Profile"),
        ]),
        ("6.4 Admin Interface", [
            ("admin-01-dashboard.png", "Figure 6.4.1: Admin Operations Dashboard"),
            ("admin-02-patients.png", "Figure 6.4.2: Admin Manage Patient Account"),
            ("admin-03-doctors.png", "Figure 6.4.3: Admin Manage Doctor Account"),
            ("admin-04-appointments.png", "Figure 6.4.4: Admin Manage Appointment Details"),
            ("admin-05-queue.png", "Figure 6.4.5: Admin Manage Patient Queue"),
            ("admin-06-payments.png", "Figure 6.4.6: Admin Manage Payment Record"),
            ("admin-07-reports.png", "Figure 6.4.7: Admin Clinic Report"),
            ("admin-08-profile.png", "Figure 6.4.8: Admin Profile"),
        ]),
    ]
    for section_title, shots in figures:
        add_heading(doc, section_title, 2)
        for filename, caption in shots:
            add_picture_figure(doc, SHOTS / filename, caption, width=6.25)
            doc.add_page_break()


def add_references(doc):
    add_heading(doc, "REFERENCES", 1)
    references = [
        "Hassan, H. A., Ibrahim, S., & Badran, F. M. (2022). Queue management system and its relation with patient satisfaction of outpatient clinics. Egyptian Journal of Nursing and Health Sciences, 3(1), 225-245. https://journals.ekb.eg/article_327887_8a59e52ad3c05d7d8b189940452a3a14.pdf",
        "Kharosheh, B., & Jawabreh, T. (2023). Clinic App and Website. An-Najah National University. https://repository.najah.edu/server/api/core/bitstreams/0e0b505e-0b14-4be1-87e6-ab12be181a3a/content",
        "Qu Kai, W. K. A., & Singh, P. R. Smart Hospital Appointment System Based on Web Technology. https://ftsm.ukm.my/v6/public/assets/file/technicalreport/A192201_TReport.pdf",
        "Suhaimi, N. H. S. (2025). Developing web-based queue management in outpatient clinics with QKlinik. International Journal of Software Engineering and Computer Systems, 11(2), 147-159. https://journal.ump.edu.my/ijsecs/article/view/13142",
        "Susilo, H., Ihksan, M., Abdillah, N., & Fauzi, D. (2024). Transformation of patient queuing system at Medika Saintika Clinic based on web. Journal of Medical Record and Information Technology (JOMRIT), 2(1), 17-24. https://jurnal.syedzasaintika.ac.id/index.php/jomrit/article/view/2741",
        "Laravel. (2026). Laravel 10.x documentation. https://laravel.com/docs/10.x",
        "Oracle. (2026). MySQL 8.0 reference manual. https://dev.mysql.com/doc/refman/8.0/en/",
        "Billplz. (2026). Billplz API documentation. https://www.billplz.com/api",
    ]
    for ref in references:
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.25)
        p.paragraph_format.first_line_indent = Inches(-0.25)
        p.paragraph_format.space_after = Pt(6)
        r = p.add_run(ref)
        set_font(r, size=10.5)


def build_doc():
    OUT.mkdir(parents=True, exist_ok=True)
    generate_diagrams()
    doc = prepare_doc()
    add_cover(doc)
    add_toc(doc)
    add_intro(doc)
    add_modules(doc)
    add_diagrams(doc)
    add_interfaces(doc)
    add_references(doc)
    doc.save(DOCX)
    print(DOCX)


if __name__ == "__main__":
    build_doc()
