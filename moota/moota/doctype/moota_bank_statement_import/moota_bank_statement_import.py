# Copyright (c) 2025, MKB
# For license information, please see license.txt

import io
import re
import csv
from datetime import datetime

import frappe
from frappe.model.document import Document
from frappe.utils.file_manager import save_file, get_file

import moota


class MootaBankStatementImport(Document):
    def validate(self):
        exists = frappe.db.exists(
			"Moota Bank Statement Import",
			{
				"month": self.month,
				"name": ["!=", self.name],  # abaikan record yang sedang diedit
                "year": self.year,
                "bank_account": self.bank_account
			},
		)
        print(exists)
        if exists:
            frappe.throw(
				("Sudah ada dokumen import untuk bulan {0}. Hanya boleh satu per bulan.").format(self.month)
			)
            
    def on_trash(self):
        bsi = self.bank_statement_import
        if bsi:
            self.bank_statement_import = None
            self.save()
            try:
                frappe.get_doc("Bank Statement Import", bsi).delete(ignore_permissions=True)
            except Exception:
                self.bank_statement_import = bsi
                self.save()


# ---------------------------
# Helpers
# ---------------------------

def _strip(s: str) -> str:
    return (s or "").strip().strip("'")


def _striplines(text: str) -> str:
    lines = [ln.strip() for ln in (text or "").splitlines() if ln.strip()]
    return "\n".join(lines)


def _safe_decode(raw: bytes) -> str:
    """Decode bytes → str dengan fallback umum (utf-8 → latin1)."""
    if isinstance(raw, str):
        return raw
    try:
        return raw.decode("utf-8")
    except UnicodeDecodeError:
        return raw.decode("latin1", errors="ignore")


def _normalize_date(tanggal_raw: str) -> str:
    """
    Normalisasi tanggal ke format YYYY-MM-DD (tanpa pakai doc.month).
    - Dukung: dd/mm, dd-mm, dd.mm
    - Dukung: dd/mm/yy → 20yy, dd-mm-yyyy
    - Jika tahun tidak ada → pakai tahun berjalan.
    - Jika input sudah YYYY-MM-DD → pakai langsung.
    """
    from frappe.utils import now_datetime

    s = _strip(tanggal_raw)

    # sudah ISO
    if re.match(r"^\d{4}-\d{2}-\d{2}$", s):
        return s

    m = re.match(r"^(\d{1,2})[\/\-.](\d{1,2})(?:[\/\-.](\d{2,4}))?$", s)
    if not m:
        raise frappe.ValidationError(f"Format tanggal tidak dikenali: {tanggal_raw!r}")

    dd = int(m.group(1))
    mm = int(m.group(2))
    yy = m.group(3)

    if yy:
        y = int(yy)
        if len(yy) == 2:
            y = 2000 + y  # contoh: "25" → 2025
    else:
        y = now_datetime().year  # fallback tahun berjalan

    dt = datetime(year=y, month=mm, day=dd)
    return dt.strftime("%Y-%m-%d")


# ---------------------------
# Main
# ---------------------------

