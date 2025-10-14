__version__ = "0.0.1"
import re
def get_trx_id(desc: str):
    # cari transaction_id (misal "0107/FTSCY/WS95271")
    trx_match = re.search(r"([0-9]{4}/[A-Z]+/[A-Z0-9]+)", desc)

    # cari nama (huruf besar di akhir baris)
    name_match = re.search(r"([A-Z][A-Z\s\.'-]{2,})$", desc)

    if trx_match:
        trx_id = trx_match.group(1).strip()
        name = name_match.group(1).strip() if name_match else ""
    else:
        # kalau tidak ada trx_id → gabungkan seluruh desc jadi trx_id pakai "_"
        trx_id = "_".join(desc.split())
        name = name_match.group(1).strip() if name_match else ""
    return trx_id, name