@frappe.whitelist()
def start_import(name: str):
    """
    Proses:
    1) Baca file statement dari field `statement` pada DocType "Moota Bank Statement Import"
    2) Parsing CSV (ambil baris yang punya 6 kolom)
    3) Normalisasi tanggal → YYYY-MM-DD (tanpa field month)
    4) Tulis hasil sebagai CSV (File private) dan attach ke doc sumber
    5) Buat dokumen "Bank Statement Import" dan set file_url hasil
    6) Simpan link balik ke dokumen sumber (field bank_statement_import)
    """
    # 0) Ambil dokumen sumber
    doc = frappe.get_doc("Moota Bank Statement Import", name)

    # 1) Ambil isi file (bytes → str → striplines)
    _fname, raw = get_file(doc.statement)
    text = _safe_decode(raw)
    cleaned = _striplines(text)

    # 2) Parse CSV → ambil hanya baris dengan 6 kolom
    reader = csv.reader(io.StringIO(cleaned))
    all_rows = [row for row in reader]
    clear_rows = [[c.strip() for c in row] for row in all_rows if len(row) == 6]

    if not clear_rows:
        frappe.throw("Tidak ada baris valid (6 kolom) pada berkas yang diunggah.")

    # 3) Deteksi header
    header = [h.strip() for h in clear_rows[0]]
    header_like = {"tanggal", "keterangan", "jumlah", "saldo", "cabang", ""}
    has_header = any(h.lower() in header_like for h in header)
    data_rows = clear_rows[1:] if has_header else clear_rows

    # 4) Bangun rows hasil
    results = []
    for row in data_rows:
        # Asumsi kolom: 0=Tanggal, 1=Keterangan, 2=Cabang, 3=Jumlah, 4=CR/DB, 5=Saldo
        tanggal_raw = _strip(row[0])
        desc = _strip(row[1])
        jumlah = _strip(row[3])
        crdb = _strip(row[4])  # "CR" / "DB"

        # Normalisasi tanggal → YYYY-MM-DD
        iso_date = _normalize_date(tanggal_raw)

        # Ambil reference transaksi dari moota (opsional)
        trx_id, *_ = moota.get_trx_id(desc) if hasattr(moota, "get_trx_id") else ("",)

        results.append({
            "Date": iso_date,
            "Description": desc,
            "Reference Number": trx_id,
            "Currency": "IDR",
            "Bank Account": doc.bank_account,
            "Withdrawal": jumlah if crdb == "DB" else "",
            "Deposit": jumlah if crdb == "CR" else "",
        })

    if not results:
        frappe.throw("Tidak ada data transaksi setelah pemrosesan.")

    # 5) Render hasil ke CSV in-memory → bytes
    out = io.StringIO()
    writer = csv.DictWriter(out, fieldnames=list(results[0].keys()))
    writer.writeheader()
    writer.writerows(results)
    csv_bytes = out.getvalue().encode("utf-8")

    # 6) Hapus File lama (kalau ada) yang terattach ke dokumen ini
    old_files = frappe.get_all(
        "File",
        filters={
            "attached_to_doctype": "Moota Bank Statement Import",
            "attached_to_name": name,
            "file_name": f"{name}.csv",
        },
        pluck="name",
    )
    for fid in old_files:
        try:
            frappe.delete_doc("File", fid, ignore_permissions=True)
        except Exception:
            frappe.log_error(f"Gagal menghapus File lama: {fid}", "Moota Import")

    # 7) Simpan CSV sebagai File (private) & attach ke dokumen sumber
    file_doc = save_file(
        fname=f"{name}.csv",
        content=csv_bytes,
        dt="Bank Statement Import",
        dn=name,
        is_private=1,
    )

    # 8) Buat dokumen ERPNext "Bank Statement Import" dan set URL file hasil
    doc_import = frappe.get_doc({
        "doctype": "Bank Statement Import",
        "bank_account": doc.bank_account,
        "import_file": file_doc.file_url,  # gunakan file_url langsung,
		"company": doc.company,
        "mute_emails": 1,
        "custom_delimiters":0,
        "delimiter_options":",;\\t|",
        "reference_doctype":"Bank Transaction",
        "import_type":"Insert New Records",
        "submit_after_import":1,
        "template_options":"{\"column_to_field_map\": {}}",
        "template_warnings":"",
        "show_failed_logs":0
    }).insert(ignore_permissions=True)

    # 9) Update pointer balik di dokumen sumber
    doc.bank_statement_import = doc_import.name
    doc.save(ignore_permissions=True)

    return {
        "ok": True,
        "rows": len(results),
        "file_name": file_doc.file_name,
        "file_url": file_doc.file_url,
        "attached_to": {"doctype": "Moota Bank Statement Import", "name": name},
        "bank_statement_import": doc_import.name,
    }

